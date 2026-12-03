<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Enums\Language;
use App\Framework\FormToken;
use App\Models\ContactMessage;
use App\Models\ContactResult;
use App\Services\ContactFormService;
use App\Services\Interfaces\IMailer;
use App\Services\Interfaces\IRateLimiter;
use PHPUnit\Framework\TestCase;

final class ContactFormServiceTest extends TestCase
{
    private FormToken $tokens;
    private object $mailer;
    private object $limiter;

    protected function setUp(): void
    {
        $this->tokens = new FormToken('test-secret');
        $this->mailer = $this->createFakeMailer();
        $this->limiter = $this->createFakeLimiter();
    }

    private function createFakeMailer(): object
    {
        return new class implements IMailer {
            /** @var list<ContactMessage> */
            public array $sent = [];
            public string $outcome = IMailer::ACCEPTED_BY_TRANSPORT;

            public function send(ContactMessage $message): string
            {
                $this->sent[] = $message;

                return $this->outcome;
            }
        };
    }

    private function createFakeLimiter(): object
    {
        return new class implements IRateLimiter {
            public string $outcome = IRateLimiter::ALLOWED;

            public function attempt(string $visitor): string
            {
                return $this->outcome;
            }
        };
    }

    private function service(): ContactFormService
    {
        return new ContactFormService($this->tokens, $this->limiter, $this->mailer);
    }

    /** @return array<string, string> */
    private function validInput(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Jan de Vries',
            'email' => 'jan@example.com',
            'phone' => '+31 6 12345678',
            'message' => 'I would like a website for my bakery.',
            'website' => '',
            'form_token' => $this->tokens->issue(time() - 30),
        ];
    }

    public function testValidMessageIsSent(): void
    {
        $result = $this->service()->submit($this->validInput(), '203.0.113.5', Language::Dutch);

        self::assertSame(ContactResult::SENT, $result->status);
        self::assertCount(1, $this->mailer->sent);
        self::assertSame('jan@example.com', $this->mailer->sent[0]->email);
        self::assertSame(Language::Dutch, $this->mailer->sent[0]->language);
    }

    public function testFilledTrapFieldReturnsDistinctHoneypotOutcomeWithoutDelivery(): void
    {
        $result = $this->service()->submit($this->validInput(['website' => 'https://spam.example']), '203.0.113.5', Language::English);

        self::assertSame(ContactResult::HONEYPOT, $result->status);
        self::assertTrue($result->isHoneypot());
        self::assertCount(0, $this->mailer->sent);
    }

    public function testInvalidTokenIsExplicitlyRejectedWithoutDelivery(): void
    {
        $result = $this->service()->submit($this->validInput(['form_token' => 'tampered.token']), '203.0.113.5', Language::English);

        self::assertSame(ContactResult::INVALID_TOKEN, $result->status);
        self::assertCount(0, $this->mailer->sent);
    }

    public function testFormSubmittedInstantlyReturnsTooFastWithoutDelivery(): void
    {
        $result = $this->service()->submit($this->validInput(['form_token' => $this->tokens->issue()]), '203.0.113.5', Language::English);

        self::assertSame(ContactResult::TOO_FAST, $result->status);
        self::assertCount(0, $this->mailer->sent);
    }

    public function testExpiredFormAsksToSendAgain(): void
    {
        $result = $this->service()->submit($this->validInput(['form_token' => $this->tokens->issue(time() - 8000)]), '203.0.113.5', Language::English);

        self::assertSame(ContactResult::EXPIRED, $result->status);
        self::assertCount(0, $this->mailer->sent);
    }

    public function testInvalidFieldsAreReported(): void
    {
        $result = $this->service()->submit($this->validInput([
            'name' => 'J',
            'email' => 'not-an-email',
            'phone' => 'call me',
            'message' => 'Hi',
        ]), '203.0.113.5', Language::English);

        self::assertSame(ContactResult::INVALID, $result->status);
        self::assertSame(['name', 'email', 'phone', 'message'], array_keys($result->errors));
        self::assertCount(0, $this->mailer->sent);
    }

    public function testPhoneNumberIsOptional(): void
    {
        $result = $this->service()->submit($this->validInput(['phone' => '']), '203.0.113.5', Language::English);

        self::assertSame(ContactResult::SENT, $result->status);
    }

    public function testLineBreaksCannotBeInjectedIntoNameOrEmail(): void
    {
        $this->service()->submit($this->validInput(['name' => "Jan\r\nBcc: victim@example.com"]), '203.0.113.5', Language::English);
        $badEmail = $this->service()->submit($this->validInput(['email' => "jan@example.com\r\nBcc: x@y.test"]), '203.0.113.5', Language::English);

        self::assertStringNotContainsString("\n", $this->mailer->sent[0]->name);
        self::assertSame(ContactResult::INVALID, $badEmail->status);
    }

    public function testTooManyMessagesAreRefused(): void
    {
        $this->limiter->outcome = IRateLimiter::LIMITED;

        $result = $this->service()->submit($this->validInput(), '203.0.113.5', Language::English);

        self::assertSame(ContactResult::TOO_MANY, $result->status);
        self::assertCount(0, $this->mailer->sent);
    }

    public function testUnavailableRateLimiterFailsClosedWithoutDelivery(): void
    {
        $this->limiter->outcome = IRateLimiter::UNAVAILABLE;

        $result = $this->service()->submit($this->validInput(), '203.0.113.5', Language::English);

        self::assertSame(ContactResult::UNAVAILABLE, $result->status);
        self::assertCount(0, $this->mailer->sent);
    }

    public function testFallbackUncertainAndFailedMailerOutcomesAreDistinguished(): void
    {
        $this->mailer->outcome = IMailer::STORED_FALLBACK;
        self::assertSame(ContactResult::STORED_FALLBACK, $this->service()->submit($this->validInput(), '203.0.113.5', Language::English)->status);

        $this->mailer->outcome = IMailer::UNCERTAIN;
        self::assertSame(ContactResult::UNCERTAIN, $this->service()->submit($this->validInput(), '203.0.113.5', Language::English)->status);

        $this->mailer->outcome = IMailer::FAILED;
        self::assertSame(ContactResult::FAILED, $this->service()->submit($this->validInput(), '203.0.113.5', Language::English)->status);
    }
}
