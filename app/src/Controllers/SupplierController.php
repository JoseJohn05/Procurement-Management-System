<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;
use App\Models\SupplierModel;
use App\Services\AuditService;
use App\Services\AiAssistantService;
use App\Services\NotificationService;

final class SupplierController extends Controller
{
    private SupplierModel $suppliers;

    public function __construct()
    {
        $this->suppliers = new SupplierModel();
    }

    public function register(): void
    {
        $this->view('supplier/register', [
            'csrf'       => $this->csrfToken(),
            'error'      => '',
            'old'        => [],
            'categories' => App::db()->query('SELECT * FROM product_categories WHERE active = 1 ORDER BY name')->fetchAll(),
        ], 'auth');
    }

    public function registerPost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }

        $name       = trim((string)$this->input('company_name', ''));
        $regNo      = trim((string)$this->input('registration_no', ''));
        $taxId      = trim((string)$this->input('tax_id', ''));
        $email      = mb_strtolower(trim((string)$this->input('email', '')));
        $phone      = trim((string)$this->input('phone', ''));
        $address    = trim((string)$this->input('address', ''));
        $password   = (string)$this->input('password', '');
        $categories = $this->input('categories', []);
        $old        = compact('name', 'regNo', 'taxId', 'email', 'phone', 'address', 'categories');

        $passwordError = \App\Core\Security::passwordError($password);
        if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $passwordError !== null) {
            $this->registrationError('Complete all required fields. ' . ($passwordError ?? ''), $old);
            return;
        }

        $db = App::db();
        $check = $db->prepare('SELECT id FROM suppliers WHERE email = :e');
        $check->execute([':e' => $email]);
        if ($check->fetch()) {
            $this->registrationError('That email is already registered.', $old);
            return;
        }

        $db->beginTransaction();
        try {
            $supplierId = $this->suppliers->insert([
                'company_name'    => $name,
                'registration_no' => $regNo,
                'tax_id'          => $taxId,
                'product_categories' => json_encode(array_values(array_map('intval', is_array($categories) ? $categories : []))),
                'email'           => $email,
                'phone'           => $phone,
                'address'         => $address,
                'status'          => 'pending',
            ]);
            $userStmt = $db->prepare(
                'INSERT INTO users (name, email, password_hash, role_id, supplier_id, phone) VALUES (:n, :e, :p, 6, :s, :ph)'
            );
            $userStmt->execute([
                ':n'  => $name,
                ':e'  => $email,
                ':p'  => password_hash($password, PASSWORD_DEFAULT),
                ':s'  => $supplierId,
                ':ph' => $phone,
            ]);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->registrationError('Registration failed. Please try again.', $old);
            return;
        }

        $this->storeDocuments($supplierId, 'registration');
        $this->storeDocuments($supplierId, 'certificate');
        $this->storeDocuments($supplierId, 'tax');

        $staff = $db->query('SELECT id FROM users WHERE role_id IN (1,3)')->fetchAll();
        foreach ($staff as $person) {
            NotificationService::notify((int)$person['id'], 'supplier_registered', 'New supplier registration', "{$name} is awaiting verification.", 'index.php?route=suppliers');
        }
        AuditService::log('register', 'supplier', $supplierId, ['email' => $email]);

        $this->redirect('supplier_registered');
    }

    public function registered(): void
    {
        $this->view('supplier/registered', [], 'auth');
    }

    public function index(): void
    {
        $this->requirePermission('suppliers.manage');
        $this->view('supplier/index', [
            'suppliers'    => $this->suppliers->all('id DESC'),
            'user'         => App::auth()->user(),
            'supplier_csrf'=> $this->csrfToken(),
        ]);
    }

    public function show(): void
    {
        $this->requireAuth();
        $id = (int)$this->input('id', 0);
        $supplier = $this->suppliers->find($id);

        if (!$supplier) {
            $this->notFound('Supplier not found.');
        }

        $isOwner = (int)(App::auth()->user()['supplier_id'] ?? 0) === $id;
        if (!App::auth()->hasPermission('suppliers.manage') && !$isOwner) {
            $this->deny('Not allowed to view this supplier.');
        }

        $categoryIds = json_decode((string)($supplier['product_categories'] ?? '[]'), true);
        $categoryNames = [];
        if (is_array($categoryIds) && $categoryIds !== []) {
            $placeholders = implode(',', array_fill(0, count($categoryIds), '?'));
            $catStmt = App::db()->prepare("SELECT name FROM product_categories WHERE id IN ({$placeholders})");
            $catStmt->execute(array_map('intval', $categoryIds));
            $categoryNames = $catStmt->fetchAll(\PDO::FETCH_COLUMN);
        }

        $this->view('supplier/view', [
            'supplier'      => $supplier,
            'documents'     => $this->suppliers->documents($id),
            'categoryNames' => $categoryNames,
            'user'          => App::auth()->user(),
            'supplier_csrf' => $this->csrfToken(),
            'aiOutput'      => AiAssistantService::storedOutput('supplier_summary', 'supplier', $id),
        ]);
    }

    public function aiSummaryPost(): void
    {
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }
        $id = (int)$this->input('id', 0);
        $supplier = $this->suppliers->find($id);
        if (!$supplier) {
            $this->notFound('Supplier not found.');
        }
        $isOwner = (int)(App::auth()->user()['supplier_id'] ?? 0) === $id;
        if (!App::auth()->hasPermission('suppliers.manage') && !$isOwner) {
            $this->deny('Not allowed to explain this supplier.');
        }
        $this->json(AiAssistantService::supplierSummary($id));
    }

    public function verifyPost(): void
    {
        $this->requirePermission('suppliers.verify');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }

        $id     = (int)$this->input('id', 0);
        $status = (string)$this->input('status', '');
        if (!in_array($status, ['verified', 'rejected'], true)) {
            http_response_code(400);
            echo 'Invalid status.';
            return;
        }

        $this->suppliers->update($id, [
            'status'      => $status,
            'verified_by' => App::auth()->id(),
            'verified_at' => date('Y-m-d H:i:s'),
        ]);

        $stmt = App::db()->prepare(
            'SELECT u.id, u.name, u.email FROM users u WHERE u.supplier_id = :s LIMIT 1'
        );
        $stmt->execute([':s' => $id]);
        $account = $stmt->fetch();
        if ($account) {
            NotificationService::notify((int)$account['id'], 'supplier_status', 'Supplier ' . $status, "Your supplier account was {$status}.", 'index.php?route=supplier_view&id=' . $id);
            \App\Services\MailService::sendToAddress(
                (string)$account['email'],
                'Supplier registration ' . $status,
                "Your supplier registration has been {$status}. You can now sign in and view your procurement dashboard:\n\n" . App::url('login'),
                (string)$account['name']
            );
        }
        AuditService::log('verify_supplier', 'supplier', $id, ['status' => $status]);

        $this->redirect('suppliers');
    }

    private function registrationError(string $message, array $old): void
    {
        $this->view('supplier/register', [
            'error'      => $message,
            'csrf'       => $this->csrfToken(),
            'old'        => $old,
            'categories' => App::db()->query('SELECT * FROM product_categories WHERE active = 1 ORDER BY name')->fetchAll(),
        ], 'auth');
    }

    private function storeDocuments(int $supplierId, string $docType): void
    {
        $field = $docType === 'certificate' ? 'certificates' : ($docType === 'tax' ? 'tax_documents' : 'documents');
        if (empty($_FILES[$field])) {
            return;
        }

        $file = $_FILES[$field];
        $tmpNames = is_array($file['tmp_name']) ? $file['tmp_name'] : [$file['tmp_name']];
        $cfg = App::config()['upload'];
        $dir = dirname(__DIR__, 2) . '/storage/uploads/suppliers/' . $supplierId;
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        foreach ($tmpNames as $i => $tmp) {
            if ($tmp === '' || !is_uploaded_file($tmp)) {
                continue;
            }
            $size = is_array($file['size']) ? $file['size'][$i] : $file['size'];
            $name = is_array($file['name']) ? $file['name'][$i] : $file['name'];
            if ($size > $cfg['max_bytes']) {
                continue;
            }
            $original = basename($name);
            $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
            if (!in_array($ext, $cfg['allowed'], true)) {
                continue;
            }
            $stored = bin2hex(random_bytes(12)) . '.' . $ext;
            if (!move_uploaded_file($tmp, $dir . '/' . $stored)) {
                continue;
            }
            $this->suppliers->insertDoc($supplierId, $docType, $dir . '/' . $stored, $original);
        }
    }
}
