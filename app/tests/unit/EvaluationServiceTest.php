<?php
declare(strict_types=1);

use App\Core\App;
use App\Services\EvaluationService;
use PHPUnit\Framework\TestCase;

final class EvaluationServiceTest extends TestCase
{
    private int $userId;

    protected function setUp(): void
    {
        App::db()->beginTransaction();
        $stmt = App::db()->prepare(
            "INSERT INTO users (name, email, password_hash, role_id, active, activated_at) VALUES (?, ?, ?, 2, 1, NOW())"
        );
        $stmt->execute(['Unit Test User', 'unit-eval-' . random_int(1000, 9999) . '@example.mw', password_hash('BuiltPass@2026xy', PASSWORD_DEFAULT)]);
        $this->userId = (int)App::db()->lastInsertId();
    }

    protected function tearDown(): void
    {
        App::db()->rollBack();
    }

    public function testTemplateRationaleNamesStrongestAndWeakestCriteria(): void
    {
        $result = [
            'total' => 72.5,
            'scores' => [
                ['criterion' => 'right_price', 'name' => 'Right Price', 'raw' => 90, 'normalised' => 90, 'weight' => 25, 'weighted' => 22.5],
                ['criterion' => 'right_time', 'name' => 'Right Time', 'raw' => 40, 'normalised' => 40, 'weight' => 20, 'weighted' => 8],
            ],
        ];
        $text = EvaluationService::templateRationale($result);
        self::assertStringContainsString('72.50/100', $text);
        self::assertStringContainsString('Right Price', $text);
        self::assertStringContainsString('Right Time', $text);
        self::assertStringContainsString('human approval', $text);
    }

    public function testScoreIsBoundedAndPrefersTheCheaperFasterBid(): void
    {
        $db = App::db();
        $supplierStmt = $db->prepare(
            'INSERT INTO suppliers (company_name, email, status, address) VALUES (?, ?, ?, ?)'
        );
        $supplierStmt->execute(['Unit Test Supplier', 'unit-supplier@example.mw', 'verified', 'Blantyre']);
        $supplierId = (int)$db->lastInsertId();
        $supplierStmt->execute(['Unit Test Supplier 2', 'unit-supplier2@example.mw', 'verified', 'Blantyre']);
        $supplierId2 = (int)$db->lastInsertId();

        $tenderStmt = $db->prepare(
            'INSERT INTO tenders (reference, title, department_id, opening_at, closing_at, status, created_by)
             VALUES (?, ?, 1, NOW(), DATE_ADD(NOW(), INTERVAL 1 DAY), ?, ?)'
        );
        $tenderStmt->execute(['TN-UNIT-1', 'Unit test tender', 'closed', $this->userId]);
        $tenderId = (int)$db->lastInsertId();

        $bidStmt = $db->prepare(
            'INSERT INTO bids (tender_id, supplier_id, total_price, lead_time_days) VALUES (?, ?, ?, ?)'
        );
        $bidStmt->execute([$tenderId, $supplierId, 100000, 5]);
        $cheapBid = (int)$db->lastInsertId();
        $bidStmt->execute([$tenderId, $supplierId2, 200000, 20]);
        $expensiveBid = (int)$db->lastInsertId();

        $cheap = EvaluationService::score($tenderId, $cheapBid);
        $expensive = EvaluationService::score($tenderId, $expensiveBid);

        self::assertGreaterThanOrEqual(0, $cheap['total']);
        self::assertLessThanOrEqual(100, $cheap['total']);
        self::assertCount(6, $cheap['scores']);
        self::assertGreaterThan($expensive['total'], $cheap['total']);
    }
}
