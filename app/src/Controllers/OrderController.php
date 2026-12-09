<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;
use App\Services\AuditService;
use App\Services\NotificationService;

final class OrderController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();
        $db = App::db();
        $supplierId = (int)(App::auth()->user()['supplier_id'] ?? 0);
        $isSupplier = App::auth()->hasRole('supplier');
        if ($isSupplier) {
            $stmt = $db->prepare(
                'SELECT po.*, s.company_name FROM purchase_orders po JOIN suppliers s ON s.id = po.supplier_id WHERE po.supplier_id = :s ORDER BY po.id DESC'
            );
            $stmt->execute([':s' => $supplierId]);
            $orders = $stmt->fetchAll();
        } else {
            $orders = $db->query('SELECT po.*, s.company_name FROM purchase_orders po JOIN suppliers s ON s.id = po.supplier_id ORDER BY po.id DESC')->fetchAll();
        }
        $this->view('order/index', ['orders' => $orders, 'isSupplier' => $isSupplier]);
    }

    public function show(): void
    {
        $this->requireAuth();
        $id = (int)$this->input('id', 0);
        $db = App::db();
        $stmt = $db->prepare(
            'SELECT po.*, s.company_name, u.name AS created_by_name FROM purchase_orders po
             JOIN suppliers s ON s.id = po.supplier_id JOIN users u ON u.id = po.created_by WHERE po.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $order = $stmt->fetch();
        if (!$order) {
            $this->notFound('Purchase order not found.');
        }
        $supplierId = (int)(App::auth()->user()['supplier_id'] ?? 0);
        if (App::auth()->hasRole('supplier') && $supplierId !== (int)$order['supplier_id']) {
            $this->deny('Not allowed to view this order.');
        }

        $itemStmt = $db->prepare('SELECT * FROM po_items WHERE po_id = :p');
        $itemStmt->execute([':p' => $id]);
        $delStmt = $db->prepare('SELECT d.*, u.name AS received_by_name FROM deliveries d LEFT JOIN users u ON u.id = d.received_by WHERE d.po_id = :p ORDER BY d.id DESC');
        $delStmt->execute([':p' => $id]);
        $invStmt = $db->prepare('SELECT * FROM invoices WHERE po_id = :p ORDER BY id DESC');
        $invStmt->execute([':p' => $id]);

        $this->view('order/show', [
            'order'         => $order,
            'items'         => $itemStmt->fetchAll(),
            'deliveries'    => $delStmt->fetchAll(),
            'invoices'      => $invStmt->fetchAll(),
            'canDeliver'    => App::auth()->hasPermission('po.manage') || App::auth()->hasRole('supplier'),
            'canSubmitInvoice' => App::auth()->hasRole('supplier'),
            'csrf'          => $this->csrfToken(),
        ]);
    }

    public function deliverPost(): void
    {
        $this->requirePermission('po.manage');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }

        $id = (int)$this->input('id', 0);
        $status = (string)$this->input('status', '');
        if (!in_array($status, ['partial', 'complete'], true)) {
            http_response_code(400);
            echo 'Invalid delivery status.';
            return;
        }

        App::db()->prepare(
            "UPDATE deliveries SET status = :s, received_at = NOW(), received_by = :u, note = :n WHERE po_id = :p ORDER BY id DESC LIMIT 1"
        )->execute([':s' => $status, ':u' => App::auth()->id(), ':n' => (string)$this->input('note', ''), ':p' => $id]);

        if ($status === 'complete') {
            App::db()->prepare("UPDATE purchase_orders SET status = 'completed' WHERE id = :id")->execute([':id' => $id]);
        }

        $stmt = App::db()->prepare('SELECT supplier_id FROM purchase_orders WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $uid = (int)$stmt->fetchColumn();
        $userStmt = App::db()->prepare('SELECT id FROM users WHERE supplier_id = :s LIMIT 1');
        $userStmt->execute([':s' => $uid]);
        $supplierUserId = (int)$userStmt->fetchColumn();
        if ($supplierUserId > 0) {
            NotificationService::notify($supplierUserId, 'delivery', 'Delivery updated', 'Delivery status for your purchase order was updated.', 'index.php?route=order_view&id=' . $id);
        }
        AuditService::log('delivery_update', 'purchase_order', $id, ['status' => $status]);
        $this->redirect('order_view&id=' . $id);
    }
}
