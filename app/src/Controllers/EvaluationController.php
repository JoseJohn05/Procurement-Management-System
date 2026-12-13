<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;
use PDO;
use App\Services\AuditService;
use App\Services\AiAssistantService;
use App\Services\EvaluationService;
use App\Services\NotificationService;

final class EvaluationController extends Controller
{
    public function index(): void
    {
        $this->requirePermission('bids.evaluate');
        $db = App::db();
        $this->view('evaluation/index', [
            'tenders' => $db->query("SELECT * FROM tenders WHERE status IN ('closed','awarded') ORDER BY id DESC")->fetchAll(),
            'evaluations' => $db->query(
                'SELECT e.*, b.total_price, t.title AS tender_title, s.company_name
                 FROM evaluations e JOIN bids b ON b.id = e.bid_id
                 JOIN tenders t ON t.id = e.tender_id JOIN suppliers s ON s.id = e.supplier_id
                 ORDER BY e.id DESC'
            )->fetchAll(),
            'csrf' => $this->csrfToken(),
        ]);
    }

    public function runPost(): void
    {
        $this->requirePermission('bids.evaluate');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }

        $tenderId = (int)$this->input('tender_id', 0);
        $stmt = App::db()->prepare('SELECT id FROM bids WHERE tender_id = :t');
        $stmt->execute([':t' => $tenderId]);
        $bids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (!$bids) {
            http_response_code(400);
            echo 'This tender has no bids to evaluate.';
            return;
        }

        foreach ($bids as $bidId) {
            $result = EvaluationService::score($tenderId, (int)$bidId);
            $rationale = EvaluationService::rationale($result);
            EvaluationService::store($tenderId, (int)$bidId, $result, $rationale);
            App::db()->prepare("UPDATE bids SET status = 'evaluated' WHERE id = :b")->execute([':b' => $bidId]);
        }
        AuditService::log('run_evaluation', 'tender', $tenderId, ['bids' => count($bids)]);
        $this->redirect('evaluations');
    }

    public function show(): void
    {
        $this->requirePermission('bids.evaluate');
        $id = (int)$this->input('id', 0);
        $stmt = App::db()->prepare(
            'SELECT e.*, s.company_name, t.title AS tender_title, b.total_price, b.status AS bid_status
             FROM evaluations e JOIN suppliers s ON s.id = e.supplier_id
             JOIN tenders t ON t.id = e.tender_id JOIN bids b ON b.id = e.bid_id WHERE e.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $evaluation = $stmt->fetch();
        if (!$evaluation) {
            $this->notFound('Evaluation not found.');
        }
        $scoreStmt = App::db()->prepare(
            'SELECT es.*, ec.name FROM evaluation_scores es JOIN evaluation_criteria ec ON ec.id = es.criterion_id WHERE es.evaluation_id = :e ORDER BY ec.sort_order'
        );
        $scoreStmt->execute([':e' => $id]);
        $this->view('evaluation/show', [
            'evaluation' => $evaluation,
            'scores'     => $scoreStmt->fetchAll(),
            'aiOutput'   => AiAssistantService::storedOutput('bid_compare', 'tender', (int)$evaluation['tender_id']),
            'csrf'       => $this->csrfToken(),
        ]);
    }

    public function comparePost(): void
    {
        $this->requirePermission('bids.evaluate');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }
        $tenderId = (int)$this->input('tender_id', 0);
        $stmt = App::db()->prepare('SELECT id FROM tenders WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $tenderId]);
        if (!$stmt->fetch()) {
            $this->notFound('Tender not found.');
        }
        $this->json(AiAssistantService::bidComparison($tenderId));
    }

    public function awardPost(): void
    {
        $this->requirePermission('bids.evaluate');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }

        $evaluationId = (int)$this->input('id', 0);
        $stmt = App::db()->prepare('SELECT * FROM evaluations WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $evaluationId]);
        $evaluation = $stmt->fetch();
        if (!$evaluation) {
            $this->notFound('Evaluation not found.');
        }

        $db = App::db();
        $db->beginTransaction();
        try {
            $tenderId = (int)$evaluation['tender_id'];
            $bidId = (int)$evaluation['bid_id'];

            $db->prepare("UPDATE evaluations SET model = CONCAT(model, ',awarded') WHERE id = :id")->execute([':id' => $evaluationId]);
            $db->prepare("UPDATE bids SET status = CASE WHEN id = :b THEN 'accepted' ELSE 'rejected' END WHERE tender_id = :t")
                ->execute([':b' => $bidId, ':t' => $tenderId]);
            $db->prepare("UPDATE tenders SET status = 'awarded' WHERE id = :t")->execute([':t' => $tenderId]);

            $bidStmt = $db->prepare('SELECT * FROM bids WHERE id = :b LIMIT 1');
            $bidStmt->execute([':b' => $bidId]);
            $bid = $bidStmt->fetch();

            $refYear = date('Y');
            $count = $db->query("SELECT COUNT(*) FROM purchase_orders WHERE reference LIKE 'PO-{$refYear}-%'")->fetchColumn();
            $poStmt = $db->prepare(
                'INSERT INTO purchase_orders (reference, tender_id, supplier_id, total_amount, created_by) VALUES (:r, :t, :s, :a, :u)'
            );
            $poStmt->execute([
                ':r' => sprintf('PO-%s-%04d', $refYear, (int)$count + 1),
                ':t' => $tenderId, ':s' => $evaluation['supplier_id'],
                ':a' => $bid['total_price'], ':u' => App::auth()->id(),
            ]);
            $poId = (int)$db->lastInsertId();

            $items = $db->prepare('SELECT description, quantity, unit_price FROM bid_items WHERE bid_id = :b');
            $items->execute([':b' => $bidId]);
            $insItem = $db->prepare('INSERT INTO po_items (po_id, description, quantity, unit_price) VALUES (:p, :d, :q, :u)');
            foreach ($items->fetchAll() as $item) {
                $insItem->execute([':p' => $poId, ':d' => $item['description'], ':q' => $item['quantity'], ':u' => $item['unit_price']]);
            }
            $db->prepare('INSERT INTO deliveries (po_id) VALUES (:p)')->execute([':p' => $poId]);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            http_response_code(500);
            echo 'Could not award: ' . htmlspecialchars($e->getMessage());
            return;
        }

        $userStmt = $db->prepare('SELECT id FROM users WHERE supplier_id = :s LIMIT 1');
        $userStmt->execute([':s' => $evaluation['supplier_id']]);
        $uid = (int)$userStmt->fetchColumn();
        if ($uid > 0) {
            NotificationService::notify($uid, 'award', 'Tender awarded', 'Your bid was accepted. A purchase order has been issued.', 'index.php?route=orders');
        }
        AuditService::log('award_tender', 'tender', $tenderId, ['evaluation_id' => $evaluationId, 'po_id' => $poId]);
        $this->redirect('evaluation_show&id=' . $evaluationId);
    }
}
