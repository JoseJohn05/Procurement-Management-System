<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;

final class AuditService
{
    public static function log(string $action, string $entity, ?int $entityId = null, array $details = []): void
    {
        $auth = App::auth();
        $stmt = App::db()->prepare(
            'INSERT INTO audit_logs (user_id, action, entity, entity_id, details, ip) VALUES (:u, :a, :e, :i, :d, :ip)'
        );
        $stmt->execute([
            ':u'  => $auth->check() ? $auth->id() : null,
            ':a'  => $action,
            ':e'  => $entity,
            ':i'  => $entityId,
            ':d'  => $details ? json_encode($details) : null,
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }
}
