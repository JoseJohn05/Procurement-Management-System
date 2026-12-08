<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class BudgetModel extends Model
{
    protected string $table = 'budgets';

    public function allWithDepartment(): array
    {
        return $this->db->query(
            'SELECT b.*, d.name AS department_name,
                    ROUND(b.committed_amount / NULLIF(b.total_amount, 0) * 100, 1) AS utilisation
             FROM budgets b JOIN departments d ON d.id = b.department_id
             ORDER BY b.financial_year DESC, d.name'
        )->fetchAll();
    }

    public function detailed(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT b.*, d.name AS department_name FROM budgets b
             JOIN departments d ON d.id = b.department_id WHERE b.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function commitmentCount(int $id): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM budget_commitments WHERE budget_id = :id');
        $stmt->execute([':id' => $id]);
        return (int)$stmt->fetchColumn();
    }
}
