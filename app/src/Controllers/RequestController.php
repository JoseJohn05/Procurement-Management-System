<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;
use App\Models\RequestModel;
use App\Services\AuditService;
use App\Services\AiAssistantService;
use App\Services\BudgetService;
use App\Services\NotificationService;
use App\Services\WorkflowService;

final class RequestController extends Controller
{
    private RequestModel $requests;

    public function __construct()
    {
        $this->requests = new RequestModel();
    }

    public function index(): void
    {
        $this->requireAuth();
        $viewAll = App::auth()->hasPermission('requests.view_all');
        $this->view('request/index', [
            'requests' => $this->requests->forUser(App::auth()->id(), $viewAll),
            'viewAll'  => $viewAll,
        ]);
    }

    public function create(): void
    {
        $this->requirePermission('requests.create');
        $db = App::db();
        $this->view('request/create', [
            'csrf'        => $this->csrfToken(),
            'departments' => $db->query('SELECT * FROM departments ORDER BY name')->fetchAll(),
            'budgets'     => $db->query("SELECT b.*, d.name AS department_name FROM budgets b JOIN departments d ON d.id = b.department_id WHERE b.status = 'open' ORDER BY d.name")->fetchAll(),
            'projects'    => $db->query("SELECT * FROM projects WHERE status = 'active' ORDER BY name")->fetchAll(),
            'categories'  => $db->query('SELECT * FROM product_categories WHERE active = 1 ORDER BY name')->fetchAll(),
            'error'       => '',
        ]);
    }

    public function store(): void
    {
        $this->requirePermission('requests.create');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }

        $departmentId = (int)$this->input('department_id', 0);
        $budgetId     = (int)$this->input('budget_id', 0);
        $projectId    = (int)$this->input('project_id', 0) ?: null;
        $categoryId   = (int)$this->input('category_id', 0) ?: null;
        $contractRelated = $this->input('contract_related', '0') === '1' ? 1 : 0;
        $title        = trim((string)$this->input('title', ''));
        $description  = trim((string)$this->input('description', ''));
        $descriptions = $this->input('item_description', []);
        $quantities   = $this->input('item_quantity', []);
        $units        = $this->input('item_uom', []);
        $prices       = $this->input('item_price', []);

        $items = [];
        $total = 0.0;
        if (is_array($descriptions)) {
            foreach ($descriptions as $i => $desc) {
                $desc = trim((string)$desc);
                if ($desc === '') {
                    continue;
                }
                $qty = max(0.0, (float)($quantities[$i] ?? 1));
                $price = max(0.0, (float)($prices[$i] ?? 0));
                $items[] = [
                    'description' => $desc,
                    'quantity'    => $qty,
                    'uom'         => (string)($units[$i] ?? ''),
                    'unit_price'  => $price,
                ];
                $total += $qty * $price;
            }
        }

        if ($title === '' || $departmentId === 0 || $items === []) {
            $this->createError('Provide a title, department and at least one line item.');
            return;
        }
        if ($budgetId === 0) {
            $this->createError('Select a budget for this request.');
            return;
        }
        if (!BudgetService::canAfford($budgetId, $total)) {
            $this->createError('Insufficient budget. Available: MWK ' . number_format(BudgetService::available($budgetId), 2));
            return;
        }

        $reference = $this->requests->nextReference();
        $id = $this->requests->createWithItems([
            'reference'     => $reference,
            'requester_id'  => App::auth()->id(),
            'department_id' => $departmentId,
            'title'         => $title,
            'description'   => $description,
            'status'        => 'submitted',
            'budget_id'     => $budgetId,
            'project_id'    => $projectId,
            'category_id'   => $categoryId,
            'contract_related' => $contractRelated,
            'total_amount'  => $total,
        ], $items);

        WorkflowService::start($id, $total, $projectId);
        $requester = App::auth()->user();
        NotificationService::notify($requester['id'], 'request_submitted', 'Request submitted', "{$reference} was submitted for approval.", 'index.php?route=request_view&id=' . $id);
        AuditService::log('submit_request', 'procurement_request', $id, ['total' => $total]);

        $this->redirect('request_view&id=' . $id);
    }

    public function show(): void
    {
        $this->requireAuth();
        $id = (int)$this->input('id', 0);
        $request = $this->requests->detailed($id);
        if (!$request) {
            $this->notFound('Request not found.');
        }
        $this->view('request/show', [
            'request'         => $request,
            'items'           => $this->requests->items($id),
            'approvals'       => $this->requests->approvals($id),
            'canApprove'      => $this->pendingApprovalFor($id) !== null,
            'canEscalate'     => App::auth()->hasPermission('requests.approve'),
            'canVerifyBudget' => App::auth()->hasPermission('budgets.manage') && empty($request['budget_verified_at']),
            'canVerifyMaterials' => App::auth()->hasRole('project_manager') && $request['project_id'] !== null && empty($request['materials_verified_at']),
            'canWaive'        => App::auth()->hasPermission('requests.waive'),
            'aiOutput'        => AiAssistantService::storedOutput('request_summary', 'procurement_request', $id),
            'csrf'            => $this->csrfToken(),
        ]);
    }

    public function aiSummaryPost(): void
    {
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }
        $id = (int)$this->input('id', 0);
        $request = $this->requests->detailed($id);
        if (!$request) {
            $this->notFound('Request not found.');
        }
        if (!App::auth()->hasPermission('requests.view_all') && (int)$request['requester_id'] !== App::auth()->id()) {
            $this->deny('Not allowed to explain this request.');
        }
        $this->json(AiAssistantService::requestSummary($id));
    }

    public function decisionPost(): void
    {
        $this->requirePermission('requests.approve');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }

        $id = (int)$this->input('id', 0);
        $approval = $this->pendingApprovalFor($id);
        if ($approval === null) {
            $this->deny('No pending approval found for your account on this request.');
        }

        $decision = (string)$this->input('decision', '');
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            http_response_code(400);
            echo 'Invalid decision.';
            return;
        }

        $db = App::db();
        $db->prepare('UPDATE approvals SET status = :s, comment = :c, acted_at = NOW() WHERE id = :id')
            ->execute([':s' => $decision, ':c' => (string)$this->input('comment', ''), ':id' => $approval['id']]);

        $request = $this->requests->detailed($id);
        $requesterId = (int)$request['requester_id'];

        if ($decision === 'rejected') {
            $db->prepare("UPDATE procurement_requests SET status = 'rejected' WHERE id = :id")->execute([':id' => $id]);
            BudgetService::release($id);
            NotificationService::notify($requesterId, 'request_rejected', 'Request rejected', "{$request['reference']} was rejected.", 'index.php?route=request_view&id=' . $id);
        } elseif (WorkflowService::isFinalStep($id)) {
            $db->prepare("UPDATE procurement_requests SET status = 'approved' WHERE id = :id")->execute([':id' => $id]);
            BudgetService::commit((int)$request['budget_id'], $id, (float)$request['total_amount']);
            NotificationService::notify($requesterId, 'request_approved', 'Request approved', "{$request['reference']} was approved.", 'index.php?route=request_view&id=' . $id);
        } else {
            NotificationService::notify($requesterId, 'request_progress', 'Request progressed', "{$request['reference']} passed a step and awaits further approval.", 'index.php?route=request_view&id=' . $id);
        }

        AuditService::log('approval_' . $decision, 'procurement_request', $id, ['step' => $approval['step']]);
        $this->redirect('request_view&id=' . $id);
    }

    public function escalatePost(): void
    {
        $this->requirePermission('requests.approve');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }

        $id = (int)$this->input('id', 0);
        $approval = $this->pendingApprovalFor($id);
        if ($approval === null) {
            $this->deny('No pending approval found for your account.');
        }

        $manager = App::db()->query('SELECT id FROM users WHERE role_id = 4 AND active = 1 ORDER BY id LIMIT 1')->fetchColumn();
        if (!$manager) {
            http_response_code(400);
            echo 'No procurement manager is configured.';
            return;
        }

        $db = App::db();
        $db->prepare("UPDATE approvals SET status = 'escalated' WHERE id = :id")->execute([':id' => $approval['id']]);
        $db->prepare(
            'INSERT INTO escalations (approval_id, from_user_id, to_user_id, reason) VALUES (:a, :f, :t, :r)'
        )->execute([
            ':a' => $approval['id'], ':f' => App::auth()->id(), ':t' => $manager,
            ':r' => (string)$this->input('reason', 'Escalated by approver'),
        ]);
        $db->prepare(
            "UPDATE approvals SET status = 'pending', approver_id = :m, due_at = DATE_ADD(NOW(), INTERVAL 48 HOUR) WHERE id = :id"
        )->execute([':m' => $manager, ':id' => $approval['id']]);

        NotificationService::notify((int)$manager, 'approval_escalated', 'Escalated approval', "Request #{$id} was escalated to you.", 'index.php?route=request_view&id=' . $id);
        AuditService::log('escalate', 'procurement_request', $id);
        $this->redirect('request_view&id=' . $id);
    }

    public function budgetVerifyPost(): void
    {
        $this->requirePermission('budgets.manage');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }
        $id = (int)$this->input('id', 0);
        App::db()->prepare('UPDATE procurement_requests SET budget_verified_by = :u, budget_verified_at = NOW() WHERE id = :id')
            ->execute([':u' => App::auth()->id(), ':id' => $id]);
        AuditService::log('verify_budget', 'procurement_request', $id);
        $this->redirect('request_view&id=' . $id);
    }

    public function materialsVerifyPost(): void
    {
        $this->requireAuth();
        if (!App::auth()->hasRole('project_manager')) {
            $this->deny('Only a project manager can verify material requirements.');
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }
        $id = (int)$this->input('id', 0);
        App::db()->prepare('UPDATE procurement_requests SET materials_verified_by = :u, materials_verified_at = NOW() WHERE id = :id')
            ->execute([':u' => App::auth()->id(), ':id' => $id]);
        AuditService::log('verify_materials', 'procurement_request', $id);
        $this->redirect('request_view&id=' . $id);
    }

    public function waivePost(): void
    {
        $this->requirePermission('requests.waive');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }
        $approvalId = (int)$this->input('approval_id', 0);
        $reason = trim((string)$this->input('reason', ''));
        if ($reason === '') {
            http_response_code(400);
            echo 'A reason is required to waive a blocking step.';
            return;
        }
        $stmt = App::db()->prepare(
            "SELECT * FROM approvals WHERE id = :id AND status IN ('pending','escalated') AND is_advisory = 0 LIMIT 1"
        );
        $stmt->execute([':id' => $approvalId]);
        $approval = $stmt->fetch();
        if (!$approval) {
            $this->notFound('No pending blocking approval was found.');
        }
        App::db()->prepare(
            "UPDATE approvals SET status = 'approved', waived_by = :w, waived_reason = :r, acted_at = NOW(), comment = :c WHERE id = :id"
        )->execute([
            ':w' => App::auth()->id(), ':r' => $reason,
            ':c' => 'Waived: ' . $reason, ':id' => $approvalId,
        ]);
        AuditService::log('waive_approval', 'procurement_request', (int)$approval['request_id'], [
            'approval_id' => $approvalId, 'reason' => $reason,
        ]);
        $this->redirect('request_view&id=' . (int)$approval['request_id']);
    }

    private function pendingApprovalFor(int $requestId): ?array
    {
        $stmt = App::db()->prepare(
            "SELECT * FROM approvals WHERE request_id = :r AND status IN ('pending','escalated') ORDER BY step, id LIMIT 1"
        );
        $stmt->execute([':r' => $requestId]);
        $row = $stmt->fetch();
        if (!$row || (int)$row['approver_id'] !== App::auth()->id()) {
            return null;
        }
        return $row;
    }

    private function createError(string $message): void
    {
        $db = App::db();
        $this->view('request/create', [
            'csrf'        => $this->csrfToken(),
            'departments' => $db->query('SELECT * FROM departments ORDER BY name')->fetchAll(),
            'budgets'     => $db->query("SELECT b.*, d.name AS department_name FROM budgets b JOIN departments d ON d.id = b.department_id WHERE b.status = 'open' ORDER BY d.name")->fetchAll(),
            'projects'    => $db->query("SELECT * FROM projects WHERE status = 'active' ORDER BY name")->fetchAll(),
            'categories'  => $db->query('SELECT * FROM product_categories WHERE active = 1 ORDER BY name')->fetchAll(),
            'error'       => $message,
        ]);
    }
}
