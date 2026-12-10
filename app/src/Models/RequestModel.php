<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class RequestModel extends Model
{
    protected string $table = 'procurement_requests';

    public function createWithItems(array $data, array $items): int
    {
        $db = $this->db;
        $db->beginTransaction();
        try {
            $id = $this->insert($data);
            $stmt = $db->prepare(
                'INSERT INTO request_items (request_id, description, quantity, uom, unit_price) VALUES (:r, :d, :q, :u, :p)'
            );
            foreach ($items as $item) {
                $stmt->execute([
                    ':r' => $id,
                    ':d' => $item['description'],
                    ':q' => $item['quantity'],
                    ':u' => $item['uom'],
                    ':p' => $item['unit_price'],
                ]);
            }
            $db->commit();
            return $id;
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public function items(int $requestId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM request_items WHERE request_id = :r');
        $stmt->execute([':r' => $requestId]);
        return $stmt->fetchAll();
    }

    public function approvals(int $requestId): array
    {
        $stmt = $this->db->prepare(
            'SELECT a.*, u.name AS approver_name, r.name AS role_name, ar.slug AS rule_slug
             FROM approvals a JOIN users u ON u.id = a.approver_id JOIN roles r ON r.id = u.role_id
             LEFT JOIN approval_rules ar ON ar.id = a.rule_id
             WHERE a.request_id = :r ORDER BY a.step, a.id'
        );
        $stmt->execute([':r' => $requestId]);
        return $stmt->fetchAll();
    }

    public function detailed(int $requestId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT pr.*, d.name AS department_name, u.name AS requester_name, b.financial_year,
                    p.code AS project_code, p.name AS project_name, pc.name AS category_name
             FROM procurement_requests pr
             JOIN departments d ON d.id = pr.department_id
             JOIN users u ON u.id = pr.requester_id
             LEFT JOIN budgets b ON b.id = pr.budget_id
             LEFT JOIN projects p ON p.id = pr.project_id
             LEFT JOIN product_categories pc ON pc.id = pr.category_id
             WHERE pr.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $requestId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function forUser(int $userId, bool $viewAll): array
    {
        if ($viewAll) {
            return $this->db->query(
                'SELECT pr.*, d.name AS department_name, u.name AS requester_name
                 FROM procurement_requests pr JOIN departments d ON d.id = pr.department_id
                 JOIN users u ON u.id = pr.requester_id ORDER BY pr.id DESC'
            )->fetchAll();
        }
        $stmt = $this->db->prepare(
            'SELECT pr.*, d.name AS department_name, u.name AS requester_name
             FROM procurement_requests pr JOIN departments d ON d.id = pr.department_id
             JOIN users u ON u.id = pr.requester_id WHERE pr.requester_id = :u ORDER BY pr.id DESC'
        );
        $stmt->execute([':u' => $userId]);
        return $stmt->fetchAll();
    }

    public function nextReference(): string
    {
        $year = date('Y');
        $row = $this->db->query("SELECT COUNT(*) FROM procurement_requests WHERE reference LIKE 'PR-{$year}-%'")->fetchColumn();
        return sprintf('PR-%s-%04d', $year, (int)$row + 1);
    }
}
