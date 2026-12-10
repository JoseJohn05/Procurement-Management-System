<?php
declare(strict_types=1);

use App\Core\App;
use App\Services\WorkflowService;
use PHPUnit\Framework\TestCase;

final class WorkflowServiceTest extends TestCase
{
    protected function setUp(): void
    {
        App::db()->beginTransaction();
    }

    protected function tearDown(): void
    {
        App::db()->rollBack();
    }

    public function testSmallRequestGetsQuantityVerificationStep(): void
    {
        $id = $this->request('UNIT-1', 100000.0);
        WorkflowService::start($id, 100000.0);

        $stmt = App::db()->prepare('SELECT COUNT(*) FROM approvals WHERE request_id = ?');
        $stmt->execute([$id]);
        self::assertSame(1, (int)$stmt->fetchColumn());

        $status = App::db()->prepare('SELECT status FROM procurement_requests WHERE id = ?');
        $status->execute([$id]);
        self::assertSame('pending_approval', $status->fetchColumn());
    }

    public function testLargeRequestAlsoNeedsFinanceDirectorApproval(): void
    {
        $id = $this->request('UNIT-2', 6000000.0);
        WorkflowService::start($id, 6000000.0);

        $stmt = App::db()->prepare('SELECT COUNT(*) FROM approvals WHERE request_id = ?');
        $stmt->execute([$id]);
        self::assertSame(4, (int)$stmt->fetchColumn());
    }

    private function request(string $reference, float $amount): int
    {
        $stmt = App::db()->prepare(
            'INSERT INTO procurement_requests (reference, requester_id, department_id, title, status, total_amount)
             VALUES (?, 5, 2, ?, ?, ?)'
        );
        $stmt->execute([$reference, 'Unit test request', 'submitted', $amount]);
        return (int)App::db()->lastInsertId();
    }
}
