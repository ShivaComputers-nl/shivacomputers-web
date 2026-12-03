<?php

declare(strict_types=1);

namespace App\Framework;

use Closure;
use RuntimeException;

/**
 * Private storage directory outside public/. Deployments preserve it across releases
 * for the signing secret, rate-limit state, and fallback messages.
 * Uses process-crash-consistent temp/fsync/rename writes and stable non-unlinked lock files;
 * does not claim system-crash or power-loss durability.
 */
final class Storage
{
    private const SECRET_HEX_LENGTH = 64;
    private const MAX_SECRET_BYTES = 128;
    private const FILE_TYPE_MASK = 0170000;
    private const DIR_TYPE = 0040000;
    private const REGULAR_TYPE = 0100000;

    private ?Closure $io = null;

    public function __construct(private readonly string $directory)
    {
    }

    public function withHooks(?Closure $io = null): self
    {
        $clone = clone $this;
        $clone->io = $io;

        return $clone;
    }

    public function path(string $name): string
    {
        $this->assertSafeRelativeName($name);
        $this->ensureDirectory();

        return $this->directory . '/' . $name;
    }

    /** The signing secret, initialized once under a stable lock file without unlinking it. */
    public function secret(): string
    {
        $file = $this->path('app.key');
        $lockHandle = $this->openStableLockHandle($file . '.lock');

        try {
            return $this->loadOrInitializeLockedSecret($lockHandle, $file);
        } finally {
            @flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    private function assertSafeRelativeName(string $name): void
    {
        if ($name === '' || str_starts_with($name, '/') || str_contains($name, '\\') || str_contains($name, '..')) {
            throw new RuntimeException('Invalid private storage relative path.');
        }
    }

    private function ensureDirectory(): void
    {
        $stat = $this->inspectPath($this->directory);
        if ($stat === null) {
            $this->createPrivateDirectory();

            return;
        }
        if (($stat['mode'] & self::FILE_TYPE_MASK) !== self::DIR_TYPE) {
            throw new RuntimeException('Private storage path is not a directory.');
        }
        $this->assertSafeMode('perms_dir', $this->directory, true);
    }

    private function createPrivateDirectory(): void
    {
        $created = $this->runIo('mkdir', fn (): bool => @mkdir($this->directory, 0700, true));
        if ($created !== true && !is_dir($this->directory)) {
            throw new RuntimeException("Cannot create storage folder {$this->directory}.");
        }
        $stat = $this->inspectPath($this->directory);
        if ($stat === null || ($stat['mode'] & self::FILE_TYPE_MASK) !== self::DIR_TYPE) {
            throw new RuntimeException('Private storage path is not a valid directory.');
        }
        if ($this->runIo('chmod_dir', fn (): bool => @chmod($this->directory, 0700)) !== true) {
            throw new RuntimeException('Cannot protect private storage directory.');
        }
        $this->assertSafeMode('perms_dir', $this->directory, true);
    }

    /** @return resource */
    private function openStableLockHandle(string $lockFile)
    {
        $stat = $this->inspectRegularOrAbsent($lockFile, 'secret lock');
        if ($stat === null) {
            $this->publishStableLockFile($lockFile);
            $stat = $this->inspectRegularOrAbsent($lockFile, 'secret lock');
        }
        if ($stat === null) {
            throw new RuntimeException('Cannot establish private storage secret lock file.');
        }

        return $this->openVerifiedRegularHandle($lockFile, 'rb+', $stat, 'lock_open');
    }

    private function publishStableLockFile(string $lockFile): void
    {
        $tempFile = sprintf('%s/.app.key.lock-%s.tmp', $this->directory, bin2hex(random_bytes(8)));
        $handle = $this->runIo('lock_temp_open', fn () => @fopen($tempFile, 'xb'));
        if (!is_resource($handle)) {
            throw new RuntimeException('Cannot prepare private storage secret lock file.');
        }

        $ready = $this->restrictLockTempFile($handle, $tempFile);
        fclose($handle);
        $this->linkAndCleanupLockTemp($tempFile, $lockFile, $ready);
    }

    /** @param resource $handle */
    private function restrictLockTempFile($handle, string $tempFile): bool
    {
        if (!$this->isRegularHandle($handle)) {
            return false;
        }
        if ($this->runIo('chmod_lock', fn (): bool => @chmod($tempFile, 0600)) !== true) {
            return false;
        }

        return $this->isSafeHandleMode('perms_lock_temp', $handle);
    }

    private function linkAndCleanupLockTemp(string $tempFile, string $lockFile, bool $ready): void
    {
        if (!$ready) {
            @unlink($tempFile);
            throw new RuntimeException('Cannot set permissions on private storage secret lock file.');
        }
        $linked = $this->runIo('link_lock', fn (): bool => @link($tempFile, $lockFile));
        @unlink($tempFile);
        if ($linked !== true && $this->inspectPath($lockFile) === null) {
            throw new RuntimeException('Cannot publish private storage secret lock file.');
        }
    }

    /** @param resource $lockHandle */
    private function loadOrInitializeLockedSecret($lockHandle, string $file): string
    {
        if ($this->runIo('lock', fn (): bool => flock($lockHandle, LOCK_EX)) !== true) {
            throw new RuntimeException('Cannot lock private storage secret file.');
        }
        if (!$this->isSafeHandleMode('perms_lock', $lockHandle)) {
            throw new RuntimeException('Private storage secret lock file has unsafe permissions.');
        }
        $stat = $this->inspectRegularOrAbsent($file, 'secret');

        return $stat !== null ? $this->readExistingSecret($file, $stat) : $this->createSecretAtomically($file);
    }

    /** @param array<string|int, mixed> $expectedStat */
    private function readExistingSecret(string $file, array $expectedStat): string
    {
        $handle = $this->openVerifiedRegularHandle($file, 'rb', $expectedStat, 'read_open');

        try {
            if (!$this->isSafeHandleMode('perms_secret', $handle)) {
                throw new RuntimeException('Private storage secret file has unsafe permissions.');
            }
            $raw = $this->runIo('read', fn () => stream_get_contents($handle, self::MAX_SECRET_BYTES));
        } finally {
            fclose($handle);
        }

        return $this->assertValidSecret(is_string($raw) ? trim($raw) : '');
    }

    private function createSecretAtomically(string $file): string
    {
        $secret = bin2hex(random_bytes(32));
        $tempFile = sprintf('%s/.app.key-%s.tmp', $this->directory, bin2hex(random_bytes(8)));
        if (!$this->writeVerifiedTempSecret($tempFile, $secret)) {
            @unlink($tempFile);
            throw new RuntimeException('Cannot persist private storage secret file.');
        }
        $this->inspectRegularOrAbsent($file, 'secret');
        if ($this->runIo('rename', fn (): bool => @rename($tempFile, $file)) !== true) {
            @unlink($tempFile);
            throw new RuntimeException('Cannot finalize private storage secret file.');
        }

        return $secret;
    }

    private function writeVerifiedTempSecret(string $tempFile, string $secret): bool
    {
        $handle = $this->runIo('temp_open', fn () => @fopen($tempFile, 'xb'));
        if (!is_resource($handle)) {
            return false;
        }

        try {
            return $this->protectWriteAndSync($handle, $tempFile, $secret);
        } finally {
            fclose($handle);
        }
    }

    /** @param resource $handle */
    private function protectWriteAndSync($handle, string $tempFile, string $secret): bool
    {
        if (!$this->isRegularHandle($handle)) {
            return false;
        }
        if ($this->runIo('chmod', fn (): bool => @chmod($tempFile, 0600)) !== true) {
            return false;
        }
        if (!$this->isSafeHandleMode('perms_temp', $handle)) {
            return false;
        }

        return $this->writeFlushAndSync($handle, $secret);
    }

    /** @param resource $handle */
    private function writeFlushAndSync($handle, string $secret): bool
    {
        if ($this->runIo('write', fn () => fwrite($handle, $secret)) !== strlen($secret)) {
            return false;
        }
        if ($this->runIo('flush', fn (): bool => fflush($handle)) !== true) {
            return false;
        }

        return $this->runIo('sync', fn (): bool => function_exists('fsync') ? @fsync($handle) : true) === true;
    }

    /** @return array<string|int, mixed>|null */
    private function inspectPath(string $path): ?array
    {
        clearstatcache(true, $path);
        if (is_link($path)) {
            throw new RuntimeException('Private storage path must not be a symbolic link.');
        }
        $stat = @lstat($path);

        return is_array($stat) ? $stat : null;
    }

    /** @return array<string|int, mixed>|null */
    private function inspectRegularOrAbsent(string $path, string $label): ?array
    {
        $stat = $this->inspectPath($path);
        if ($stat !== null && ($stat['mode'] & self::FILE_TYPE_MASK) !== self::REGULAR_TYPE) {
            throw new RuntimeException("Private storage {$label} path is not a regular file.");
        }

        return $stat;
    }

    /**
     * @param array<string|int, mixed> $expectedStat
     * @return resource
     */
    private function openVerifiedRegularHandle(string $path, string $mode, array $expectedStat, string $op)
    {
        $handle = $this->runIo($op, fn () => @fopen($path, $mode));
        if (!is_resource($handle)) {
            throw new RuntimeException('Cannot open private storage file.');
        }
        $fstat = fstat($handle);
        if (!$this->matchesRegularStat($fstat, $expectedStat)) {
            fclose($handle);
            throw new RuntimeException('Private storage file changed type or identity.');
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
        if ($fstat['ino'] > 0 && ($fstat['ino'] !== $expected['ino'] || $fstat['dev'] !== $expected['dev'])) {
            return false;
        }

        return true;
    }

    private function assertSafeMode(string $op, string $path, bool $isDir): void
    {
        clearstatcache(true, $path);
        $fallback = $isDir ? 0700 : 0600;
        $raw = $this->runIo($op, fn () => PHP_OS_FAMILY === 'Windows' ? $fallback : @fileperms($path));
        if (!is_int($raw) || ($raw & 0777 & ($isDir ? 0077 : 0177)) !== 0) {
            throw new RuntimeException('Private storage path has unsafe permissions.');
        }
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

    private function assertValidSecret(string $secret): string
    {
        if (strlen($secret) !== self::SECRET_HEX_LENGTH || !ctype_xdigit($secret)) {
            throw new RuntimeException('Private storage secret file is malformed.');
        }

        return $secret;
    }

    private function runIo(string $operation, Closure $default): mixed
    {
        return $this->io !== null ? ($this->io)($operation, $default) : $default();
    }
}
