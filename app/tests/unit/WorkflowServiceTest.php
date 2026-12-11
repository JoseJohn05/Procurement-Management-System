<?php
declare(strict_types=1);

use App\Core\App;
use App\Services\WorkflowService;
use PHPUnit\Framework\TestCase;

final class WorkflowServiceTest extends TestCase
{
    private int $requesterId;

    protected function setUp(): void
    {
        $db = App::db();
        $db->beginTransaction();
        $this->requesterId = $this->user('Unit Requester', 2);
        $this->user('Unit QS', 11);
        $this->user('Unit Officer', 3);
        $this->user('Unit Accountant', 5);
        $this->user('Unit Finance Director', 9);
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

    private function user(string $name, int $roleId): int
    {
        $stmt = App::db()->prepare(
            'INSERT INTO users (name, email, password_hash, role_id, active, activated_at) VALUES (?, ?, ?, ?, 1, NOW())'
        );
        $stmt->execute([
            $name,
            strtolower(str_replace(' ', '-', $name)) . '-' . random_int(1000, 9999) . '@example.mw',
            password_hash('BuiltPass@2026xy', PASSWORD_DEFAULT),
            $roleId,
        ]);
        return (int)App::db()->lastInsertId();
    }

    private function request(string $reference, float $amount): int
    {
        $stmt = App::db()->prepare(
            'INSERT INTO procurement_requests (reference, requester_id, department_id, title, status, total_amount)
             VALUES (?, ?, 2, ?, ?, ?)'
        );
        $stmt->execute([$reference, $this->requesterId, 'Unit test request', 'submitted', $amount]);
        return (int)App::db()->lastInsertId();
    }
}
