<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

final class Auth
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start([
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
            ]);
        }
    }

    public function attempt(string $email, string $password): bool
    {
        $stmt = $this->db->prepare(
            'SELECT u.*, r.slug AS role_slug, r.name AS role_name
             FROM users u JOIN roles r ON r.id = u.role_id
             WHERE u.email = :email AND u.active = 1 LIMIT 1'
        );
        $stmt->execute([':email' => mb_strtolower(trim($email))]);
        $user = $stmt->fetch();

        if ($user && !empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
            return false;
        }

        if (!$user || $user['password_hash'] === '' || !password_verify($password, $user['password_hash'])) {
            if ($user) {
                $attempts = (int)$user['failed_logins'] + 1;
                $lock = $attempts >= 5 ? date('Y-m-d H:i:s', time() + 15 * 60) : null;
                $this->db->prepare('UPDATE users SET failed_logins = :n, locked_until = :l WHERE id = :id')
                    ->execute([':n' => $lock ? 0 : $attempts, ':l' => $lock, ':id' => (int)$user['id']]);
            }
            return false;
        }

        $this->db->prepare('UPDATE users SET failed_logins = 0, locked_until = NULL WHERE id = :id')
            ->execute([':id' => (int)$user['id']]);

        $permStmt = $this->db->prepare(
            'SELECT p.slug FROM permissions p
             JOIN role_permission rp ON rp.permission_id = p.id
             WHERE rp.role_id = :role_id'
        );
        $permStmt->execute([':role_id' => $user['role_id']]);

        $_SESSION['user'] = [
            'id'          => (int)$user['id'],
            'name'        => $user['name'],
            'email'       => $user['email'],
            'role_id'     => (int)$user['role_id'],
            'role_slug'   => $user['role_slug'],
            'role_name'   => $user['role_name'],
            'supplier_id' => !empty($user['supplier_id']) ? (int)$user['supplier_id'] : null,
            'picture'     => $user['profile_picture'] ?? null,
            'must_change_password' => !empty($user['must_change_password']),
            'permissions' => $permStmt->fetchAll(PDO::FETCH_COLUMN),
        ];
        if (!headers_sent()) {
            session_regenerate_id(true);
        }

        return true;
    }

    public function check(): bool
    {
        return isset($_SESSION['user']['id']);
    }

    public function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public function id(): int
    {
        return (int)($_SESSION['user']['id'] ?? 0);
    }

    public function role(): string
    {
        return (string)($_SESSION['user']['role_slug'] ?? '');
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role(), $roles, true);
    }

    public function hasPermission(string $slug): bool
    {
        return in_array($slug, $_SESSION['user']['permissions'] ?? [], true);
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }
}
