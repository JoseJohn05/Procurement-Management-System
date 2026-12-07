<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class TenderModel extends Model
{
    protected string $table = 'tenders';

    public function detailed(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT t.*, d.name AS department_name, b.financial_year, u.name AS created_by_name
             FROM tenders t JOIN departments d ON d.id = t.department_id
             LEFT JOIN budgets b ON b.id = t.budget_id
             JOIN users u ON u.id = t.created_by WHERE t.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function documents(int $tenderId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM tender_documents WHERE tender_id = :t');
        $stmt->execute([':t' => $tenderId]);
        return $stmt->fetchAll();
    }

    public function bids(int $tenderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT b.*, s.company_name FROM bids b JOIN suppliers s ON s.id = b.supplier_id WHERE b.tender_id = :t ORDER BY b.total_price ASC'
        );
        $stmt->execute([':t' => $tenderId]);
        return $stmt->fetchAll();
    }

    public function invitations(int $tenderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT ti.*, s.company_name, s.email FROM tender_invitations ti JOIN suppliers s ON s.id = ti.supplier_id WHERE ti.tender_id = :t'
        );
        $stmt->execute([':t' => $tenderId]);
        return $stmt->fetchAll();
    }

    public function isInvited(int $tenderId, int $supplierId): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM tender_invitations WHERE tender_id = :t AND supplier_id = :s LIMIT 1');
        $stmt->execute([':t' => $tenderId, ':s' => $supplierId]);
        return (bool)$stmt->fetchColumn();
    }

    public function addDocument(int $tenderId, string $path, string $original): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO tender_documents (tender_id, file_path, original_name) VALUES (:t, :p, :o)'
        );
        $stmt->execute([':t' => $tenderId, ':p' => $path, ':o' => $original]);
    }

    public function nextReference(): string
    {
        $year = date('Y');
        $count = $this->db->query("SELECT COUNT(*) FROM tenders WHERE reference LIKE 'TN-{$year}-%'")->fetchColumn();
        return sprintf('TN-%s-%04d', $year, (int)$count + 1);
    }
}
