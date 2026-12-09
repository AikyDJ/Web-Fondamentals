<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\service\Security\Csrf;
use flight\Session;
use PHPUnit\Framework\TestCase;

class CsrfTest extends TestCase
{
    private function makeCsrf(): Csrf
    {
        return new Csrf(new Session([
            'test_mode' => true,
            'start_session' => false,
        ]));
    }

    public function testTokenIsStableAndValidates(): void
    {
        $csrf = $this->makeCsrf();

        $token = $csrf->token();

        $this->assertNotSame('', $token);
        $this->assertSame($token, $csrf->token());
        $this->assertTrue($csrf->validate($token));
    }

    public function testValidationRejectsMissingWrongAndEmptyTokens(): void
    {
        $csrf = $this->makeCsrf();
        $token = $csrf->token();

        $this->assertFalse($csrf->validate(null));
        $this->assertFalse($csrf->validate(''));
        $this->assertFalse($csrf->validate($token . 'x'));
    }

    public function testValidationFailsWhenNoTokenWasGenerated(): void
    {
        $csrf = $this->makeCsrf();

        $this->assertFalse($csrf->validate('anything'));
    }
}
