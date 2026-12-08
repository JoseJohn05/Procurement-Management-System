<?php
declare(strict_types=1);

use App\Core\App;
use App\Services\BudgetService;
use PHPUnit\Framework\TestCase;

final class BudgetServiceTest extends TestCase
{
    private int $budgetId;

    protected function setUp(): void
    {
        $db = App::db();
        $db->beginTransaction();
        $stmt = $db->prepare(
            'INSERT INTO budgets (department_id, financial_year, total_amount, committed_amount) VALUES (1, ?, 1000000, 0)'
        );
        $stmt->execute(['2098']);
        $this->budgetId = (int)$db->lastInsertId();
    }

    protected function tearDown(): void
    {
        App::db()->rollBack();
    }

    public function testCanAffordUsesAvailableAmount(): void
    {
        self::assertTrue(BudgetService::canAfford($this->budgetId, 400000.0));
        self::assertFalse(BudgetService::canAfford($this->budgetId, 1200000.0));
        self::assertSame(1000000.0, BudgetService::available($this->budgetId));
    }

    public function testCommitAndReleaseRestoreTheBudget(): void
    {
        BudgetService::commit($this->budgetId, 999999, 250000.0);
        self::assertSame(750000.0, BudgetService::available($this->budgetId));

        $stmt = App::db()->prepare('SELECT COUNT(*) FROM budget_commitments WHERE budget_id = ? AND amount = 250000');
        $stmt->execute([$this->budgetId]);
        self::assertSame(1, (int)$stmt->fetchColumn());

        BudgetService::release(999999);
        self::assertSame(1000000.0, BudgetService::available($this->budgetId));
    }
}
