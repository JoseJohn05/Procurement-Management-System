<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Auth;
use App\Core\Controller;
use App\Services\NotificationService;
use PDO;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();
        $db = App::db();
        $auth = App::auth();
        $user = $auth->user();
        $uid = $auth->id();
        $isSupplier = $auth->hasRole('supplier');
        $viewAll = $auth->hasPermission('requests.view_all');
        $viewOwn = $auth->hasPermission('requests.view_own');
        $supplierId = (int)($user['supplier_id'] ?? 0);

        $pipeline = [];
        if ($viewAll || $viewOwn) {
            $sql = 'SELECT status, COUNT(*) AS total, COALESCE(SUM(total_amount), 0) AS amount
                    FROM procurement_requests';
            $params = [];
            if (!$viewAll) {
                $sql .= ' WHERE requester_id = :id';
                $params[':id'] = $uid;
            }
            $sql .= ' GROUP BY status';
            $pipeline = $this->rows($db, $sql, $params);
        }

        $recentRequests = [];
        if ($viewAll || $viewOwn) {
            $sql = 'SELECT r.id, r.reference, r.title, r.status, r.total_amount, r.created_at, d.name AS department_name
                    FROM procurement_requests r
                    JOIN departments d ON d.id = r.department_id';
            $params = [];
            if (!$viewAll) {
                $sql .= ' WHERE r.requester_id = :id';
                $params[':id'] = $uid;
            }
            $sql .= ' ORDER BY r.id DESC LIMIT 6';
            $recentRequests = $this->rows($db, $sql, $params);
        }

        $myApprovals = $this->rows(
            $db,
            'SELECT a.due_at, r.id AS request_id, r.reference, r.title, r.total_amount
             FROM approvals a
             JOIN procurement_requests r ON r.id = a.request_id
             WHERE a.approver_id = :id AND a.status = \'pending\'
             ORDER BY a.due_at IS NULL, a.due_at ASC, a.id ASC
             LIMIT 6',
            [':id' => $uid]
        );

        $pendingSuppliers = [];
        if ($auth->hasPermission('suppliers.verify') || $auth->hasPermission('suppliers.manage')) {
            $pendingSuppliers = $this->rows(
                $db,
                "SELECT id, company_name, created_at FROM suppliers WHERE status = 'pending' ORDER BY id DESC LIMIT 5"
            );
        }

        $closingTenders = [];
        if ($auth->hasPermission('tenders.manage')) {
            $closingTenders = $this->rows(
                $db,
                "SELECT id, reference, title, closing_at FROM tenders
                 WHERE status = 'published' AND closing_at <= DATE_ADD(NOW(), INTERVAL 7 DAY)
                 ORDER BY closing_at ASC LIMIT 4"
            );
        }

        $invitations = [];
        $bids = [];
        if ($isSupplier && $supplierId > 0) {
            $invitations = $this->rows(
                $db,
                "SELECT t.id, t.reference, t.title, t.closing_at, ti.status AS invite_status
                 FROM tender_invitations ti
                 JOIN tenders t ON t.id = ti.tender_id
                 WHERE ti.supplier_id = :s AND t.status = 'published'
                 ORDER BY t.closing_at ASC LIMIT 6",
                [':s' => $supplierId]
            );
            $bids = $this->rows(
                $db,
                'SELECT b.status, b.total_price, b.submitted_at, t.id AS tender_id, t.reference, t.title
                 FROM bids b
                 JOIN tenders t ON t.id = b.tender_id
                 WHERE b.supplier_id = :s
                 ORDER BY b.submitted_at DESC LIMIT 5',
                [':s' => $supplierId]
            );
        }

        $notifications = $this->rows(
            $db,
            'SELECT title, body, link, read_at, created_at
             FROM notifications WHERE user_id = :id
             ORDER BY id DESC LIMIT 4',
            [':id' => $uid]
        );

        $budgets = [];
        if ($auth->hasPermission('budgets.manage') || $auth->hasPermission('reports.view')) {
            $budgets = $this->rows(
                $db,
                "SELECT b.financial_year, b.total_amount, b.committed_amount, b.status, d.name AS department_name
                 FROM budgets b
                 JOIN departments d ON d.id = b.department_id
                 WHERE b.status = 'open'
                 ORDER BY d.name"
            );
        }

        $unread = NotificationService::unreadCount($uid);
        $counts = $this->counts($db, $auth, $uid, $supplierId, $isSupplier, $viewAll, $viewOwn);
        $queue = $this->queue($myApprovals, $pendingSuppliers, $closingTenders, $invitations, $isSupplier);
        $metrics = $this->metrics($auth, $counts, $isSupplier, $viewAll, $viewOwn, count($myApprovals), $unread);
        $actions = $this->actions($auth, $isSupplier);

        $this->view('dashboard/index', [
            'pageTitle'      => 'Dashboard',
            'user'           => $user,
            'isSupplier'     => $isSupplier,
            'viewAll'        => $viewAll,
            'pipeline'       => $pipeline,
            'recentRequests' => $recentRequests,
            'bids'           => $bids,
            'notifications'  => $notifications,
            'budgets'        => $budgets,
            'queue'          => $queue,
            'metrics'        => $metrics,
            'actions'        => $actions,
            'unread'         => $unread,
            'showDemo'       => $auth->hasRole('admin'),
            'csrf'           => $this->csrfToken(),
        ]);
    }

    /** @param array<string, mixed> $params */
    private function rows(PDO $db, string $sql, array $params = []): array
    {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return array<string, int> */
    private function counts(PDO $db, Auth $auth, int $uid, int $supplierId, bool $isSupplier, bool $viewAll, bool $viewOwn): array
    {
        $requestSql = 'SELECT COUNT(*) FROM procurement_requests';
        $requestParams = [];
        if (!$viewAll && $viewOwn) {
            $requestSql .= ' WHERE requester_id = :id';
            $requestParams[':id'] = $uid;
        }

        $orderSql = 'SELECT COUNT(*) FROM purchase_orders';
        $orderParams = [];
        if ($isSupplier) {
            $orderSql .= ' WHERE supplier_id = :s';
            $orderParams[':s'] = $supplierId;
        }

        $waitingSql = 'SELECT COUNT(*) FROM procurement_requests WHERE status IN (\'submitted\', \'pending_approval\')';
        $waitingParams = [];
        if (!$viewAll && $viewOwn) {
            $waitingSql .= ' AND requester_id = :id';
            $waitingParams[':id'] = $uid;
        }

        return [
            'requests'          => ($viewAll || $viewOwn) ? $this->scalar($db, $requestSql, $requestParams) : 0,
            'pending_approvals' => $viewAll ? $this->scalar($db, "SELECT COUNT(*) FROM approvals WHERE status = 'pending'") : 0,
            'mine_waiting'      => ($viewAll || $viewOwn) ? $this->scalar($db, $waitingSql, $waitingParams) : 0,
            'approved'          => ($viewOwn && !$viewAll) ? $this->scalar($db, "SELECT COUNT(*) FROM procurement_requests WHERE requester_id = :id AND status = 'approved'", [':id' => $uid]) : 0,
            'suppliers'         => $isSupplier ? 0 : $this->scalar($db, 'SELECT COUNT(*) FROM suppliers'),
            'pending_suppliers' => $isSupplier ? 0 : $this->scalar($db, "SELECT COUNT(*) FROM suppliers WHERE status = 'pending'"),
            'open_tenders'      => $isSupplier
                ? $this->scalar($db, "SELECT COUNT(*) FROM tender_invitations ti JOIN tenders t ON t.id = ti.tender_id WHERE ti.supplier_id = :s AND t.status = 'published'", [':s' => $supplierId])
                : $this->scalar($db, "SELECT COUNT(*) FROM tenders WHERE status = 'published'"),
            'bids'              => $isSupplier ? $this->scalar($db, 'SELECT COUNT(*) FROM bids WHERE supplier_id = :s', [':s' => $supplierId]) : 0,
            'purchase_orders'   => $this->scalar($db, $orderSql, $orderParams),
            'my_approvals'      => $this->scalar($db, "SELECT COUNT(*) FROM approvals WHERE approver_id = :id AND status = 'pending'", [':id' => $uid]),
        ];
    }

    /** @param array<string, mixed> $params */
    private function scalar(PDO $db, string $sql, array $params = []): int
    {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /**
     * @param array<int, array<string, mixed>> $approvals
     * @param array<int, array<string, mixed>> $suppliers
     * @param array<int, array<string, mixed>> $tenders
     * @param array<int, array<string, mixed>> $invitations
     * @return array<int, array<string, mixed>>
     */
    private function queue(array $approvals, array $suppliers, array $tenders, array $invitations, bool $isSupplier): array
    {
        $items = [];
        foreach ($approvals as $row) {
            $due = $this->dueLabel(isset($row['due_at']) ? (string)$row['due_at'] : null);
            $items[] = [
                'kicker' => 'Approval',
                'title'  => (string)$row['title'],
                'meta'   => (string)$row['reference'] . ' · ' . $due['label'],
                'urgent' => true,
                'href'   => 'index.php?route=request_view&id=' . (int)$row['request_id'],
            ];
        }
        if (!$isSupplier) {
            foreach ($suppliers as $row) {
                $items[] = [
                    'kicker' => 'Supplier',
                    'title'  => (string)$row['company_name'],
                    'meta'   => 'Waiting for verification',
                    'urgent' => true,
                    'href'   => 'index.php?route=supplier_view&id=' . (int)$row['id'],
                ];
            }
            foreach ($tenders as $row) {
                $due = $this->dueLabel(isset($row['closing_at']) ? (string)$row['closing_at'] : null);
                $items[] = [
                    'kicker' => 'Tender',
                    'title'  => (string)$row['title'],
                    'meta'   => (string)$row['reference'] . ' · closes ' . $due['label'],
                    'urgent' => true,
                    'href'   => 'index.php?route=tender_view&id=' . (int)$row['id'],
                ];
            }
        }
        foreach ($invitations as $row) {
            $due = $this->dueLabel(isset($row['closing_at']) ? (string)$row['closing_at'] : null);
            $items[] = [
                'kicker' => 'Invitation',
                'title'  => (string)$row['title'],
                'meta'   => (string)$row['reference'] . ' · ' . $due['label'],
                'urgent' => $due['urgent'] || (string)$row['invite_status'] !== 'bid_submitted',
                'href'   => 'index.php?route=tender_view&id=' . (int)$row['id'],
            ];
        }

        return array_slice($items, 0, 8);
    }

    /** @return array{label: string, urgent: bool} */
    private function dueLabel(?string $value): array
    {
        if ($value === null || $value === '') {
            return ['label' => 'No due date', 'urgent' => false];
        }
        $ts = strtotime($value);
        if ($ts === false) {
            return ['label' => $value, 'urgent' => false];
        }
        if ($ts < time()) {
            return ['label' => 'Overdue ' . date('j M Y', $ts), 'urgent' => true];
        }
        if (date('Y-m-d', $ts) === date('Y-m-d')) {
            return ['label' => 'Due today', 'urgent' => true];
        }
        return ['label' => 'Due ' . date('j M Y', $ts), 'urgent' => false];
    }

    /**
     * @param array<string, int> $counts
     * @return array<int, array<string, mixed>>
     */
    private function metrics(Auth $auth, array $counts, bool $isSupplier, bool $viewAll, bool $viewOwn, int $assigned, int $unread): array
    {
        if ($isSupplier) {
            return [
                ['label' => 'Open invitations', 'value' => $counts['open_tenders'], 'hint' => 'Tenders you can bid on', 'route' => 'tenders', 'urgent' => $counts['open_tenders'] > 0, 'action' => 'Open'],
                ['label' => 'Bids submitted', 'value' => $counts['bids'], 'hint' => 'Offers already sent', 'route' => 'tenders', 'urgent' => false, 'action' => 'Open'],
                ['label' => 'Purchase orders', 'value' => $counts['purchase_orders'], 'hint' => 'Orders issued to you', 'route' => 'orders', 'urgent' => false, 'action' => 'Open'],
                ['label' => 'Unread notices', 'value' => $unread, 'hint' => 'Messages since you last read them', 'route' => 'notifications', 'urgent' => $unread > 0, 'action' => 'Read'],
            ];
        }

        if ($viewOwn && !$viewAll) {
            return [
                ['label' => 'Your requests', 'value' => $counts['requests'], 'hint' => 'Everything you have raised', 'route' => 'requests', 'urgent' => false, 'action' => 'Open'],
                ['label' => 'Still in approval', 'value' => $counts['mine_waiting'], 'hint' => 'Submitted or waiting on a decision', 'route' => 'requests', 'urgent' => $counts['mine_waiting'] > 0, 'action' => 'Review'],
                ['label' => 'Approved', 'value' => $counts['approved'], 'hint' => 'Cleared to move forward', 'route' => 'requests', 'urgent' => false, 'action' => 'Open'],
                ['label' => 'Unread notices', 'value' => $unread, 'hint' => 'Updates on your requests', 'route' => 'notifications', 'urgent' => $unread > 0, 'action' => 'Read'],
            ];
        }

        $metrics = [
            ['label' => 'Procurement requests', 'value' => $counts['requests'], 'hint' => 'All requests on record', 'route' => 'requests', 'urgent' => false, 'action' => 'Open'],
            ['label' => 'Pending approvals', 'value' => $counts['pending_approvals'], 'hint' => $assigned > 0 ? $assigned . ' assigned to you' : 'None assigned to you', 'route' => 'requests', 'urgent' => $counts['pending_approvals'] > 0, 'action' => 'Review'],
            ['label' => 'Open tenders', 'value' => $counts['open_tenders'], 'hint' => 'Published and accepting bids', 'route' => 'tenders', 'urgent' => false, 'action' => 'Open'],
            ['label' => 'Purchase orders', 'value' => $counts['purchase_orders'], 'hint' => 'Issued to suppliers', 'route' => 'orders', 'urgent' => false, 'action' => 'Open'],
        ];

        if ($auth->hasPermission('suppliers.manage') || $auth->hasPermission('suppliers.verify') || $auth->hasPermission('reports.view')) {
            array_splice($metrics, 2, 0, [[
                'label' => 'Suppliers to check',
                'value' => $counts['pending_suppliers'],
                'hint' => $counts['suppliers'] . ' suppliers on the register',
                'route' => 'suppliers',
                'urgent' => $counts['pending_suppliers'] > 0,
                'action' => 'Review',
            ]]);
        }

        return $metrics;
    }

    /** @return array<int, array<string, string>> */
    private function actions(Auth $auth, bool $isSupplier): array
    {
        $actions = [];
        if ($auth->hasPermission('requests.create')) {
            $actions[] = ['label' => 'New request', 'detail' => 'Raise a procurement need', 'route' => 'request_create'];
        }
        if ($auth->hasPermission('requests.approve') || $auth->hasPermission('requests.view_all') || $auth->hasPermission('requests.view_own')) {
            $actions[] = ['label' => 'Requests', 'detail' => 'Follow a request through approval', 'route' => 'requests'];
        }
        if ($auth->hasPermission('suppliers.verify') || $auth->hasPermission('suppliers.manage')) {
            $actions[] = ['label' => 'Suppliers', 'detail' => 'Verify a new registration', 'route' => 'suppliers'];
        }
        if ($auth->hasPermission('tenders.manage') || $isSupplier) {
            $actions[] = ['label' => $isSupplier ? 'Your tenders' : 'Tenders', 'detail' => $isSupplier ? 'Read an invitation and bid' : 'Publish or close a tender', 'route' => 'tenders'];
        }
        if ($auth->hasPermission('bids.evaluate')) {
            $actions[] = ['label' => 'Evaluation', 'detail' => 'Score bids before award', 'route' => 'evaluations'];
        }
        if ($auth->hasPermission('po.manage') || $isSupplier) {
            $actions[] = ['label' => 'Orders', 'detail' => $isSupplier ? 'Confirm delivery progress' : 'Track issued orders', 'route' => 'orders'];
        }
        if ($auth->hasPermission('reports.view')) {
            $actions[] = ['label' => 'Reports', 'detail' => 'Export a snapshot', 'route' => 'reports'];
        }
        $actions[] = ['label' => 'Notices', 'detail' => 'Read what changed', 'route' => 'notifications'];

        return $actions;
    }
}
