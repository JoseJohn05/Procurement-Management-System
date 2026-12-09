<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;
use App\Services\AuditService;

final class ProjectController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();
        $db = App::db();
        if (App::auth()->hasPermission('users.manage')) {
            $projects = $db->query(
                'SELECT p.*, u.name AS manager_name, (SELECT COUNT(*) FROM procurement_requests r WHERE r.project_id = p.id) AS request_count
                 FROM projects p LEFT JOIN users u ON u.id = p.manager_user_id ORDER BY p.id DESC'
            )->fetchAll();
        } elseif (App::auth()->hasRole('project_manager')) {
            $stmt = $db->prepare(
                'SELECT p.*, u.name AS manager_name, (SELECT COUNT(*) FROM procurement_requests r WHERE r.project_id = p.id) AS request_count
                 FROM projects p LEFT JOIN users u ON u.id = p.manager_user_id WHERE p.manager_user_id = :id ORDER BY p.id DESC'
            );
            $stmt->execute([':id' => App::auth()->id()]);
            $projects = $stmt->fetchAll();
        } else {
            $this->deny('You do not have access to projects.');
        }

        $this->view('project/index', [
            'projects' => $projects,
            'canCreate' => App::auth()->hasPermission('users.manage'),
        ]);
    }

    public function create(): void
    {
        $this->requirePermission('users.manage');
        $this->showForm('');
    }

    public function store(): void
    {
        $this->requirePermission('users.manage');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }
        $code = trim((string)$this->input('code', ''));
        $name = trim((string)$this->input('name', ''));
        $description = trim((string)$this->input('description', ''));
        $managerId = (int)$this->input('manager_user_id', 0) ?: null;

        if ($code === '' || $name === '') {
            $this->showForm('Provide a project code and name.');
            return;
        }
        $stmt = App::db()->prepare('SELECT COUNT(*) FROM projects WHERE code = :c');
        $stmt->execute([':c' => $code]);
        if ((int)$stmt->fetchColumn() > 0) {
            $this->showForm('That project code already exists.');
            return;
        }

        App::db()->prepare(
            'INSERT INTO projects (code, name, description, manager_user_id, status) VALUES (:c, :n, :d, :m, :s)'
        )->execute([
            ':c' => $code, ':n' => $name, ':d' => $description,
            ':m' => $managerId, ':s' => (string)$this->input('status', 'active') === 'closed' ? 'closed' : 'active',
        ]);
        $id = (int)App::db()->lastInsertId();
        AuditService::log('create_project', 'project', $id);
        $this->redirect('projects');
    }

    private function showForm(string $error): void
    {
        $managers = App::db()->query("SELECT id, name FROM users WHERE role_id = 7 AND active = 1 ORDER BY name")->fetchAll();
        $this->view('project/form', [
            'managers' => $managers,
            'error'    => $error,
            'csrf'     => $this->csrfToken(),
        ]);
    }
}
