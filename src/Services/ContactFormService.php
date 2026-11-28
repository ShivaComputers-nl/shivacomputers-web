<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Language;
use App\Framework\FormToken;
use App\Models\ContactMessage;
use App\Models\ContactResult;
use App\Services\Interfaces\IContactFormService;
use App\Services\Interfaces\IMailer;
use App\Services\Interfaces\IRateLimiter;

/**
 * Business rules for the contact form: honeypot trap, signed anti-spam timestamp,
 * field validation, fail-closed visitor rate limit and truthful delivery outcomes.
 */
final class ContactFormService implements IContactFormService
{
    public const HONEYPOT_FIELD = 'website';

    private const MAX_NAME = 100;
    private const MAX_EMAIL = 254;
    private const MAX_PHONE = 30;
    private const MIN_MESSAGE = 10;
    private const MAX_MESSAGE = 5000;

    public function __construct(
        private readonly FormToken $tokens,
        private readonly IRateLimiter $rateLimiter,
        private readonly IMailer $mailer,
    ) {
    }

    public function token(): string
    {
        return $this->tokens->issue();
    }

    public function submit(array $input, string $visitorIp, Language $language): ContactResult
    {
        if (($input[self::HONEYPOT_FIELD] ?? '') !== '') {
            return new ContactResult(ContactResult::HONEYPOT);
        }

        $tokenFailure = $this->checkFormToken($input['form_token'] ?? '');
        if ($tokenFailure !== null) {
            return $tokenFailure;
        }

        $errors = $this->validateContactMessage($input);
        if ($errors !== []) {
            return new ContactResult(ContactResult::INVALID, $errors);
        }

        return $this->checkLimitAndDeliver($input, $visitorIp, $language);
    }

    private function checkFormToken(string $token): ?ContactResult
    {
        return match ($this->tokens->check($token)) {
            FormToken::VALID => null,
            FormToken::EXPIRED => new ContactResult(ContactResult::EXPIRED),
            FormToken::TOO_FAST => new ContactResult(ContactResult::TOO_FAST),
            default => new ContactResult(ContactResult::INVALID_TOKEN),
        };
    }

    /** @param array<string, string> $input */
    private function checkLimitAndDeliver(array $input, string $visitorIp, Language $language): ContactResult
    {
        $limitOutcome = $this->rateLimiter->attempt($visitorIp);
        if ($limitOutcome === IRateLimiter::LIMITED) {
            return new ContactResult(ContactResult::TOO_MANY);
        }
        if ($limitOutcome !== IRateLimiter::ALLOWED) {
            return new ContactResult(ContactResult::UNAVAILABLE);
        }

        return $this->deliverMessage($this->buildMessage($input, $language));
    }

    private function deliverMessage(ContactMessage $message): ContactResult
    {
        return match ($this->mailer->send($message)) {
            IMailer::ACCEPTED_BY_TRANSPORT => new ContactResult(ContactResult::SENT),
            IMailer::STORED_FALLBACK => new ContactResult(ContactResult::STORED_FALLBACK),
            IMailer::UNCERTAIN => new ContactResult(ContactResult::UNCERTAIN),
            default => new ContactResult(ContactResult::FAILED),
        };
    }

    /** @param array<string, string> $input */
    private function buildMessage(array $input, Language $language): ContactMessage
    {
        return new ContactMessage(
            $this->singleLine($input['name']),
            $this->singleLine($input['email']),
            $this->singleLine($input['phone'] ?? ''),
            str_replace("\0", '', $input['message']),
            $language,
        );
    }

    /**
     * @param array<string, string> $input
     * @return array<string, string> field => translation key
     */
    private function validateContactMessage(array $input): array
    {
        $errors = [];
        if (!$this->isValidName($input['name'] ?? '')) {
            $errors['name'] = 'contact.error.name';
        }
        if (!$this->isValidEmail($input['email'] ?? '')) {
            $errors['email'] = 'contact.error.email';
        }
        if (!$this->isValidPhone($input['phone'] ?? '')) {
            $errors['phone'] = 'contact.error.phone';
        }
        if (!$this->isValidMessageBody($input['message'] ?? '')) {
            $errors['message'] = 'contact.error.message';
        }

        return $errors;
    }

    private function isValidName(string $name): bool
    {
        $length = mb_strlen($name);

        return $length >= 2 && $length <= self::MAX_NAME;
    }

    private function isValidEmail(string $email): bool
    {
        if ($email === '' || mb_strlen($email) > self::MAX_EMAIL || preg_match('/[\r\n\0]/', $email) === 1) {
            return false;
        }

        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    private function isValidPhone(string $phone): bool
    {
        if ($phone === '') {
            return true;
        }

        return mb_strlen($phone) <= self::MAX_PHONE && preg_match('/^[0-9 +()\-]{6,}$/', $phone) === 1;
    }

    private function isValidMessageBody(string $message): bool
    {
        $length = mb_strlen($message);

        return $length >= self::MIN_MESSAGE && $length <= self::MAX_MESSAGE;
    }

    /** Removes line breaks and control characters, so a value can never inject extra email headers. */
    private function singleLine(string $value): string
    {
        return trim((string) preg_replace('/[\r\n\t\0]+/', ' ', $value));
    }
}
