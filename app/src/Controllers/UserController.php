<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;
use App\Services\AuditService;

final class UserController extends Controller
{
    public function index(): void
    {
        $this->requirePermission('users.manage');
        $users = App::db()->query(
            'SELECT u.*, r.name AS role_name, d.name AS department_name, s.company_name
             FROM users u JOIN roles r ON r.id = u.role_id
             LEFT JOIN departments d ON d.id = u.department_id
             LEFT JOIN suppliers s ON s.id = u.supplier_id
             ORDER BY u.id'
        )->fetchAll();
        $this->view('user/index', ['users' => $users, 'csrf' => $this->csrfToken()]);
    }

    public function create(): void
    {
        $this->requirePermission('users.manage');
        $this->showForm(null, '');
    }

    public function store(): void
    {
        $this->requirePermission('users.manage');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }

        $name = trim((string)$this->input('name', ''));
        $email = mb_strtolower(trim((string)$this->input('email', '')));
        $roleId = (int)$this->input('role_id', 0);
        $departmentId = (int)$this->input('department_id', 0) ?: null;
        $password = (string)$this->input('password', '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $roleId === 0 || strlen($password) < 8) {
            $this->showForm(null, 'Provide a name, valid email, role and a password of at least 8 characters.');
            return;
        }
        if ($this->emailTaken($email)) {
            $this->showForm(null, 'That email is already in use.');
            return;
        }
        if (!$this->roleExists($roleId)) {
            $this->showForm(null, 'Unknown role.');
            return;
        }

        $id = $this->insertUser([
            'name' => $name, 'email' => $email, 'password' => $password,
            'role_id' => $roleId, 'department_id' => $departmentId,
        ]);
        AuditService::log('create_user', 'user', $id, ['email' => $email, 'role_id' => $roleId]);
        $this->redirect('users');
    }

    public function edit(): void
    {
        $this->requirePermission('users.manage');
        $user = $this->findUser((int)$this->input('id', 0));
        if (!$user) {
            http_response_code(404);
            echo 'User not found.';
            return;
        }
        $this->showForm($user, '');
    }

    public function updatePost(): void
    {
        $this->requirePermission('users.manage');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }

        $id = (int)$this->input('id', 0);
        $user = $this->findUser($id);
        if (!$user) {
            http_response_code(404);
            echo 'User not found.';
            return;
        }

        $name = trim((string)$this->input('name', ''));
        $email = mb_strtolower(trim((string)$this->input('email', '')));
        $roleId = (int)$this->input('role_id', 0);
        $departmentId = (int)$this->input('department_id', 0) ?: null;
        $active = $this->input('active', '0') === '1' ? 1 : 0;

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $roleId === 0 || !$this->roleExists($roleId)) {
            $this->showForm($user, 'Provide a name, valid email and role.');
            return;
        }
        if ($email !== $user['email'] && $this->emailTaken($email, $id)) {
            $this->showForm($user, 'That email is already in use.');
            return;
        }

        App::db()->prepare(
            'UPDATE users SET name = :n, email = :e, role_id = :r, department_id = :d, active = :a WHERE id = :id'
        )->execute([':n' => $name, ':e' => $email, ':r' => $roleId, ':d' => $departmentId, ':a' => $active, ':id' => $id]);

        AuditService::log('update_user', 'user', $id, ['email' => $email, 'active' => $active]);
        $this->redirect('users');
    }

    public function resetPasswordPost(): void
    {
        $this->requirePermission('users.manage');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }

        $id = (int)$this->input('id', 0);
        $password = (string)$this->input('new_password', '');
        if (strlen($password) < 8) {
            http_response_code(400);
            echo 'Password must be at least 8 characters.';
            return;
        }

        App::db()->prepare('UPDATE users SET password_hash = :p WHERE id = :id')
            ->execute([':p' => password_hash($password, PASSWORD_DEFAULT), ':id' => $id]);
        AuditService::log('reset_password', 'user', $id);
        $this->redirect('users');
    }

    public function changePassword(): void
    {
        $this->requireAuth();
        $this->view('user/change_password', [
            'csrf' => $this->csrfToken(),
            'error' => '',
            'message' => '',
        ]);
    }

    public function changePasswordPost(): void
    {
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }

        $current = (string)$this->input('current_password', '');
        $new = (string)$this->input('new_password', '');
        $confirm = (string)$this->input('confirm_password', '');

        $stmt = App::db()->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => App::auth()->id()]);
        $hash = (string)$stmt->fetchColumn();

        $error = '';
        if (!password_verify($current, $hash)) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 8) {
            $error = 'New password must be at least 8 characters.';
        } elseif ($new !== $confirm) {
            $error = 'New passwords do not match.';
        }

        if ($error !== '') {
            $this->view('user/change_password', ['csrf' => $this->csrfToken(), 'error' => $error, 'message' => '']);
            return;
        }

        App::db()->prepare('UPDATE users SET password_hash = :p WHERE id = :id')
            ->execute([':p' => password_hash($new, PASSWORD_DEFAULT), ':id' => App::auth()->id()]);
        AuditService::log('change_password', 'user', App::auth()->id());
        $this->view('user/change_password', [
            'csrf' => $this->csrfToken(), 'error' => '', 'message' => 'Your password has been changed.',
        ]);
    }

    private function insertUser(array $data): int
    {
        $stmt = App::db()->prepare(
            'INSERT INTO users (name, email, password_hash, role_id, department_id, active) VALUES (:n, :e, :p, :r, :d, 1)'
        );
        $stmt->execute([
            ':n' => $data['name'], ':e' => $data['email'],
            ':p' => password_hash($data['password'], PASSWORD_DEFAULT),
            ':r' => $data['role_id'], ':d' => $data['department_id'],
        ]);
        return (int)App::db()->lastInsertId();
    }

    private function findUser(int $id): ?array
    {
        $stmt = App::db()->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function emailTaken(string $email, int $exceptId = 0): bool
    {
        $stmt = App::db()->prepare('SELECT COUNT(*) FROM users WHERE email = :e AND id <> :id');
        $stmt->execute([':e' => $email, ':id' => $exceptId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    private function roleExists(int $roleId): bool
    {
        $stmt = App::db()->prepare('SELECT COUNT(*) FROM roles WHERE id = :id');
        $stmt->execute([':id' => $roleId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    private function showForm(?array $user, string $error): void
    {
        $db = App::db();
        $this->view('user/form', [
            'user'        => $user,
            'roles'       => $db->query('SELECT * FROM roles ORDER BY name')->fetchAll(),
            'departments' => $db->query('SELECT * FROM departments ORDER BY name')->fetchAll(),
            'error'       => $error,
            'csrf'        => $this->csrfToken(),
        ]);
    }
}
