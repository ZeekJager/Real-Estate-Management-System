<?php

use PHPUnit\Framework\TestCase;

final class SecurityHelpersTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
        $_POST = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
    }

    public function testCsrfTokenIsRandomAndStablePerSession(): void
    {
        $token = csrf_token();
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $token);
        $this->assertSame($token, csrf_token());

        $_SESSION = [];
        $this->assertNotSame($token, csrf_token());
    }

    public function testCsrfFieldEmbedsTheToken(): void
    {
        $field = csrf_field();
        $this->assertSame('<input type="hidden" name="csrf_token" value="' . csrf_token() . '">', $field);
    }

    public function testVerifyCsrfAcceptsAPostWithTheSessionToken(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['csrf_token'] = csrf_token();

        verify_csrf(); // would exit on failure
        $this->addToAssertionCount(1);
    }

    public function testNewTxRefsAreUnguessable(): void
    {
        $refs = array_map(fn () => new_tx_ref(), range(1, 50));
        foreach ($refs as $ref) {
            $this->assertMatchesRegularExpression('/^eh-[0-9a-f]{24}$/', $ref);
        }
        $this->assertCount(50, array_unique($refs));
    }

    public function testDemoModeIsOffUnlessEnabled(): void
    {
        putenv('APP_DEMO_MODE=false');
        $this->assertFalse(demo_mode());
        putenv('APP_DEMO_MODE=true');
        $this->assertTrue(demo_mode());
        putenv('APP_DEMO_MODE=false');
    }

    public function testPaymentsAreNotVerifiedWithoutAChapaSecret(): void
    {
        putenv('CHAPA_SECRET_KEY');
        $this->assertNull(chapa_verified_amount('eh-anything'));
    }

    public function testCurrentUserIdReadsTheSession(): void
    {
        $this->assertNull(current_user_id());
        $_SESSION['user_id'] = '7';
        $this->assertSame(7, current_user_id());
    }
}
