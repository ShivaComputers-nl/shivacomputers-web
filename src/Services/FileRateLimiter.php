<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\Interfaces\IRateLimiter;
use Closure;
use JsonException;

/**
 * Allows bounded submissions per visitor per window using a stable non-unlinked lock file,
 * process-crash-consistent temp/fsync/rename persistence, strict filesystem-object and permission
 * checks, and fail-closed I/O. Visitor identifiers are stored only as keyed cryptographic HMAC-SHA256 digests.
 */
final class FileRateLimiter implements IRateLimiter
{
    private const MAX_FILE_BYTES = 1048576;
    private const HASH_LENGTH = 64;
    private const FILE_TYPE_MASK = 0170000;
    private const DIR_TYPE = 0040000;
    private const REGULAR_TYPE = 0100000;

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
        $lockHandle = $this->openStableLockHandle();
        if ($lockHandle === null) {
            return self::UNAVAILABLE;
        }

        return $this->runLockedAttempt($lockHandle, $this->visitorHash($visitor));
    }

    /** @param resource $lockHandle */
    private function runLockedAttempt($lockHandle, string $visitorKey): string
    {
        try {
            return $this->evaluateLockedAttempt($lockHandle, $visitorKey);
        } finally {
            @flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    private function validatePrivateDirectory(string $directory): bool
    {
        $stat = $this->inspectPath($directory);
        if ($stat === false || $stat === null || ($stat['mode'] & self::FILE_TYPE_MASK) !== self::DIR_TYPE) {
            $this->logFailure('invalid_directory');

            return false;
        }
        if (!$this->isSafeDirMode($directory)) {
            $this->logFailure('unsafe_directory_permissions');

            return false;
        }

        return true;
    }

    /** @return resource|null */
    private function openStableLockHandle()
    {
        $lockFile = $this->file . '.lock';
        $stat = $this->inspectRegularOrAbsent($lockFile, 'invalid_lock_file');
        if ($stat === false) {
            return null;
        }
        if ($stat === null && !$this->publishStableLockFile($lockFile)) {
            return null;
        }
        $verifiedStat = $stat ?? $this->inspectRegularOrAbsent($lockFile, 'invalid_lock_file');

        return is_array($verifiedStat) ? $this->openVerifiedHandle($lockFile, 'rb+', $verifiedStat, 'open') : null;
    }

    private function publishStableLockFile(string $lockFile): bool
    {
        $tempFile = sprintf('%s/.ratelimit.lock-%s.tmp', dirname($this->file), bin2hex(random_bytes(8)));
        $handle = $this->runIo('lock_temp_open', fn () => @fopen($tempFile, 'xb'));
        if (!is_resource($handle)) {
            $this->logFailure('open_failed');

            return false;
        }

        $ready = $this->restrictLockTemp($handle, $tempFile);
        fclose($handle);

        return $this->linkAndCleanupLockTemp($tempFile, $lockFile, $ready);
    }

    /** @param resource $handle */
    private function restrictLockTemp($handle, string $tempFile): bool
    {
        if (!$this->isRegularHandle($handle)) {
            return false;
        }
        if ($this->runIo('chmod_lock', fn (): bool => @chmod($tempFile, 0600)) !== true) {
            $this->logFailure('chmod_lock_failed');

            return false;
        }

        return $this->isSafeHandleMode('perms_lock_temp', $handle);
    }

    private function linkAndCleanupLockTemp(string $tempFile, string $lockFile, bool $ready): bool
    {
        if (!$ready) {
            @unlink($tempFile);

            return false;
        }
        $linked = $this->runIo('link_lock', fn (): bool => @link($tempFile, $lockFile));
        @unlink($tempFile);
        if ($linked !== true && !is_array($this->inspectPath($lockFile))) {
            $this->logFailure('link_lock_failed');

            return false;
        }

        return true;
    }

    /** @param resource $lockHandle */
    private function evaluateLockedAttempt($lockHandle, string $visitorKey): string
    {
        if ($this->runIo('lock', fn (): bool => flock($lockHandle, LOCK_EX)) !== true) {
            $this->logFailure('lock_failed');

            return self::UNAVAILABLE;
        }
        if (!$this->isSafeHandleMode('perms_lock', $lockHandle)) {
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
        $stat = $this->inspectRegularOrAbsent($this->file, 'invalid_file');
        if ($stat === false) {
            return null;
        }
        if ($stat === null) {
            return [];
        }

        return $this->readExistingStateFile($stat);
    }

    /**
     * @param array<string|int, mixed> $expectedStat
     * @return array<string, list<int>>|null
     */
    private function readExistingStateFile(array $expectedStat): ?array
    {
        $handle = $this->openVerifiedHandle($this->file, 'rb', $expectedStat, 'read_open');
        if ($handle === null) {
            return null;
        }

        try {
            return $this->readVerifiedHandle($handle);
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param resource $handle
     * @return array<string, list<int>>|null
     */
    private function readVerifiedHandle($handle): ?array
    {
        if (!$this->isSafeHandleMode('perms_file', $handle)) {
            $this->logFailure('unsafe_file_permissions');

            return null;
        }
        $raw = $this->runIo('read', fn () => stream_get_contents($handle, self::MAX_FILE_BYTES + 1));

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

        return is_array($decoded) ? $this->collectValidatedEntries($decoded) : $this->failInvalidStructure();
    }

    /** @return null */
    private function failInvalidStructure()
    {
        $this->logFailure('invalid_structure');

        return null;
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
        if (!$this->isRegularHandle($handle)) {
            return false;
        }
        if ($this->runIo('chmod', fn (): bool => @chmod($tempFile, 0600)) !== true) {
            $this->logFailure('chmod_failed');

            return false;
        }
        if (!$this->isSafeHandleMode('perms_temp', $handle)) {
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
        if ($this->inspectRegularOrAbsent($this->file, 'invalid_file') === false) {
            @unlink($tempFile);

            return false;
        }
        if ($this->runIo('rename', fn (): bool => @rename($tempFile, $this->file)) !== true) {
            @unlink($tempFile);
            $this->logFailure('rename_failed');

            return false;
        }

        return true;
    }

    /** @return array<string|int, mixed>|false|null */
    private function inspectPath(string $path): array|false|null
    {
        clearstatcache(true, $path);
        if (is_link($path)) {
            return false;
        }
        $stat = @lstat($path);

        return is_array($stat) ? $stat : null;
    }

    /** @return array<string|int, mixed>|false|null */
    private function inspectRegularOrAbsent(string $path, string $reason): array|false|null
    {
        $stat = $this->inspectPath($path);
        if ($stat === false || (is_array($stat) && ($stat['mode'] & self::FILE_TYPE_MASK) !== self::REGULAR_TYPE)) {
            $this->logFailure($reason);

            return false;
        }

        return $stat;
    }

    /**
     * @param array<string|int, mixed> $expectedStat
     * @return resource|null
     */
    private function openVerifiedHandle(string $path, string $mode, array $expectedStat, string $op)
    {
        $handle = $this->runIo($op, fn () => @fopen($path, $mode));
        if (!is_resource($handle)) {
            $this->logFailure($op . '_failed');

            return null;
        }
        if (!$this->matchesRegularStat(fstat($handle), $expectedStat)) {
            fclose($handle);
            $this->logFailure('file_identity_mismatch');

            return null;
        }

        return $handle;
    }

    /** @param resource $handle */
    private function isRegularHandle($handle): bool
    {
        $fstat = fstat($handle);

        return is_array($fstat) && ($fstat['mode'] & self::FILE_TYPE_MASK) === self::REGULAR_TYPE;
    }

    /** @param array<string|int, mixed>|false $fstat @param array<string|int, mixed> $expected */
    private function matchesRegularStat(array|false $fstat, array $expected): bool
    {
        if (!is_array($fstat) || ($fstat['mode'] & self::FILE_TYPE_MASK) !== self::REGULAR_TYPE) {
            return false;
        }

        return !($fstat['ino'] > 0 && ($fstat['ino'] !== $expected['ino'] || $fstat['dev'] !== $expected['dev']));
    }

    private function isSafeDirMode(string $directory): bool
    {
        clearstatcache(true, $directory);
        $raw = $this->runIo('perms_dir', fn () => PHP_OS_FAMILY === 'Windows' ? 0700 : @fileperms($directory));

        return is_int($raw) && ($raw & 0777 & 0077) === 0;
    }

    /** @param resource $handle */
    private function isSafeHandleMode(string $op, $handle): bool
    {
        $raw = $this->runIo($op, static function () use ($handle): int|false {
            if (PHP_OS_FAMILY === 'Windows') {
                return 0600;
            }
            $stat = fstat($handle);

            return is_array($stat) ? (int) $stat['mode'] : false;
        });

        return is_int($raw) && ($raw & 0777 & 0177) === 0;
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
