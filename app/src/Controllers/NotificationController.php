<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;

final class NotificationController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();
        $stmt = App::db()->prepare('SELECT * FROM notifications WHERE user_id = :u ORDER BY created_at DESC LIMIT 100');
        $stmt->execute([':u' => App::auth()->id()]);
        $this->view('notification/index', [
            'notifications' => $stmt->fetchAll(),
            'csrf'          => $this->csrfToken(),
        ]);
    }

    public function markReadPost(): void
    {
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }
        $id = (int)$this->input('id', 0);
        App::db()->prepare('UPDATE notifications SET read_at = NOW() WHERE id = :id AND user_id = :u')
            ->execute([':id' => $id, ':u' => App::auth()->id()]);
        $this->redirect('notifications');
    }

    public function markAllPost(): void
    {
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }
        App::db()->prepare('UPDATE notifications SET read_at = NOW() WHERE user_id = :u AND read_at IS NULL')
            ->execute([':u' => App::auth()->id()]);
        $this->redirect('notifications');
    }
}
