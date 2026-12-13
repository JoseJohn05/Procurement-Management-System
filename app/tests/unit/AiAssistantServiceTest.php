<?php
declare(strict_types=1);

use App\Core\App;
use App\Services\AiAssistantService;
use PHPUnit\Framework\TestCase;

final class AiAssistantServiceTest extends TestCase
{
    protected function setUp(): void
    {
        App::db()->beginTransaction();
    }

    protected function tearDown(): void
    {
        App::db()->rollBack();
    }

    public function testBidPayloadContainsNoSupplierIdentityOrRawPrice(): void
    {
        $db = App::db();
        $user = $db->prepare(
            "INSERT INTO users (name, email, password_hash, role_id, active, activated_at) VALUES (?, ?, ?, 2, 1, NOW())"
        );
        $user->execute(['AI Unit User', 'ai-unit-' . random_int(1000, 9999) . '@example.mw', password_hash('BuiltPass@2026xy', PASSWORD_DEFAULT)]);
        $userId = (int)$db->lastInsertId();

        $supplier = $db->prepare(
            'INSERT INTO suppliers (company_name, email, tax_id, status) VALUES (?, ?, ?, ?)'
        );
        $supplier->execute(['Secret Supplier Name', 'secret-' . random_int(1000, 9999) . '@example.mw', 'SECRET-TAX-123', 'verified']);
        $supplierId = (int)$db->lastInsertId();
        $tender = $db->prepare(
            'INSERT INTO tenders (reference, title, department_id, opening_at, closing_at, status, created_by)
             VALUES (?, ?, 1, NOW(), DATE_ADD(NOW(), INTERVAL 1 DAY), ?, ?)'
        );
        $tender->execute(['TN-AI-UNIT', 'AI unit tender', 'closed', $userId]);
        $tenderId = (int)$db->lastInsertId();
        $bid = $db->prepare('INSERT INTO bids (tender_id, supplier_id, total_price, status) VALUES (?, ?, ?, ?)');
        $bid->execute([$tenderId, $supplierId, 123456.78, 'evaluated']);
        $bidId = (int)$db->lastInsertId();
        $evaluation = $db->prepare(
            'INSERT INTO evaluations (tender_id, supplier_id, bid_id, total_score, created_by)
             VALUES (?, ?, ?, ?, ?)'
        );
        $evaluation->execute([$tenderId, $supplierId, $bidId, 81.25, $userId]);
        $evaluationId = (int)$db->lastInsertId();
        $criterion = $db->query("SELECT id FROM evaluation_criteria WHERE slug = 'right_price' LIMIT 1")->fetchColumn();
        $db->prepare(
            'INSERT INTO evaluation_scores (evaluation_id, criterion_id, normalised_score, weighted_score)
             VALUES (?, ?, ?, ?)'
        )->execute([$evaluationId, (int)$criterion, 80, 20]);

        $payload = AiAssistantService::bidComparisonPayload($tenderId);
        $json = json_encode($payload);

        self::assertStringNotContainsString('Secret Supplier Name', $json);
        self::assertStringNotContainsString('SECRET-TAX-123', $json);
        self::assertStringNotContainsString('123456.78', $json);
        self::assertStringContainsString('normalised_score', $json);
        self::assertStringContainsString('rank', $json);
    }

    public function testBidComparisonFallsBackWithoutGemini(): void
    {
        $db = App::db();
        $user = $db->prepare(
            "INSERT INTO users (name, email, password_hash, role_id, active, activated_at) VALUES (?, ?, ?, 2, 1, NOW())"
        );
        $user->execute(['AI Fallback User', 'ai-fallback-' . random_int(1000, 9999) . '@example.mw', password_hash('BuiltPass@2026xy', PASSWORD_DEFAULT)]);
        $userId = (int)$db->lastInsertId();
        $supplier = $db->prepare('INSERT INTO suppliers (company_name, email, status) VALUES (?, ?, ?)');
        $supplier->execute(['Fallback Supplier', 'fallback-' . random_int(1000, 9999) . '@example.mw', 'verified']);
        $supplierId = (int)$db->lastInsertId();
        $tender = $db->prepare(
            'INSERT INTO tenders (reference, title, department_id, opening_at, closing_at, status, created_by)
             VALUES (?, ?, 1, NOW(), DATE_ADD(NOW(), INTERVAL 1 DAY), ?, ?)'
        );
        $tender->execute(['TN-AI-FALLBACK', 'Fallback tender', 'closed', $userId]);
        $tenderId = (int)$db->lastInsertId();
        $bid = $db->prepare('INSERT INTO bids (tender_id, supplier_id, total_price, status) VALUES (?, ?, ?, ?)');
        $bid->execute([$tenderId, $supplierId, 100, 'evaluated']);
        $bidId = (int)$db->lastInsertId();
        $db->prepare(
            'INSERT INTO evaluations (tender_id, supplier_id, bid_id, total_score, created_by) VALUES (?, ?, ?, ?, ?)'
        )->execute([$tenderId, $supplierId, $bidId, 75, $userId]);

        $result = AiAssistantService::bidComparison($tenderId);

        self::assertSame('template', $result['model']);
        self::assertStringContainsString('AI-generated decision aid', $result['disclaimer']);
        self::assertNotEmpty($result['text']);
    }
}
