<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\Interfaces\IRateLimiter;
use Closure;
use JsonException;

/**
 * Allows bounded submissions per visitor per window using exclusive lock serialization,
 * process-crash-consistent temp-file/rename persistence, strict permission validation, and fail-closed I/O.
 * Visitor identifiers are stored only as keyed cryptographic HMAC-SHA256 digests and pruned on write.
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
        if (!$this->validatePrivateDirectory(dirname($this->file))) {
            return self::UNAVAILABLE;
        }
        $lockHandle = $this->openLockHandle();
        if ($lockHandle === null) {
            return self::UNAVAILABLE;
        }

        try {
            return $this->evaluateLockedAttempt($lockHandle, $this->visitorHash($visitor));
        } finally {
            @flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    private function validatePrivateDirectory(string $directory): bool
    {
        clearstatcache(true, $directory);
        if (is_link($directory) || !is_dir($directory)) {
            $this->logFailure('invalid_directory');

            return false;
        }
        if (!$this->isSafeMode('perms_dir', $directory, true)) {
            $this->logFailure('unsafe_directory_permissions');

            return false;
        }

        return true;
    }

    /** @return resource|null */
    private function openLockHandle()
    {
        $lockFile = $this->file . '.lock';
        clearstatcache(true, $lockFile);
        if (is_link($lockFile) || (file_exists($lockFile) && !is_file($lockFile))) {
            $this->logFailure('invalid_lock_file');

            return null;
        }
        $existed = file_exists($lockFile);
        $handle = $this->runIo('open', fn () => @fopen($lockFile, 'c+'));

        return is_resource($handle) ? $this->protectNewLockHandle($handle, $lockFile, $existed) : $this->failOpen();
    }

    /** @return null */
    private function failOpen()
    {
        $this->logFailure('open_failed');

        return null;
    }

    /**
     * @param resource $handle
     * @return resource|null
     */
    private function protectNewLockHandle($handle, string $lockFile, bool $existed)
    {
        if (!$existed && $this->runIo('chmod_lock', fn (): bool => @chmod($lockFile, 0600)) !== true) {
            fclose($handle);
            @unlink($lockFile);
            $this->logFailure('chmod_lock_failed');

            return null;
        }

        return $handle;
    }

    /** @param resource $lockHandle */
    private function evaluateLockedAttempt($lockHandle, string $visitorKey): string
    {
        if ($this->runIo('lock', fn (): bool => flock($lockHandle, LOCK_EX)) !== true) {
            $this->logFailure('lock_failed');

            return self::UNAVAILABLE;
        }
        if (!$this->isSafeMode('perms_lock', $this->file . '.lock', false)) {
            $this->logFailure('unsafe_lock_permissions');

            return self::UNAVAILABLE;
        }

        $entries = $this->loadCommittedEntries();

        return $entries === null ? self::UNAVAILABLE : $this->applyQuotaAndPersist($entries, $visitorKey);
    }

    /** @param array<string, list<int>> $entries */
    private function applyQuotaAndPersist(array $entries, string $visitorKey): string
    {
        $now = $this->currentTime();
        $pruned = $this->pruneExpiredEntries($entries, $now - $this->windowSeconds);
        $allowed = count($pruned[$visitorKey] ?? []) < $this->maxAttempts;
        if ($allowed) {
            $pruned[$visitorKey][] = $now;
        }
        if (!$this->persistEntriesAtomically($pruned)) {
            return self::UNAVAILABLE;
        }

        return $allowed ? self::ALLOWED : self::LIMITED;
    }

    /** @return array<string, list<int>>|null */
    private function loadCommittedEntries(): ?array
    {
        clearstatcache(true, $this->file);
        if (!file_exists($this->file)) {
            return [];
        }
        if (is_link($this->file) || !is_file($this->file)) {
            $this->logFailure('invalid_file');

            return null;
        }
        if (!$this->isSafeMode('perms_file', $this->file, false)) {
            $this->logFailure('unsafe_file_permissions');

            return null;
        }

        return $this->readExistingStateFile();
    }

    /** @return array<string, list<int>>|null */
    private function readExistingStateFile(): ?array
    {
        $handle = $this->runIo('read_open', fn () => @fopen($this->file, 'rb'));
        if (!is_resource($handle)) {
            $this->logFailure('read_open_failed');

            return null;
        }

        try {
            $raw = $this->runIo('read', fn () => stream_get_contents($handle, self::MAX_FILE_BYTES + 1));
        } finally {
            fclose($handle);
        }

        return $this->decodeExistingPayload($raw);
    }

    /** @return array<string, list<int>>|null */
    private function decodeExistingPayload(mixed $raw): ?array
    {
        if (!is_string($raw) || strlen($raw) > self::MAX_FILE_BYTES) {
            $this->logFailure('read_failed');

            return null;
        }
        if (trim($raw) === '') {
            $this->logFailure('empty_existing_file');

            return null;
        }

        return $this->parseJsonEntries($raw);
    }

    /** @return array<string, list<int>>|null */
    private function parseJsonEntries(string $raw): ?array
    {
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

        return $this->collectValidatedEntries($decoded);
    }

    /**
     * @param array<mixed, mixed> $decoded
     * @return array<string, list<int>>|null
     */
    private function collectValidatedEntries(array $decoded): ?array
    {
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

    /** @param array<string, list<int>> $entries */
    private function persistEntriesAtomically(array $entries): bool
    {
        $payload = json_encode($entries, JSON_THROW_ON_ERROR);
        $tempFile = sprintf('%s/.ratelimit-%s.tmp', dirname($this->file), bin2hex(random_bytes(8)));
        if (!$this->writeVerifiedTempFile($tempFile, $payload)) {
            @unlink($tempFile);

            return false;
        }

        return $this->commitTempFile($tempFile);
    }

    private function writeVerifiedTempFile(string $tempFile, string $payload): bool
    {
        $handle = $this->runIo('temp_open', fn () => @fopen($tempFile, 'xb'));
        if (!is_resource($handle)) {
            $this->logFailure('temp_open_failed');

            return false;
        }

        try {
            return $this->protectWriteAndSync($handle, $tempFile, $payload);
        } finally {
            fclose($handle);
        }
    }

    /** @param resource $handle */
    private function protectWriteAndSync($handle, string $tempFile, string $payload): bool
    {
        if ($this->runIo('chmod', fn (): bool => @chmod($tempFile, 0600)) !== true) {
            $this->logFailure('chmod_failed');

            return false;
        }
        if (!$this->isSafeMode('perms_temp', $tempFile, false)) {
            $this->logFailure('unsafe_temp_permissions');

            return false;
        }

        return $this->writeFlushAndSync($handle, $payload);
    }

    /** @param resource $handle */
    private function writeFlushAndSync($handle, string $payload): bool
    {
        if ($this->runIo('write', fn () => fwrite($handle, $payload)) !== strlen($payload)) {
            $this->logFailure('write_failed');

            return false;
        }
        if ($this->runIo('flush', fn (): bool => fflush($handle)) !== true) {
            $this->logFailure('flush_failed');

            return false;
        }
        if ($this->runIo('sync', fn (): bool => function_exists('fsync') ? @fsync($handle) : true) !== true) {
            $this->logFailure('sync_failed');

            return false;
        }

        return true;
    }

    private function commitTempFile(string $tempFile): bool
    {
        if ($this->runIo('rename', fn (): bool => @rename($tempFile, $this->file)) !== true) {
            @unlink($tempFile);
            $this->logFailure('rename_failed');

            return false;
        }

        return true;
    }

    private function isSafeMode(string $op, string $path, bool $isDir): bool
    {
        clearstatcache(true, $path);
        $fallback = $isDir ? 0700 : 0600;
        $raw = $this->runIo($op, fn () => PHP_OS_FAMILY === 'Windows' ? $fallback : @fileperms($path));
        if (!is_int($raw)) {
            return false;
        }

        return ($raw & 0777 & ($isDir ? 0077 : 0177)) === 0;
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
