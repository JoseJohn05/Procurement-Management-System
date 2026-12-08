<?php
declare(strict_types=1);

use App\Core\App;
use PHPUnit\Framework\TestCase;

final class AuthTest extends TestCase
{
    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testCorrectCredentialsLoadRoleAndPermissions(): void
    {
        $auth = App::auth();
        self::assertTrue($auth->attempt('admin@built-environs.mw', 'Admin@123'));
        self::assertTrue($auth->check());
        self::assertSame('admin', $auth->role());
        self::assertTrue($auth->hasPermission('users.manage'));
        self::assertTrue($auth->hasRole('admin', 'procurement_officer'));
    }

    public function testWrongPasswordIsRejected(): void
    {
        $auth = App::auth();
        self::assertFalse($auth->attempt('admin@built-environs.mw', 'wrong-password'));
        self::assertFalse($auth->check());
    }
}
