<?php

declare(strict_types=1);

namespace App\Services\Interfaces;

interface IRateLimiter
{
    public const ALLOWED = 'allowed';
    public const LIMITED = 'limited';
    public const UNAVAILABLE = 'unavailable';

    /**
     * Records an attempt and returns ALLOWED, LIMITED, or UNAVAILABLE when limiter storage fails.
     */
    public function attempt(string $visitor): string;
}
