<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use PDO;

final class NotificationService
{
    public static function notify(int $userId, string $type, string $title, string $body = '', string $link = ''): void
    {
        $stmt = App::db()->prepare(
            'INSERT INTO notifications (user_id, type, title, body, link) VALUES (:u, :t, :ti, :b, :l)'
        );
        $stmt->execute([
            ':u'  => $userId,
            ':t'  => $type,
            ':ti' => $title,
            ':b'  => $body,
            ':l'  => $link,
        ]);

        // Email is optional; the in-app notification is always recorded first.
        if (!empty(App::config()['mail']['enabled'])) {
            MailService::sendToUser($userId, $title, $body !== '' ? $body : $title);
        }
    }

    public static function unreadCount(int $userId): int
    {
        $stmt = App::db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :u AND read_at IS NULL');
        $stmt->execute([':u' => $userId]);
        return (int)$stmt->fetchColumn();
    }
}
