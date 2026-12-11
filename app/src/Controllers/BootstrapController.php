<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;
use App\Core\Security;
use App\Services\AuditService;

final class BootstrapController extends Controller
{
    public function index(): void
    {
        if ($this->adminReady()) {
            $this->redirect('login');
        }
        $this->showForm('');
    }

    public function post(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }
        if ($this->adminReady()) {
            $this->redirect('login');
        }

        $password = (string)$this->input('password', '');
        $confirm = (string)$this->input('confirm_password', '');
        $error = Security::passwordError($password);
        if ($error === null && $password !== $confirm) {
            $error = 'Passwords do not match.';
        }
        if ($error !== null) {
            $this->showForm($error);
            return;
        }

        $user = $this->bootstrapAdmin();
        if (!$user) {
            $this->deny('The bootstrap administrator account was not found.');
        }
        App::db()->prepare(
            'UPDATE users SET password_hash = :p, activated_at = NOW(), active = 1,
                               password_setup_token_hash = NULL, token_expires_at = NULL
             WHERE id = :id'
        )->execute([':p' => password_hash($password, PASSWORD_DEFAULT), ':id' => (int)$user['id']]);
        AuditService::log('bootstrap_admin', 'user', (int)$user['id']);
        \App\Services\MailService::sendToAddress(
            (string)$user['email'],
            'Built Environs administrator account active',
            'Your administrator password has been set and your account is active. You can sign in here: ' . App::url('login'),
            (string)$user['name']
        );
        $this->redirect('login&activated=1');
    }

    private function showForm(string $error): void
    {
        $this->view('auth/bootstrap', [
            'error' => $error,
            'csrf'  => $this->csrfToken(),
            'min'   => Security::minLength(),
            'max'   => Security::maxLength(),
        ], 'auth');
    }

    private function adminReady(): bool
    {
        return (bool)App::db()->query(
            "SELECT COUNT(*) FROM users u JOIN role_permission rp ON rp.role_id = u.role_id
             JOIN permissions p ON p.id = rp.permission_id
             WHERE p.slug = 'users.manage' AND u.active = 1 AND u.activated_at IS NOT NULL AND u.password_hash <> ''"
        )->fetchColumn();
    }

    private function bootstrapAdmin(): ?array
    {
        $stmt = App::db()->prepare(
            "SELECT * FROM users WHERE email = 'benjamin.katola@built-environs.mw' LIMIT 1"
        );
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
