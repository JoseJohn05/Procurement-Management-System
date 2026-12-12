<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;
use App\Services\AuditService;

final class AdminController extends Controller
{
    public function index(): void
    {
        $this->requirePermission('users.manage');
        $db = App::db();

        $metrics = [
            'users'          => (int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            'active_users'   => (int)$db->query('SELECT COUNT(*) FROM users WHERE active = 1')->fetchColumn(),
            'needs_setup'    => (int)$db->query('SELECT COUNT(*) FROM users WHERE activated_at IS NULL')->fetchColumn(),
            'roles'          => (int)$db->query('SELECT COUNT(*) FROM roles')->fetchColumn(),
            'pending_suppliers' => (int)$db->query("SELECT COUNT(*) FROM suppliers WHERE status = 'pending'")->fetchColumn(),
            'pending_approvals'=> (int)$db->query("SELECT COUNT(*) FROM approvals WHERE status IN ('pending','escalated')")->fetchColumn(),
            'open_tenders'   => (int)$db->query("SELECT COUNT(*) FROM tenders WHERE status = 'published'")->fetchColumn(),
            'pending_invoices'=> (int)$db->query("SELECT COUNT(*) FROM invoices WHERE status = 'pending'")->fetchColumn(),
        ];

        $users = $db->query(
            'SELECT u.*, r.name AS role_name, des.name AS designation_name, sup.name AS supervisor_name
             FROM users u JOIN roles r ON r.id = u.role_id
             LEFT JOIN designations des ON des.id = u.designation_id
             LEFT JOIN users sup ON sup.id = u.supervisor_id
             ORDER BY u.id'
        )->fetchAll();

        $roles = $db->query(
            'SELECT r.*, COUNT(rp.permission_id) AS permission_count, COUNT(u.id) AS user_count
             FROM roles r LEFT JOIN role_permission rp ON rp.role_id = r.id
             LEFT JOIN users u ON u.role_id = r.id
             GROUP BY r.id ORDER BY r.id'
        )->fetchAll();

        $audit = $db->query(
            'SELECT a.*, u.name AS user_name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.id DESC LIMIT 8'
        )->fetchAll();

        $this->view('admin/index', [
            'metrics'     => $metrics,
            'users'       => $users,
            'roles'       => $roles,
            'audit'       => $audit,
            'rolesList'   => $db->query('SELECT id, name FROM roles ORDER BY name')->fetchAll(),
            'designations'=> $db->query('SELECT id, name FROM designations WHERE active = 1 ORDER BY name')->fetchAll(),
            'csrf'        => $this->csrfToken(),
        ]);
    }

    public function mailTest(): void
    {
        $this->requirePermission('users.manage');
        $cfg = App::config()['mail'];
        $this->view('admin/mail_test', [
            'recipient' => (string)($cfg['test_recipient'] ?? '') ?: (string)($cfg['user'] ?? ''),
            'enabled'   => !empty($cfg['enabled']),
            'result'    => null,
            'error'     => '',
            'csrf'      => $this->csrfToken(),
        ]);
    }

    public function mailTestPost(): void
    {
        $this->requirePermission('users.manage');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }
        $to = trim((string)$this->input('recipient', ''));
        $cfg = App::config()['mail'];
        $error = '';
        $result = null;
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid email address.';
        } elseif (empty($cfg['enabled'])) {
            $error = 'SMTP is disabled. Enable it in app/config/config.local.php.';
        } else {
            $result = \App\Services\MailService::sendToAddress(
                $to,
                'Built Environs SMTP test',
                'If you received this message, SMTP is configured correctly.'
            );
        }
        $this->view('admin/mail_test', [
            'recipient' => $to,
            'enabled'   => !empty($cfg['enabled']),
            'result'    => $result,
            'error'     => $error,
            'csrf'      => $this->csrfToken(),
        ]);
    }

    public function userStore(): void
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
        $designationId = (int)$this->input('designation_id', 0) ?: null;
        $supervisorId = (int)$this->input('supervisor_id', 0) ?: null;
        $departmentId = (int)$this->input('department_id', 0) ?: null;

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $roleId === 0) {
            $this->deny('Provide a name, valid email and role.');
        }
        $stmt = App::db()->prepare('SELECT COUNT(*) FROM users WHERE email = :e');
        $stmt->execute([':e' => $email]);
        if ((int)$stmt->fetchColumn() > 0) {
            $this->deny('That email address is already in use.');
        }

        App::db()->prepare(
            'INSERT INTO users (name, email, password_hash, role_id, designation_id, supervisor_id, department_id, active)
             VALUES (:n, :e, \'\', :r, :d, :s, :dep, 1)'
        )->execute([
            ':n' => $name, ':e' => $email, ':r' => $roleId,
            ':d' => $designationId, ':s' => $supervisorId, ':dep' => $departmentId,
        ]);
        $id = (int)App::db()->lastInsertId();

        $token = bin2hex(random_bytes(32));
        $hours = max(1, (int)(App::config()['auth']['activation_hours'] ?? 24));
        App::db()->prepare(
            'UPDATE users SET password_setup_token_hash = :h, token_expires_at = DATE_ADD(NOW(), INTERVAL :n HOUR) WHERE id = :id'
        )->execute([':h' => hash('sha256', $token), ':n' => $hours, ':id' => $id]);
        AuditService::log('create_user', 'user', $id, ['email' => $email]);

        $link = App::url('account_setup') . '&token=' . urlencode($token);
        $target = ['id' => $id, 'name' => $name, 'email' => $email];
        $sent = \App\Services\MailService::sendToAddress(
            $email,
            'Activate your Built Environs account',
            "Use the link below to choose your own password:\n\n{$link}\n\n"
                . "The link expires in {$hours} hours and can be used once. "
                . "If you did not expect this, contact your administrator.",
            $name
        );
        $this->view('user/setup_link', ['target' => $target, 'link' => $link, 'hours' => $hours, 'emailSent' => $sent]);
    }
}
