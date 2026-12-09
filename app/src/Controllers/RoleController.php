<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;
use App\Services\AuditService;

final class RoleController extends Controller
{
    public function index(): void
    {
        $this->requirePermission('users.manage');
        $db = App::db();

        $roles = $db->query(
            'SELECT r.*, COUNT(rp.permission_id) AS permission_count
             FROM roles r LEFT JOIN role_permission rp ON rp.role_id = r.id
             GROUP BY r.id ORDER BY r.id'
        )->fetchAll();

        $assigned = [];
        foreach ($db->query('SELECT role_id, slug FROM role_permission rp JOIN permissions p ON p.id = rp.permission_id')->fetchAll() as $row) {
            $assigned[(int)$row['role_id']][] = $row['slug'];
        }

        $this->view('role/index', [
            'roles'    => $roles,
            'assigned' => $assigned,
        ]);
    }

    public function edit(): void
    {
        $this->requirePermission('users.manage');
        $role = $this->findRole((int)$this->input('id', 0));
        if (!$role) {
            http_response_code(404);
            echo 'Role not found.';
            return;
        }
        $this->showForm($role, '');
    }

    public function updatePost(): void
    {
        $this->requirePermission('users.manage');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }

        $roleId = (int)$this->input('id', 0);
        $role = $this->findRole($roleId);
        if (!$role) {
            http_response_code(404);
            echo 'Role not found.';
            return;
        }

        $submitted = $this->input('permissions', []);
        $ids = [];
        if (is_array($submitted)) {
            foreach ($submitted as $value) {
                $id = (int)$value;
                if ($id > 0) {
                    $ids[$id] = $id;
                }
            }
        }

        // Guard against removing the current user's own management access.
        $myRole = (int)(App::auth()->user()['role_id'] ?? 0);
        if ($roleId === $myRole) {
            $manage = App::db()->query("SELECT id FROM permissions WHERE slug = 'users.manage' LIMIT 1")->fetchColumn();
            if ($manage && !isset($ids[(int)$manage])) {
                $this->showForm($role, 'You cannot remove users.manage from your own role; you would lose access to this page.');
                return;
            }
        }

        $db = App::db();
        $db->beginTransaction();
        try {
            $db->prepare('DELETE FROM role_permission WHERE role_id = :r')->execute([':r' => $roleId]);
            $insert = $db->prepare('INSERT IGNORE INTO role_permission (role_id, permission_id) VALUES (:r, :p)');
            foreach ($ids as $permissionId) {
                $insert->execute([':r' => $roleId, ':p' => $permissionId]);
            }
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->showForm($role, 'Could not save permissions: ' . $e->getMessage());
            return;
        }

        AuditService::log('update_role_permissions', 'role', $roleId, [
            'permission_ids' => array_values($ids),
        ]);
        $this->redirect('roles');
    }

    private function findRole(int $id): ?array
    {
        $stmt = App::db()->prepare('SELECT * FROM roles WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function showForm(array $role, string $error): void
    {
        $db = App::db();
        $permissions = $db->query('SELECT * FROM permissions ORDER BY slug')->fetchAll();
        $stmt = $db->prepare('SELECT permission_id FROM role_permission WHERE role_id = :r');
        $stmt->execute([':r' => (int)$role['id']]);
        $selected = array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));

        $this->view('role/form', [
            'role'        => $role,
            'permissions' => $permissions,
            'selected'    => $selected,
            'error'       => $error,
            'csrf'        => $this->csrfToken(),
        ]);
    }
}
