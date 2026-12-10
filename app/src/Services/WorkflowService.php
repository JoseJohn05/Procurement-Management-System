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

        $reqStmt = $db->prepare(
            'SELECT requester_id, project_id, contract_related, category_id FROM procurement_requests WHERE id = :id LIMIT 1'
        );
        $reqStmt->execute([':id' => $requestId]);
        $request = $reqStmt->fetch() ?: [];
        $requesterId = (int)($request['requester_id'] ?? 0);
        $projectId = (int)($request['project_id'] ?? 0) ?: (int)($projectId ?? 0);
        $contractRelated = !empty($request['contract_related']);
        $categoryId = (int)($request['category_id'] ?? 0);
        $safetyId = (int)$db->query("SELECT id FROM product_categories WHERE name = 'Safety equipment' LIMIT 1")->fetchColumn();
        $isSafety = $safetyId > 0 && $categoryId === $safetyId;

        $rules = $db->query('SELECT * FROM approval_rules WHERE active = 1 ORDER BY step_order, id')->fetchAll();
        $due = date('Y-m-d H:i:s', time() + self::SLA_HOURS * 3600);

        foreach ($rules as $rule) {
            if (!self::ruleApplies($rule, $amount, $projectId, $contractRelated, $isSafety)) {
                continue;
            }
            $userId = self::approverFor((int)$rule['role_id'], $projectId, $requesterId);
            if ($userId === null) {
                continue;
            }

            $advisory = empty($rule['blocking']);
            $status = $advisory ? 'noted' : 'pending';
            $stmt = $db->prepare(
                'INSERT INTO approvals (rule_id, is_advisory, request_id, approver_id, step, status, due_at)
                 VALUES (:rule, :adv, :r, :u, :s, :st, :d)'
            );
            $stmt->execute([
                ':rule' => (int)$rule['id'], ':adv' => $advisory ? 1 : 0,
                ':r' => $requestId, ':u' => $userId, ':s' => (int)$rule['step_order'],
                ':st' => $status, ':d' => $advisory ? null : $due,
            ]);

            $type = $advisory ? 'advisory_note' : 'approval_request';
            $message = $advisory
                ? 'Your advisory review was recorded for a procurement request.'
                : 'A procurement request is waiting for your approval.';
            NotificationService::notify($userId, $type, ($advisory ? 'Advisory review - ' : 'Approval requested - ') . $rule['slug'], $message, 'index.php?route=request_view&id=' . $requestId);
        }
    }

    /** @param array<string, mixed> $rule */
    private static function ruleApplies(array $rule, float $amount, int $projectId, bool $contractRelated, bool $isSafety): bool
    {
        if ($amount < (float)$rule['min_amount']) {
            return false;
        }
        if ($rule['max_amount'] !== null && $amount > (float)$rule['max_amount']) {
            return false;
        }
        return match ($rule['rule_condition']) {
            'project'   => $projectId > 0,
            'contract'  => $contractRelated,
            'safety'    => $isSafety,
            'quantity'  => true, // every submitted request has at least one quantified line item
            default     => true,
        };
    }

    private static function approverFor(int $roleId, int $projectId, int $requesterId): ?int
    {
        if ($roleId === 7 && $projectId > 0) {
            $manager = self::projectManager($projectId, $requesterId);
            if ($manager !== null) {
                return $manager;
            }
        }
        return self::firstUserInRole($roleId, $requesterId);
    }

    private static function projectManager(int $projectId, int $requesterId): ?int
    {
        $stmt = App::db()->prepare('SELECT manager_user_id FROM projects WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $projectId]);
        $managerId = (int)$stmt->fetchColumn();
        if ($managerId > 0 && $managerId !== $requesterId) {
            return $managerId;
        }
        return self::firstUserInRole(7, $requesterId);
    }

    private static function firstUserInRole(int $roleId, int $requesterId): ?int
    {
        $stmt = App::db()->prepare(
            'SELECT id FROM users WHERE role_id = :r AND active = 1 AND id <> :exclude ORDER BY id LIMIT 1'
        );
        $stmt->execute([':r' => $roleId, ':exclude' => $requesterId]);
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
