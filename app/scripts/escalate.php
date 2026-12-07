<?php
declare(strict_types=1);

/**
 * SLA escalation job. Run periodically (e.g. Windows Task Scheduler every hour):
 *   C:\xampp\php\php.exe "C:\xampp\htdocs\Procurement Management System\app\scripts\escalate.php"
 */
require dirname(__DIR__) . '/src/autoload.php';

use App\Core\App;
use App\Services\AuditService;
use App\Services\NotificationService;
use App\Services\WorkflowService;

App::boot(require dirname(__DIR__) . '/config/config.php');

$db = App::db();
$overdue = WorkflowService::overdue();
$count = 0;

$managerRow = $db->query('SELECT id FROM users WHERE role_id = 4 AND active = 1 ORDER BY id LIMIT 1')->fetch();
if (!$managerRow) {
    echo "No procurement manager configured.\n";
    exit(1);
}
$managerId = (int)$managerRow['id'];

foreach ($overdue as $approval) {
    $db->beginTransaction();
    try {
        $db->prepare("UPDATE approvals SET status = 'escalated' WHERE id = :id")->execute([':id' => $approval['id']]);
        $db->prepare('INSERT INTO escalations (approval_id, from_user_id, to_user_id, reason) VALUES (:a, :f, :t, :r)')
            ->execute([
                ':a'  => $approval['id'],
                ':f'  => $approval['approver_id'],
                ':t'  => $managerId,
                ':r'  => 'SLA expired at ' . $approval['due_at'],
            ]);
        $db->prepare("UPDATE approvals SET status = 'pending', approver_id = :m, due_at = DATE_ADD(NOW(), INTERVAL 48 HOUR) WHERE id = :id")
            ->execute([':m' => $managerId, ':id' => $approval['id']]);
        $db->commit();
    } catch (\Throwable $e) {
        $db->rollBack();
        echo 'Failed approval ' . $approval['id'] . ': ' . $e->getMessage() . PHP_EOL;
        continue;
    }

    NotificationService::notify($managerId, 'approval_escalated', 'SLA escalation', "Request {$approval['reference']} was escalated to you.", 'index.php?route=request_view&id=' . $approval['request_id']);
    AuditService::log('sla_escalation', 'procurement_request', (int)$approval['request_id'], ['approval_id' => (int)$approval['id']]);
    $count++;
}

echo "Escalated {$count} overdue approval(s).\n";
