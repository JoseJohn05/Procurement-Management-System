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
            'SELECT u.*, r.name AS role_name, d.name AS department_name, s.company_name, des.name AS designation_name
             FROM users u JOIN roles r ON r.id = u.role_id
             LEFT JOIN departments d ON d.id = u.department_id
             LEFT JOIN suppliers s ON s.id = u.supplier_id
             LEFT JOIN designations des ON des.id = u.designation_id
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

        $passwordError = \App\Core\Security::passwordError($password);
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $roleId === 0 || $passwordError !== null) {
            $this->showForm(null, 'Provide a name, valid email, role. ' . ($passwordError ?? ''));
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
            $this->notFound('User not found.');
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
            $this->notFound('User not found.');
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
        $user = $this->findUser($id);
        if (!$user) {
            $this->notFound('User not found.');
        }

        $token = bin2hex(random_bytes(32));
        $hours = max(1, (int)(App::config()['auth']['activation_hours'] ?? 24));
        App::db()->prepare(
            'UPDATE users SET password_setup_token_hash = :h, token_expires_at = DATE_ADD(NOW(), INTERVAL :n HOUR),
                               activated_at = NULL, must_change_password = 0 WHERE id = :id'
        )->execute([':h' => hash('sha256', $token), ':n' => $hours, ':id' => $id]);
        AuditService::log('reset_password_link', 'user', $id);

        $link = App::url('account_setup') . '&token=' . urlencode($token);
        $sent = $this->mailLink($user, $link, $hours, 'Reset your Built Environs password');
        $this->view('user/setup_link', ['target' => $user, 'link' => $link, 'hours' => $hours, 'emailSent' => $sent]);
    }

    public function changePassword(): void
    {
        // Legacy route: password change now lives on the profile page.
        $this->requireAuth();
        $this->redirect('profile');
    }

    public function profile(): void
    {
        $this->requireAuth();
        $this->showProfile('', '', 'profile');
    }

    public function updateProfilePost(): void
    {
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }

        $id = App::auth()->id();
        $name = trim((string)$this->input('name', ''));
        $email = mb_strtolower(trim((string)$this->input('email', '')));
        $phone = trim((string)$this->input('phone', ''));

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->showProfile('Provide a name and a valid email address.', '', 'profile');
            return;
        }
        if ($this->emailTaken($email, $id)) {
            $this->showProfile('That email address is already in use.', '', 'profile');
            return;
        }

        $current = $this->findUser($id);
        if ($email !== $current['email']) {
            $currentPassword = (string)$this->input('current_password', '');
            if (!password_verify($currentPassword, (string)$current['password_hash'])) {
                $this->showProfile('Your current password is required to change your email address.', '', 'profile');
                return;
            }
        }
        $picturePath = $current['profile_picture'] ?? null;

        if ($this->input('remove_picture', '0') === '1') {
            $this->removePictureFile($id);
            $picturePath = null;
        } elseif (!empty($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
            $picture = $this->storePicture($id);
            if ($picture === null) {
                $this->showProfile('The picture could not be uploaded. Use a JPG, PNG, GIF or WEBP image under 5 MB.', '', 'profile');
                return;
            }
            $this->removePictureFile($id, $picture);
            $picturePath = $picture;
        }

        App::db()->prepare('UPDATE users SET name = :n, email = :e, phone = :ph, profile_picture = :pic WHERE id = :id')
            ->execute([
                ':n' => $name, ':e' => $email, ':ph' => $phone,
                ':pic' => $picturePath, ':id' => $id,
            ]);

        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['email'] = $email;
        $_SESSION['user']['picture'] = $picturePath;

        AuditService::log('update_profile', 'user', $id);
        $this->redirect('profile&saved=1');
    }

    public function removePicturePost(): void
    {
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }
        $id = App::auth()->id();
        $this->removePictureFile($id);
        App::db()->prepare('UPDATE users SET profile_picture = NULL WHERE id = :id')->execute([':id' => $id]);
        $_SESSION['user']['picture'] = null;
        AuditService::log('remove_picture', 'user', $id);
        $this->redirect('profile&saved=1');
    }

    public function avatar(): void
    {
        $this->requireAuth();
        $id = (int)$this->input('id', 0);
        $user = $this->findUser($id);
        $relative = $user['profile_picture'] ?? null;
        $base = dirname(__DIR__, 2) . '/storage/uploads/';
        $path = $relative ? $base . $relative : '';
        $real = $path !== '' && is_file($path) ? realpath($path) : false;
        if (!$user || !$real || !str_starts_with($real, realpath($base))) {
            http_response_code(404);
            echo 'No profile picture.';
            return;
        }
        $path = $real;
        $mime = function_exists('mime_content_type') ? mime_content_type($path) : 'image/png';
        header('Content-Type: ' . ($mime ?: 'image/png'));
        header('Cache-Control: private, max-age=3600');
        readfile($path);
        exit;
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
        } elseif (($passwordError = \App\Core\Security::passwordError($new)) !== null) {
            $error = $passwordError;
        } elseif ($new !== $confirm) {
            $error = 'New passwords do not match.';
        }

        if ($error !== '') {
            $this->showProfile('', $error, 'password');
            return;
        }

        App::db()->prepare('UPDATE users SET password_hash = :p WHERE id = :id')
            ->execute([':p' => password_hash($new, PASSWORD_DEFAULT), ':id' => App::auth()->id()]);
        AuditService::log('change_password', 'user', App::auth()->id());
        $this->showProfile('', 'Your password has been changed.', 'password');
    }

    public function setupLinkPost(): void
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
            $this->notFound('User not found.');
        }

        $token = bin2hex(random_bytes(32));
        $hours = max(1, (int)(App::config()['auth']['activation_hours'] ?? 24));
        App::db()->prepare(
            'UPDATE users SET password_setup_token_hash = :h, token_expires_at = DATE_ADD(NOW(), INTERVAL :n HOUR),
                               activated_at = NULL, must_change_password = 0 WHERE id = :id'
        )->execute([
            ':h' => hash('sha256', $token), ':n' => $hours, ':id' => $id,
        ]);
        AuditService::log('issue_activation_link', 'user', $id);

        $link = App::url('account_setup') . '&token=' . urlencode($token);
        $sent = $this->mailLink($user, $link, $hours, 'Activate your Built Environs account');
        $this->view('user/setup_link', ['target' => $user, 'link' => $link, 'hours' => $hours, 'emailSent' => $sent]);
    }

    public function accountSetup(): void
    {
        $token = (string)$this->input('token', '');
        $user = $this->userByToken($token);
        if (!$user) {
            $this->deny('This activation link is invalid or has expired. Ask an administrator for a new one.');
        }
        $this->view('auth/setup_password', [
            'token' => $token,
            'user'  => $user,
            'error' => '',
            'csrf'  => $this->csrfToken(),
        ], 'auth');
    }

    public function accountSetupPost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }
        $token = (string)$this->input('token', '');
        $user = $this->userByToken($token);
        if (!$user) {
            $this->deny('This activation link is invalid or has expired.');
        }

        $password = (string)$this->input('password', '');
        $confirm = (string)$this->input('confirm_password', '');
        $error = \App\Core\Security::passwordError($password);
        if ($error === null && $password !== $confirm) {
            $error = 'Passwords do not match.';
        }
        if ($error !== null) {
            $this->view('auth/setup_password', [
                'token' => $token, 'user' => $user,
                'error' => $error,
                'csrf'  => $this->csrfToken(),
            ], 'auth');
            return;
        }

        App::db()->prepare(
            'UPDATE users SET password_hash = :p, password_setup_token_hash = NULL, token_expires_at = NULL,
                               activated_at = NOW(), active = 1, must_change_password = 0 WHERE id = :id'
        )->execute([':p' => password_hash($password, PASSWORD_DEFAULT), ':id' => (int)$user['id']]);
        AuditService::log('activate_account', 'user', (int)$user['id']);
        \App\Services\MailService::sendToAddress(
            (string)$user['email'],
            'Your Built Environs account is active',
            "Your password has been set and your account is active. You can now sign in here:\n\n" . App::url('login') . "\n\nIf you did not do this, contact your administrator immediately.",
            (string)$user['name']
        );
        $this->redirect('login&activated=1');
    }

    /** @param array<string, mixed> $user */
    private function mailLink(array $user, string $link, int $hours, string $subject): bool
    {
        return \App\Services\MailService::sendToAddress(
            (string)$user['email'],
            $subject,
            "Use the link below to choose your own password:\n\n{$link}\n\n"
                . "The link expires in {$hours} hours and can be used once. "
                . "If you did not expect this, contact your administrator.",
            (string)$user['name']
        );
    }

    private function userByToken(string $token): ?array
    {
        if ($token === '') {
            return null;
        }
        $hash = hash('sha256', $token);
        $stmt = App::db()->prepare(
            'SELECT * FROM users WHERE password_setup_token_hash = :h AND token_expires_at >= NOW() LIMIT 1'
        );
        $stmt->execute([':h' => $hash]);
        $row = $stmt->fetch();
        if (!$row || !hash_equals((string)$row['password_setup_token_hash'], $hash)) {
            return null;
        }
        return $row;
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

    private function showProfile(string $error = '', string $message = '', string $focus = 'profile'): void
    {
        $id = App::auth()->id();
        $profile = $this->findUser($id);
        $stmt = App::db()->prepare(
            'SELECT r.name AS role_name, d.name AS department_name, s.company_name
             FROM users u JOIN roles r ON r.id = u.role_id
             LEFT JOIN departments d ON d.id = u.department_id
             LEFT JOIN suppliers s ON s.id = u.supplier_id WHERE u.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $context = $stmt->fetch() ?: [];

        $this->view('user/profile', [
            'profile'        => $profile,
            'roleName'       => $context['role_name'] ?? '',
            'departmentName' => $context['department_name'] ?? '',
            'supplierName'   => $context['company_name'] ?? '',
            'error'          => $error,
            'message'        => $message,
            'focus'          => $focus,
            'saved'          => isset($_GET['saved']),
            'csrf'           => $this->csrfToken(),
        ]);
    }

    private function storePicture(int $id): ?string
    {
        $file = $_FILES['profile_picture'] ?? null;
        if (!$file || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5242880) {
            return null;
        }
        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            return null;
        }
        if (@getimagesize($file['tmp_name']) === false) {
            return null;
        }

        $dir = dirname(__DIR__, 2) . '/storage/uploads/profiles/' . $id;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return null;
        }
        $name = bin2hex(random_bytes(12)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            return null;
        }
        return 'profiles/' . $id . '/' . $name;
    }

    private function removePictureFile(int $id, ?string $keepPath = null): void
    {
        $dir = dirname(__DIR__, 2) . '/storage/uploads/profiles/' . $id;
        if (!is_dir($dir)) {
            return;
        }
        $keep = $keepPath ? basename($keepPath) : null;
        foreach (glob($dir . '/*') ?: [] as $file) {
            if ($keep !== null && basename($file) === $keep) {
                continue;
            }
            @unlink($file);
        }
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
