<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;
use App\Services\AuditService;
use App\Services\NotificationService;

final class InvoiceController extends Controller
{
    public function index(): void
    {
        $this->requirePermission('invoices.verify');
        $status = trim((string)$this->input('status', ''));
        $sql = "SELECT i.*, po.reference AS po_reference, s.company_name
                FROM invoices i JOIN purchase_orders po ON po.id = i.po_id
                JOIN suppliers s ON s.id = i.supplier_id";
        $params = [];
        if (in_array($status, ['pending', 'verified', 'rejected'], true)) {
            $sql .= ' WHERE i.status = :status';
            $params[':status'] = $status;
        }
        $sql .= ' ORDER BY i.id DESC';
        $stmt = App::db()->prepare($sql);
        $stmt->execute($params);

        $this->view('invoice/index', [
            'invoices' => $stmt->fetchAll(),
            'status'   => $status,
            'csrf'     => $this->csrfToken(),
        ]);
    }

    public function submitPost(): void
    {
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }
        if (!App::auth()->hasRole('supplier')) {
            $this->deny('Only a supplier can submit an invoice.');
        }

        $poId = (int)$this->input('po_id', 0);
        $invoiceNo = trim((string)$this->input('invoice_no', ''));
        $amount = (float)$this->input('amount', 0);
        $supplierId = (int)(App::auth()->user()['supplier_id'] ?? 0);

        $stmt = App::db()->prepare('SELECT * FROM purchase_orders WHERE id = :id AND supplier_id = :s LIMIT 1');
        $stmt->execute([':id' => $poId, ':s' => $supplierId]);
        $po = $stmt->fetch();
        if (!$po) {
            $this->deny('This purchase order does not belong to your supplier account.');
        }
        if ($invoiceNo === '' || $amount <= 0) {
            $this->redirect('order_view&id=' . $poId . '&invoice_error=1');
        }

        $filePath = null;
        $original = null;
        if (!empty($_FILES['invoice_file']) && $_FILES['invoice_file']['error'] === UPLOAD_ERR_OK) {
            $config = App::config()['upload'];
            $ext = strtolower(pathinfo((string)$_FILES['invoice_file']['name'], PATHINFO_EXTENSION));
            if ($_FILES['invoice_file']['size'] <= $config['max_bytes'] && in_array($ext, $config['allowed'], true)) {
                $dir = dirname(__DIR__, 2) . '/storage/uploads/invoices/' . $poId;
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                $stored = bin2hex(random_bytes(12)) . '.' . $ext;
                if (move_uploaded_file($_FILES['invoice_file']['tmp_name'], $dir . '/' . $stored)) {
                    $filePath = $dir . '/' . $stored;
                    $original = basename((string)$_FILES['invoice_file']['name']);
                }
            }
        }

        $year = date('Y');
        $count = App::db()->query("SELECT COUNT(*) FROM invoices WHERE reference LIKE 'INV-{$year}-%'")->fetchColumn();
        $reference = sprintf('INV-%s-%04d', $year, (int)$count + 1);

        App::db()->prepare(
            'INSERT INTO invoices (reference, po_id, supplier_id, invoice_no, amount, file_path, original_name) VALUES (:r, :p, :s, :n, :a, :f, :o)'
        )->execute([
            ':r' => $reference, ':p' => $poId, ':s' => $supplierId,
            ':n' => $invoiceNo, ':a' => $amount, ':f' => $filePath, ':o' => $original,
        ]);
        $invoiceId = (int)App::db()->lastInsertId();

        $finance = App::db()->query('SELECT id FROM users WHERE role_id = 5 AND active = 1')->fetchAll();
        foreach ($finance as $person) {
            NotificationService::notify((int)$person['id'], 'invoice_submitted', 'Invoice submitted', "Invoice {$reference} is awaiting verification.", 'index.php?route=invoices');
        }
        AuditService::log('submit_invoice', 'invoice', $invoiceId, ['reference' => $reference]);
        $this->redirect('order_view&id=' . $poId . '&invoice_sent=1');
    }

    public function verifyPost(): void
    {
        $this->requirePermission('invoices.verify');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }

        $id = (int)$this->input('id', 0);
        $status = (string)$this->input('status', '');
        if (!in_array($status, ['verified', 'rejected'], true)) {
            http_response_code(400);
            echo 'Invalid invoice status.';
            return;
        }

        App::db()->prepare('UPDATE invoices SET status = :s, verified_by = :u, verified_at = NOW(), note = :n WHERE id = :id')
            ->execute([':s' => $status, ':u' => App::auth()->id(), ':n' => (string)$this->input('note', ''), ':id' => $id]);

        $stmt = App::db()->prepare('SELECT i.reference, i.supplier_id, u.id AS user_id FROM invoices i LEFT JOIN users u ON u.supplier_id = i.supplier_id WHERE i.id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $invoice = $stmt->fetch();
        if ($invoice && $invoice['user_id']) {
            NotificationService::notify((int)$invoice['user_id'], 'invoice_status', 'Invoice ' . $status, "Invoice {$invoice['reference']} was {$status}.", 'index.php?route=orders');
        }
        AuditService::log('verify_invoice', 'invoice', $id, ['status' => $status]);
        $this->redirect('invoices');
    }

    public function file(): void
    {
        $this->requireAuth();
        $id = (int)$this->input('id', 0);
        $stmt = App::db()->prepare('SELECT * FROM invoices WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $invoice = $stmt->fetch();
        if (!$invoice) {
            $this->notFound('Invoice not found.');
        }
        $supplierId = (int)(App::auth()->user()['supplier_id'] ?? 0);
        if (!App::auth()->hasPermission('invoices.verify') && $supplierId !== (int)$invoice['supplier_id']) {
            $this->deny('Not allowed to view this invoice.');
        }
        if (!$invoice['file_path'] || !is_file($invoice['file_path'])) {
            $this->notFound('This invoice has no attached file.');
        }
        $mime = function_exists('mime_content_type') ? mime_content_type($invoice['file_path']) : 'application/pdf';
        header('Content-Type: ' . ($mime ?: 'application/pdf'));
        header('Cache-Control: private');
        readfile($invoice['file_path']);
        exit;
    }
}
