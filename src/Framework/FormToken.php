<?php

declare(strict_types=1);

namespace App\Framework;

use InvalidArgumentException;

/**
 * Signed anti-spam timestamp in a hidden form field (not session-bound CSRF).
 * Verifies that a form was issued by this site and submitted within the allowed age window.
 */
final class FormToken
{
    public const VALID = 'valid';
    public const TOO_FAST = 'too_fast';
    public const EXPIRED = 'expired';
    public const INVALID = 'invalid';

    public function __construct(
        private readonly string $secret,
        private readonly int $minimumSeconds = 3,
        private readonly int $maximumSeconds = 7200,
    ) {
        if ($secret === '' || $minimumSeconds < 0 || $maximumSeconds < $minimumSeconds) {
            throw new InvalidArgumentException('Invalid form token configuration.');
        }
    }

    public function issue(?int $now = null): string
    {
        $timestamp = (string) ($now ?? time());

        return $timestamp . '.' . $this->sign($timestamp);
    }

    public function check(string $token, ?int $now = null): string
    {
        $parts = explode('.', $token);
        if (!$this->hasValidSignature($parts)) {
            return self::INVALID;
        }

        return $this->evaluateAge(($now ?? time()) - (int) $parts[0]);
    }

    /** @param list<string> $parts */
    private function hasValidSignature(array $parts): bool
    {
        if (count($parts) !== 2 || !ctype_digit($parts[0]) || strlen($parts[1]) !== 64) {
            return false;
        }

        return ctype_xdigit($parts[1]) && hash_equals($this->sign($parts[0]), $parts[1]);
    }

    private function evaluateAge(int $age): string
    {
        return match (true) {
            $age < 0 => self::INVALID,
            $age < $this->minimumSeconds => self::TOO_FAST,
            $age > $this->maximumSeconds => self::EXPIRED,
            default => self::VALID,
        };
    }

    private function sign(string $value): string
    {
        return hash_hmac('sha256', 'contact-form|' . $value, $this->secret);
    }
}
