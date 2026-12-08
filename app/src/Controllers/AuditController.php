<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;

final class AuditController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();
        if (!App::auth()->hasPermission('users.manage') && !App::auth()->hasPermission('reports.view')) {
            http_response_code(403);
            echo '403 - You do not have permission to view the audit log.';
            return;
        }

        $db = App::db();
        $action = trim((string)$this->input('action', ''));
        $entity = trim((string)$this->input('entity', ''));

        $sql = 'SELECT a.*, u.name AS user_name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id WHERE 1=1';
        $params = [];
        if ($action !== '') {
            $sql .= ' AND a.action LIKE :action';
            $params[':action'] = '%' . $action . '%';
        }
        if ($entity !== '') {
            $sql .= ' AND a.entity = :entity';
            $params[':entity'] = $entity;
        }
        $sql .= ' ORDER BY a.id DESC LIMIT 200';
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        $this->view('audit/index', [
            'logs' => $stmt->fetchAll(),
            'action' => $action,
            'entity' => $entity,
        ]);
    }
}
