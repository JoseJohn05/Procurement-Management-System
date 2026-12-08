<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use PDO;

final class BudgetService
{
    public static function available(int $budgetId): float
    {
        $stmt = App::db()->prepare('SELECT total_amount, committed_amount FROM budgets WHERE id = :id');
        $stmt->execute([':id' => $budgetId]);
        $row = $stmt->fetch();
        if (!$row) {
            return 0.0;
        }
        return (float)$row['total_amount'] - (float)$row['committed_amount'];
    }

    public static function canAfford(int $budgetId, float $amount): bool
    {
        return $budgetId > 0 && $amount > 0 && self::available($budgetId) >= $amount;
    }

    public static function commit(int $budgetId, int $requestId, float $amount): void
    {
        $db = App::db();
        $outerTransaction = $db->inTransaction();
        if (!$outerTransaction) {
            $db->beginTransaction();
        }
        try {
            $stmt = $db->prepare(
                'UPDATE budgets SET committed_amount = committed_amount + :a WHERE id = :id'
            );
            $stmt->execute([':a' => $amount, ':id' => $budgetId]);
            $ins = $db->prepare(
                'INSERT INTO budget_commitments (budget_id, request_id, amount) VALUES (:b, :r, :a)'
            );
            $ins->execute([':b' => $budgetId, ':r' => $requestId, ':a' => $amount]);
            if (!$outerTransaction) {
                $db->commit();
            }
        } catch (\Throwable $e) {
            if (!$outerTransaction && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public static function release(int $requestId): void
    {
        $db = App::db();
        $stmt = $db->prepare('SELECT budget_id, amount FROM budget_commitments WHERE request_id = :r');
        $stmt->execute([':r' => $requestId]);
        foreach ($stmt->fetchAll() as $row) {
            $upd = $db->prepare(
                'UPDATE budgets SET committed_amount = GREATEST(0, committed_amount - :a) WHERE id = :id'
            );
            $upd->execute([':a' => $row['amount'], ':id' => $row['budget_id']]);
        }
        $db->prepare('DELETE FROM budget_commitments WHERE request_id = :r')->execute([':r' => $requestId]);
    }
}
