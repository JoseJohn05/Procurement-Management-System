<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;
use App\Models\TenderModel;
use App\Services\AuditService;
use App\Services\NotificationService;

final class TenderController extends Controller
{
    private TenderModel $tenders;

    public function __construct()
    {
        $this->tenders = new TenderModel();
    }

    public function index(): void
    {
        $this->requireAuth();
        $isSupplier = App::auth()->hasRole('supplier');
        $sql = 'SELECT t.*, d.name AS department_name FROM tenders t JOIN departments d ON d.id = t.department_id';
        if ($isSupplier) {
            $sql .= " WHERE t.status = 'published' AND t.id IN (SELECT tender_id FROM tender_invitations WHERE supplier_id = :s)";
            $stmt = App::db()->prepare($sql . ' ORDER BY t.id DESC');
            $stmt->execute([':s' => App::auth()->user()['supplier_id'] ?? 0]);
            $tenders = $stmt->fetchAll();
        } else {
            $tenders = App::db()->query($sql . ' ORDER BY t.id DESC')->fetchAll();
        }
        $this->view('tender/index', ['tenders' => $tenders, 'isSupplier' => $isSupplier]);
    }

    public function create(): void
    {
        $this->requirePermission('tenders.manage');
        $db = App::db();
        $this->view('tender/create', [
            'csrf'        => $this->csrfToken(),
            'departments' => $db->query('SELECT * FROM departments ORDER BY name')->fetchAll(),
            'budgets'     => $db->query("SELECT b.*, d.name AS department_name FROM budgets b JOIN departments d ON d.id = b.department_id WHERE b.status = 'open'")->fetchAll(),
            'error'       => '',
        ]);
    }

    public function store(): void
    {
        $this->requirePermission('tenders.manage');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }

        $title = trim((string)$this->input('title', ''));
        $departmentId = (int)$this->input('department_id', 0);
        $budgetId = (int)$this->input('budget_id', 0) ?: null;
        $opening = (string)$this->input('opening_at', '');
        $closing = (string)$this->input('closing_at', '');

        if ($title === '' || $departmentId === 0 || $opening === '' || $closing === '' || strtotime($closing) <= strtotime($opening)) {
            $this->createError('Provide a title, department, and valid opening/closing times.');
            return;
        }

        $id = $this->tenders->insert([
            'reference'     => $this->tenders->nextReference(),
            'title'         => $title,
            'description'   => (string)$this->input('description', ''),
            'department_id' => $departmentId,
            'budget_id'     => $budgetId,
            'opening_at'    => date('Y-m-d H:i:s', strtotime($opening)),
            'closing_at'    => date('Y-m-d H:i:s', strtotime($closing)),
            'status'        => 'draft',
            'created_by'    => App::auth()->id(),
        ]);

        $this->storeDocuments($id);
        AuditService::log('create_tender', 'tender', $id);
        $this->redirect('tender_view&id=' . $id);
    }

    public function publishPost(): void
    {
        $this->requirePermission('tenders.manage');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }

        $id = (int)$this->input('id', 0);
        $this->tenders->update($id, ['status' => 'published']);

        $db = App::db();
        $suppliers = $db->query("SELECT id FROM suppliers WHERE status = 'verified'")->fetchAll();
        $ins = $db->prepare('INSERT IGNORE INTO tender_invitations (tender_id, supplier_id) VALUES (:t, :s)');
        foreach ($suppliers as $s) {
            $ins->execute([':t' => $id, ':s' => $s['id']]);
            $users = $db->prepare('SELECT id FROM users WHERE supplier_id = :s LIMIT 1');
            $users->execute([':s' => $s['id']]);
            $uid = (int)$users->fetchColumn();
            if ($uid > 0) {
                NotificationService::notify($uid, 'tender_invitation', 'New tender invitation', 'A new tender is open for bidding.', 'index.php?route=tender_view&id=' . $id);
            }
        }
        AuditService::log('publish_tender', 'tender', $id);
        $this->redirect('tender_view&id=' . $id);
    }

    public function show(): void
    {
        $this->requireAuth();
        $id = (int)$this->input('id', 0);
        $tender = $this->tenders->detailed($id);
        if (!$tender) {
            http_response_code(404);
            echo 'Tender not found.';
            return;
        }

        $canManage = App::auth()->hasPermission('tenders.manage');
        $supplierId = (int)(App::auth()->user()['supplier_id'] ?? 0);
        $isSupplier = App::auth()->hasRole('supplier');
        if ($isSupplier && $tender['status'] !== 'published') {
            http_response_code(403);
            echo 'This tender is not open.';
            return;
        }
        $canBid = $isSupplier && $tender['status'] === 'published'
            && strtotime($tender['closing_at']) > time()
            && $this->tenders->isInvited($id, $supplierId)
            && !$this->hasBid($id, $supplierId);

        $this->view('tender/show', [
            'tender'    => $tender,
            'documents' => $this->tenders->documents($id),
            'bids'      => ($canManage || $tender['status'] === 'closed' || $tender['status'] === 'awarded') ? $this->tenders->bids($id) : [],
            'invites'   => $canManage ? $this->tenders->invitations($id) : [],
            'canManage' => $canManage,
            'canBid'    => $canBid,
            'csrf'      => $this->csrfToken(),
        ]);
    }

    public function bidPost(): void
    {
        $this->requirePermission('bids.submit');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }

        $id = (int)$this->input('id', 0);
        $tender = $this->tenders->detailed($id);
        $supplierId = (int)(App::auth()->user()['supplier_id'] ?? 0);
        if (!$tender || $tender['status'] !== 'published' || strtotime($tender['closing_at']) <= time()) {
            http_response_code(400);
            echo 'Bidding is closed for this tender.';
            return;
        }
        if (!$this->tenders->isInvited($id, $supplierId) || $this->hasBid($id, $supplierId)) {
            http_response_code(403);
            echo 'You are not eligible to bid (or you already submitted a bid).';
            return;
        }

        $total = max(0.0, (float)$this->input('total_price', 0));
        $lead = (int)$this->input('lead_time_days', 0);
        $desc = $this->input('item_description', []);
        $qty = $this->input('item_quantity', []);
        $price = $this->input('item_price', []);

        $db = App::db();
        $db->beginTransaction();
        try {
            $payload = [
                'tender_id' => $id, 'supplier_id' => $supplierId, 'total_price' => $total,
                'lead_time_days' => $lead, 'notes' => (string)$this->input('notes', ''),
            ];
            $stmt = $db->prepare(
                'INSERT INTO bids (tender_id, supplier_id, total_price, lead_time_days, notes, sealed_hash) VALUES (:t, :s, :p, :l, :n, :h)'
            );
            $stmt->execute([
                ':t' => $id, ':s' => $supplierId, ':p' => $total, ':l' => $lead,
                ':n' => $payload['notes'], ':h' => hash('sha256', json_encode($payload)),
            ]);
            $bidId = (int)$db->lastInsertId();

            $itemStmt = $db->prepare('INSERT INTO bid_items (bid_id, description, quantity, unit_price) VALUES (:b, :d, :q, :p)');
            if (is_array($desc)) {
                foreach ($desc as $i => $d) {
                    if (trim((string)$d) === '') {
                        continue;
                    }
                    $itemStmt->execute([
                        ':b' => $bidId, ':d' => trim((string)$d),
                        ':q' => max(0.0, (float)($qty[$i] ?? 1)),
                        ':p' => max(0.0, (float)($price[$i] ?? 0)),
                    ]);
                }
            }
            $db->prepare("UPDATE tender_invitations SET status = 'bid_submitted' WHERE tender_id = :t AND supplier_id = :s")
                ->execute([':t' => $id, ':s' => $supplierId]);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            http_response_code(500);
            echo 'Could not submit bid: ' . htmlspecialchars($e->getMessage());
            return;
        }

        $staff = $db->query('SELECT id FROM users WHERE role_id IN (1,3,4)')->fetchAll();
        foreach ($staff as $person) {
            NotificationService::notify((int)$person['id'], 'bid_submitted', 'New bid submitted', "A bid was submitted for {$tender['reference']}.", 'index.php?route=tender_view&id=' . $id);
        }
        AuditService::log('submit_bid', 'tender', $id, ['bid_id' => $bidId]);
        $this->redirect('tender_view&id=' . $id);
    }

    public function closePost(): void
    {
        $this->requirePermission('tenders.manage');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }
        $id = (int)$this->input('id', 0);
        $this->tenders->update($id, ['status' => 'closed']);
        AuditService::log('close_tender', 'tender', $id);
        $this->redirect('tender_view&id=' . $id);
    }

    private function hasBid(int $tenderId, int $supplierId): bool
    {
        $stmt = App::db()->prepare('SELECT id FROM bids WHERE tender_id = :t AND supplier_id = :s LIMIT 1');
        $stmt->execute([':t' => $tenderId, ':s' => $supplierId]);
        return (bool)$stmt->fetchColumn();
    }

    private function createError(string $message): void
    {
        $db = App::db();
        $this->view('tender/create', [
            'csrf'        => $this->csrfToken(),
            'departments' => $db->query('SELECT * FROM departments ORDER BY name')->fetchAll(),
            'budgets'     => $db->query("SELECT b.*, d.name AS department_name FROM budgets b JOIN departments d ON d.id = b.department_id WHERE b.status = 'open'")->fetchAll(),
            'error'       => $message,
        ]);
    }

    private function storeDocuments(int $tenderId): void
    {
        if (empty($_FILES['documents'])) {
            return;
        }
        $cfg = App::config()['upload'];
        $dir = dirname(__DIR__, 2) . '/storage/uploads/tenders/' . $tenderId;
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $files = $_FILES['documents'];
        $tmpNames = is_array($files['tmp_name']) ? $files['tmp_name'] : [$files['tmp_name']];
        foreach ($tmpNames as $i => $tmp) {
            if ($tmp === '' || !is_uploaded_file($tmp)) {
                continue;
            }
            $size = is_array($files['size']) ? $files['size'][$i] : $files['size'];
            $name = is_array($files['name']) ? $files['name'][$i] : $files['name'];
            if ($size > $cfg['max_bytes']) {
                continue;
            }
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, $cfg['allowed'], true)) {
                continue;
            }
            $stored = bin2hex(random_bytes(12)) . '.' . $ext;
            if (move_uploaded_file($tmp, $dir . '/' . $stored)) {
                $this->tenders->addDocument($tenderId, $dir . '/' . $stored, basename($name));
            }
        }
    }
}
