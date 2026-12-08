<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;
use App\Models\BudgetModel;
use App\Services\AuditService;

final class BudgetController extends Controller
{
    private BudgetModel $budgets;

    public function __construct()
    {
        $this->budgets = new BudgetModel();
    }

    public function index(): void
    {
        $this->requireBudgetAccess();
        $this->view('budget/index', [
            'budgets'  => $this->budgets->allWithDepartment(),
            'canEdit'  => App::auth()->hasPermission('budgets.manage'),
            'csrf'     => $this->csrfToken(),
        ]);
    }

    public function create(): void
    {
        $this->requirePermission('budgets.manage');
        $this->showForm(null, '');
    }

    public function store(): void
    {
        $this->requirePermission('budgets.manage');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }

        $departmentId = (int)$this->input('department_id', 0);
        $year = trim((string)$this->input('financial_year', ''));
        $total = (float)$this->input('total_amount', 0);

        if ($departmentId === 0 || $year === '' || !preg_match('/^\d{4}$/', $year) || $total <= 0) {
            $this->showForm(null, 'Select a department, enter a 4-digit year and a positive amount.');
            return;
        }

        if (!$this->unique($departmentId, $year)) {
            $this->showForm(null, 'A budget for this department and year already exists.');
            return;
        }

        $id = $this->budgets->insert([
            'department_id' => $departmentId,
            'financial_year' => $year,
            'total_amount' => $total,
            'committed_amount' => 0,
            'status' => 'open',
        ]);
        AuditService::log('create_budget', 'budget', $id, ['year' => $year, 'total' => $total]);
        $this->redirect('budgets');
    }

    public function edit(): void
    {
        $this->requirePermission('budgets.manage');
        $id = (int)$this->input('id', 0);
        $budget = $this->budgets->detailed($id);
        if (!$budget) {
            http_response_code(404);
            echo 'Budget not found.';
            return;
        }
        $this->showForm($budget, '');
    }

    public function updatePost(): void
    {
        $this->requirePermission('budgets.manage');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }

        $id = (int)$this->input('id', 0);
        $budget = $this->budgets->detailed($id);
        if (!$budget) {
            http_response_code(404);
            echo 'Budget not found.';
            return;
        }

        $departmentId = (int)$this->input('department_id', 0);
        $year = trim((string)$this->input('financial_year', ''));
        $total = (float)$this->input('total_amount', 0);
        $status = (string)$this->input('status', 'open');

        if ($departmentId === 0 || !preg_match('/^\d{4}$/', $year) || $total <= 0 || !in_array($status, ['open', 'closed'], true)) {
            $this->showForm($budget, 'Select a department, enter a 4-digit year and a positive amount.');
            return;
        }
        if ($total < (float)$budget['committed_amount']) {
            $this->showForm($budget, 'Budget cannot be less than the amount already committed.');
            return;
        }
        if (($departmentId !== (int)$budget['department_id'] || $year !== $budget['financial_year']) && !$this->unique($departmentId, $year)) {
            $this->showForm($budget, 'A budget for this department and year already exists.');
            return;
        }

        $this->budgets->update($id, [
            'department_id'  => $departmentId,
            'financial_year' => $year,
            'total_amount'   => $total,
            'status'         => $status,
        ]);
        AuditService::log('update_budget', 'budget', $id, ['total' => $total, 'status' => $status]);
        $this->redirect('budgets');
    }

    public function closePost(): void
    {
        $this->requirePermission('budgets.manage');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }
        $id = (int)$this->input('id', 0);
        $budget = $this->budgets->detailed($id);
        if (!$budget) {
            http_response_code(404);
            echo 'Budget not found.';
            return;
        }
        $this->budgets->update($id, ['status' => 'closed']);
        AuditService::log('close_budget', 'budget', $id);
        $this->redirect('budgets');
    }

    private function requireBudgetAccess(): void
    {
        $this->requireAuth();
        if (!App::auth()->hasPermission('budgets.manage') && !App::auth()->hasPermission('reports.view')) {
            http_response_code(403);
            echo '403 - You do not have permission to view budgets.';
            exit;
        }
    }

    private function unique(int $departmentId, string $year): bool
    {
        $stmt = App::db()->prepare('SELECT COUNT(*) FROM budgets WHERE department_id = :d AND financial_year = :y');
        $stmt->execute([':d' => $departmentId, ':y' => $year]);
        return (int)$stmt->fetchColumn() === 0;
    }

    private function showForm(?array $budget, string $error): void
    {
        $db = App::db();
        $this->view('budget/form', [
            'budget'      => $budget,
            'departments' => $db->query('SELECT * FROM departments ORDER BY name')->fetchAll(),
            'error'       => $error,
            'csrf'        => $this->csrfToken(),
            'commitments' => $budget ? $this->budgets->commitmentCount((int)$budget['id']) : 0,
        ]);
    }
}
