<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Framework\FormToken;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class FormTokenTest extends TestCase
{
    private FormToken $tokens;

    protected function setUp(): void
    {
        $this->tokens = new FormToken('test-secret', minimumSeconds: 3, maximumSeconds: 7200);
    }

    public function testTokenIsValidAtExactMinimumAndMaximumBoundaries(): void
    {
        $token = $this->tokens->issue(1000);

        self::assertSame(FormToken::VALID, $this->tokens->check($token, 1003));
        self::assertSame(FormToken::VALID, $this->tokens->check($token, 1000 + 7200));
    }

    public function testTokenSubmittedBeforeMinimumAgeIsTooFast(): void
    {
        $token = $this->tokens->issue(1000);

        self::assertSame(FormToken::TOO_FAST, $this->tokens->check($token, 1000));
        self::assertSame(FormToken::TOO_FAST, $this->tokens->check($token, 1002));
    }

    public function testOldTokenPastMaximumAgeHasExpired(): void
    {
        $token = $this->tokens->issue(1000);

        self::assertSame(FormToken::EXPIRED, $this->tokens->check($token, 1000 + 7201));
    }

    public function testFutureTimestampIsRejectedAsInvalid(): void
    {
        $token = $this->tokens->issue(2000);

        self::assertSame(FormToken::INVALID, $this->tokens->check($token, 1999));
    }

    public function testChangedOrForeignOrMalformedTokenIsInvalid(): void
    {
        $token = $this->tokens->issue(1000);
        $foreign = (new FormToken('other-secret'))->issue(1000);

        self::assertSame(FormToken::INVALID, $this->tokens->check('999.' . explode('.', $token)[1], 1010));
        self::assertSame(FormToken::INVALID, $this->tokens->check($foreign, 1010));
        self::assertSame(FormToken::INVALID, $this->tokens->check('', 1010));
        self::assertSame(FormToken::INVALID, $this->tokens->check('not-a-token', 1010));
    }

    public function testEmptySecretIsRejectedAtConstruction(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new FormToken('');
    }
}
