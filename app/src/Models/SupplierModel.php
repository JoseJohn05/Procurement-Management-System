<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class SupplierModel extends Model
{
    protected string $table = 'suppliers';

    public function documents(int $supplierId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM supplier_documents WHERE supplier_id = :id ORDER BY uploaded_at DESC');
        $stmt->execute([':id' => $supplierId]);
        return $stmt->fetchAll();
    }

    public function pending(): array
    {
        return $this->db->query("SELECT * FROM suppliers WHERE status = 'pending' ORDER BY created_at DESC")->fetchAll();
    }

    public function insertDoc(int $supplierId, string $docType, string $path, string $original): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO supplier_documents (supplier_id, doc_type, file_path, original_name) VALUES (:s, :t, :p, :o)'
        );
        $stmt->execute([':s' => $supplierId, ':t' => $docType, ':p' => $path, ':o' => $original]);
        return (int)$this->db->lastInsertId();
    }
}
