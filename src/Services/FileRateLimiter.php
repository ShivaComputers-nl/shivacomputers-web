<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\Interfaces\IRateLimiter;
use Closure;
use JsonException;

/**
 * Allows bounded submissions per visitor per window using exclusive file locking and fail-closed I/O.
 * Visitor identifiers are stored only as keyed HMAC-SHA256 digests and pruned after expiry.
 */
final class FileRateLimiter implements IRateLimiter
{
    private const MAX_FILE_BYTES = 1048576;
    private const HASH_LENGTH = 64;

    private ?Closure $clock = null;
    private ?Closure $io = null;
    private ?Closure $logger = null;

    public function __construct(
        private readonly string $file,
        private readonly string $secret,
        private readonly int $maxAttempts = 5,
        private readonly int $windowSeconds = 3600,
    ) {
    }

    public function withHooks(?Closure $clock = null, ?Closure $io = null, ?Closure $logger = null): self
    {
        $clone = clone $this;
        $clone->clock = $clock;
        $clone->io = $io;
        $clone->logger = $logger;

        return $clone;
    }

    public function attempt(string $visitor): string
    {
        $handle = $this->openLimiterFile();
        if ($handle === null) {
            return self::UNAVAILABLE;
        }

        try {
            return $this->evaluateLockedAttempt($handle, $this->visitorHash($visitor));
        } finally {
            @flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /** @return resource|null */
    private function openLimiterFile()
    {
        $isNew = !is_file($this->file);
        $handle = $this->runIo('open', fn () => @fopen($this->file, 'c+'));
        if (!is_resource($handle)) {
            $this->logFailure('open_failed');

            return null;
        }
        if ($isNew) {
            @chmod($this->file, 0600);
        }

        return $handle;
    }

    /** @param resource $handle */
    private function evaluateLockedAttempt($handle, string $visitorKey): string
    {
        if ($this->runIo('lock', fn (): bool => flock($handle, LOCK_EX)) !== true) {
            $this->logFailure('lock_failed');

            return self::UNAVAILABLE;
        }

        $entries = $this->readValidatedEntries($handle);
        if ($entries === null) {
            return self::UNAVAILABLE;
        }

        return $this->applyQuotaAndPersist($handle, $entries, $visitorKey);
    }

    /**
     * @param resource $handle
     * @param array<string, list<int>> $entries
     */
    private function applyQuotaAndPersist($handle, array $entries, string $visitorKey): string
    {
        $now = $this->currentTime();
        $pruned = $this->pruneExpiredEntries($entries, $now - $this->windowSeconds);
        $allowed = count($pruned[$visitorKey] ?? []) < $this->maxAttempts;
        if ($allowed) {
            $pruned[$visitorKey][] = $now;
        }
        if (!$this->persistEntries($handle, $pruned)) {
            return self::UNAVAILABLE;
        }

        return $allowed ? self::ALLOWED : self::LIMITED;
    }

    /**
     * @param resource $handle
     * @return array<string, list<int>>|null
     */
    private function readValidatedEntries($handle): ?array
    {
        $raw = $this->runIo('read', fn () => stream_get_contents($handle, self::MAX_FILE_BYTES + 1));
        if (!is_string($raw) || strlen($raw) > self::MAX_FILE_BYTES) {
            $this->logFailure('read_failed');

            return null;
        }

        return $this->parseEntries($raw);
    }

    /** @return array<string, list<int>>|null */
    private function parseEntries(string $raw): ?array
    {
        if (trim($raw) === '') {
            return [];
        }

        try {
            $decoded = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $this->logFailure('corrupt_json');

            return null;
        }

        return $this->validateDecodedStructure($decoded);
    }

    /** @return array<string, list<int>>|null */
    private function validateDecodedStructure(mixed $decoded): ?array
    {
        if (!is_array($decoded)) {
            $this->logFailure('invalid_structure');

            return null;
        }

        $validated = [];
        foreach ($decoded as $hash => $timestamps) {
            if (!$this->isValidEntry($hash, $timestamps)) {
                $this->logFailure('invalid_entry');

                return null;
            }
            $validated[$hash] = array_values($timestamps);
        }

        return $validated;
    }

    private function isValidEntry(mixed $hash, mixed $timestamps): bool
    {
        if (!is_string($hash) || strlen($hash) !== self::HASH_LENGTH || !ctype_xdigit($hash)) {
            return false;
        }
        if (!is_array($timestamps)) {
            return false;
        }

        foreach ($timestamps as $timestamp) {
            if (!is_int($timestamp)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, list<int>> $entries
     * @return array<string, list<int>>
     */
    private function pruneExpiredEntries(array $entries, int $cutoff): array
    {
        $active = [];
        foreach ($entries as $hash => $timestamps) {
            $kept = array_values(array_filter($timestamps, static fn (int $time): bool => $time > $cutoff));
            if ($kept !== []) {
                $active[$hash] = $kept;
            }
        }

        return $active;
    }

    /**
     * @param resource $handle
     * @param array<string, list<int>> $entries
     */
    private function persistEntries($handle, array $entries): bool
    {
        $payload = json_encode($entries, JSON_THROW_ON_ERROR);
        if ($this->runIo('rewind', fn (): bool => rewind($handle)) !== true) {
            $this->logFailure('rewind_failed');

            return false;
        }
        if ($this->runIo('truncate', fn (): bool => ftruncate($handle, 0)) !== true) {
            $this->logFailure('truncate_failed');

            return false;
        }

        return $this->writeAndFlushPayload($handle, $payload);
    }

    /** @param resource $handle */
    private function writeAndFlushPayload($handle, string $payload): bool
    {
        $written = $this->runIo('write', fn () => fwrite($handle, $payload));
        if ($written !== strlen($payload)) {
            $this->logFailure('write_failed');

            return false;
        }
        if ($this->runIo('flush', fn (): bool => fflush($handle)) !== true) {
            $this->logFailure('flush_failed');

            return false;
        }

        return true;
    }

    private function visitorHash(string $visitor): string
    {
        return hash_hmac('sha256', 'rate|' . $visitor, $this->secret);
    }

    private function currentTime(): int
    {
        return $this->clock !== null ? (int) ($this->clock)() : time();
    }

    private function runIo(string $operation, Closure $default): mixed
    {
        return $this->io !== null ? ($this->io)($operation, $default) : $default();
    }

    private function logFailure(string $reason): void
    {
        $message = 'Contact form rate limiter unavailable: ' . $reason;
        if ($this->logger !== null) {
            ($this->logger)($message);

            return;
        }
        error_log($message);
    }
}
