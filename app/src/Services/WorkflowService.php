<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use PDO;

final class WorkflowService
{
    /** Escalate an approval that has passed its due date to the next authority. */
    public const SLA_HOURS = 48;

    public static function start(int $requestId, float $amount, ?int $projectId = null): void
    {
        $db = App::db();
        $db->prepare("UPDATE procurement_requests SET status = 'pending_approval' WHERE id = :id")
            ->execute([':id' => $requestId]);

        // Each entry is [approver user id, step number]. Project requests first go
        // to the project manager, who verifies the material requirement.
        $steps = [];
        $step = 1;
        if ($projectId !== null && $projectId > 0) {
            $projectManager = self::projectManager($projectId, $requestId);
            if ($projectManager !== null) {
                $steps[] = [$projectManager, $step++];
            }
        }
        $officer = self::firstUserInRole(3, $requestId);
        if ($officer !== null) {
            $steps[] = [$officer, $step++];
        }
        $manager = self::firstUserInRole(4, $requestId);
        if ($manager !== null) {
            $steps[] = [$manager, $step++];
        }
        if ($amount >= 5000000.00) {
            $finance = self::firstUserInRole(5, $requestId);
            if ($finance !== null) {
                $steps[] = [$finance, $step++];
            }
        }

        $due = date('Y-m-d H:i:s', time() + self::SLA_HOURS * 3600);
        foreach ($steps as [$userId, $stepNumber]) {
            $stmt = $db->prepare(
                'INSERT INTO approvals (request_id, approver_id, step, status, due_at) VALUES (:r, :u, :s, :st, :d)'
            );
            $stmt->execute([':r' => $requestId, ':u' => $userId, ':s' => $stepNumber, ':st' => 'pending', ':d' => $due]);
            NotificationService::notify($userId, 'approval_request', 'Approval requested - step ' . $stepNumber, 'A procurement request is waiting for your approval.', 'index.php?route=request_view&id=' . $requestId);
        }
    }

    private static function projectManager(int $projectId, int $requestId): ?int
    {
        $stmt = App::db()->prepare('SELECT manager_user_id FROM projects WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $projectId]);
        $managerId = (int)$stmt->fetchColumn();
        if ($managerId > 0) {
            return $managerId;
        }
        return self::firstUserInRole(7, $requestId);
    }

    private static function firstUserInRole(int $roleId, int $requestId): ?int
    {
        $stmt = App::db()->prepare(
            'SELECT id FROM users WHERE role_id = :r AND active = 1 AND id NOT IN (SELECT requester_id FROM procurement_requests WHERE id = :q) ORDER BY id LIMIT 1'
        );
        $stmt->execute([':r' => $roleId, ':q' => $requestId]);
        $id = $stmt->fetchColumn();
        return $id ? (int)$id : null;
    }

    public static function isFinalStep(int $requestId): bool
    {
        $stmt = App::db()->prepare(
            "SELECT COUNT(*) FROM approvals WHERE request_id = :r AND status IN ('pending','escalated')"
        );
        $stmt->execute([':r' => $requestId]);
        return (int)$stmt->fetchColumn() === 0;
    }

    public static function overdue(): array
    {
        return App::db()->query(
            "SELECT a.*, r.reference FROM approvals a JOIN procurement_requests r ON r.id = a.request_id
             WHERE a.status = 'pending' AND a.due_at < NOW()"
        )->fetchAll();
    }
}
