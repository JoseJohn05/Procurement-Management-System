<?php
declare(strict_types=1);

use App\Core\App;
use PHPUnit\Framework\TestCase;

final class AuthTest extends TestCase
{
    private string $email = 'temp-auth@example.mw';
    private int $userId;

    protected function setUp(): void
    {
        $db = App::db();
        $db->prepare('DELETE FROM users WHERE email = :e')->execute([':e' => $this->email]);
        $stmt = $db->prepare(
            'INSERT INTO users (name, email, password_hash, role_id, active) VALUES (?, ?, ?, 1, 1)'
        );
        $stmt->execute(['Temp Auth User', $this->email, password_hash('BuiltPass@2026xy', PASSWORD_DEFAULT)]);
        $this->userId = (int)$db->lastInsertId();
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        $db = App::db();
        $db->prepare('DELETE FROM audit_logs WHERE user_id = :u')->execute([':u' => $this->userId]);
        $db->prepare('DELETE FROM users WHERE id = :u')->execute([':u' => $this->userId]);
    }

    public function testCorrectCredentialsLoadRoleAndPermissions(): void
    {
        $auth = App::auth();
        self::assertTrue($auth->attempt($this->email, 'BuiltPass@2026xy'));
        self::assertTrue($auth->check());
        self::assertSame('admin', $auth->role());
        self::assertTrue($auth->hasPermission('users.manage'));
        self::assertTrue($auth->hasRole('admin', 'procurement_officer'));
    }

    public function testWrongPasswordIsRejected(): void
    {
        $auth = App::auth();
        self::assertFalse($auth->attempt($this->email, 'wrong-password'));
        self::assertFalse($auth->check());
    }
}
