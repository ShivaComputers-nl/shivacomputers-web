<?php

declare(strict_types=1);

namespace App\Models;

/** The outcome of a contact form submission. */
final readonly class ContactResult
{
    public const SENT = 'sent';
    public const STORED_FALLBACK = 'stored_fallback';
    public const HONEYPOT = 'honeypot';
    public const INVALID = 'invalid';
    public const INVALID_TOKEN = 'invalid_token';
    public const TOO_FAST = 'too_fast';
    public const EXPIRED = 'expired';
    public const TOO_MANY = 'too_many';
    public const UNAVAILABLE = 'unavailable';
    public const UNCERTAIN = 'uncertain';
    public const FAILED = 'failed';

    /** @param array<string, string> $errors field name => translation key */
    public function __construct(
        public string $status,
        public array $errors = [],
    ) {
    }

    public function isSent(): bool
    {
        return $this->status === self::SENT;
    }

    public function isStoredFallback(): bool
    {
        return $this->status === self::STORED_FALLBACK;
    }

    public function isHoneypot(): bool
    {
        return $this->status === self::HONEYPOT;
    }
}
