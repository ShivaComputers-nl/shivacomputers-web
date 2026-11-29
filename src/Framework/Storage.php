<?php

declare(strict_types=1);

namespace App\Framework;

use Closure;
use RuntimeException;

/**
 * The private storage folder next to public/. Deployments never overwrite or delete it,
 * so it keeps the secret key, rate-limit data and any message that could not be emailed.
 */
final class Storage
{
    private const SECRET_HEX_LENGTH = 64;
    private const MAX_SECRET_BYTES = 128;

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
        $this->ensureDirectory();

        return $this->directory . '/' . $name;
    }

    /** The secret used to sign form tokens and hash IP addresses, initialized atomically once. */
    public function secret(): string
    {
        $file = $this->path('app.key');
        $lockHandle = $this->openLockHandle($file . '.lock');

        try {
            return $this->loadOrInitializeLockedSecret($lockHandle, $file);
        } finally {
            @flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    private function ensureDirectory(): void
    {
        clearstatcache(true, $this->directory);
        if (is_link($this->directory)) {
            throw new RuntimeException('Private storage directory must not be a symlink.');
        }
        if (is_dir($this->directory)) {
            $this->assertSafeMode('perms_dir', $this->directory, true);

            return;
        }
        $this->createPrivateDirectory();
    }

    private function createPrivateDirectory(): void
    {
        if (file_exists($this->directory)) {
            throw new RuntimeException('Private storage path is not a directory.');
        }
        $created = $this->runIo('mkdir', fn (): bool => @mkdir($this->directory, 0700, true));
        if ($created !== true && !is_dir($this->directory)) {
            throw new RuntimeException("Cannot create storage folder {$this->directory}.");
        }
        if (is_link($this->directory) || $this->runIo('chmod_dir', fn (): bool => @chmod($this->directory, 0700)) !== true) {
            throw new RuntimeException('Cannot protect private storage directory.');
        }
        $this->assertSafeMode('perms_dir', $this->directory, true);
    }

    /** @return resource */
    private function openLockHandle(string $lockFile)
    {
        $this->assertRegularIfExists($lockFile, 'secret lock');
        $existed = file_exists($lockFile);
        $handle = $this->runIo('lock_open', fn () => @fopen($lockFile, 'c+'));
        if (!is_resource($handle)) {
            throw new RuntimeException('Cannot open private storage secret lock file.');
        }
        if (!$existed && $this->runIo('chmod_lock', fn (): bool => @chmod($lockFile, 0600)) !== true) {
            fclose($handle);
            @unlink($lockFile);
            throw new RuntimeException('Cannot set permissions on private storage secret lock file.');
        }

        return $handle;
    }

    /** @param resource $lockHandle */
    private function loadOrInitializeLockedSecret($lockHandle, string $file): string
    {
        if ($this->runIo('lock', fn (): bool => flock($lockHandle, LOCK_EX)) !== true) {
            throw new RuntimeException('Cannot lock private storage secret file.');
        }
        $this->assertSafeMode('perms_lock', $file . '.lock', false);

        clearstatcache(true, $file);
        if (file_exists($file)) {
            return $this->readExistingSecret($file);
        }

        return $this->createSecretAtomically($file);
    }

    private function readExistingSecret(string $file): string
    {
        if (is_link($file) || !is_file($file)) {
            throw new RuntimeException('Private storage secret path is not a regular file.');
        }
        $this->assertSafeMode('perms_secret', $file, false);
        $raw = $this->runIo('read', fn () => @file_get_contents($file, false, null, 0, self::MAX_SECRET_BYTES));
        if (!is_string($raw)) {
            throw new RuntimeException('Cannot read private storage secret file.');
        }

        return $this->assertValidSecret(trim($raw));
    }

    private function createSecretAtomically(string $file): string
    {
        $secret = bin2hex(random_bytes(32));
        $tempFile = sprintf('%s/.app.key-%s.tmp', $this->directory, bin2hex(random_bytes(8)));
        if (!$this->writeVerifiedTempSecret($tempFile, $secret)) {
            @unlink($tempFile);
            throw new RuntimeException('Cannot persist private storage secret file.');
        }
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
        if ($this->runIo('chmod', fn (): bool => @chmod($tempFile, 0600)) !== true) {
            return false;
        }
        if (!$this->isSafeMode('perms_temp', $tempFile, false)) {
            return false;
        }
        if ($this->runIo('write', fn () => fwrite($handle, $secret)) !== strlen($secret)) {
            return false;
        }

        return $this->flushAndSync($handle);
    }

    /** @param resource $handle */
    private function flushAndSync($handle): bool
    {
        if ($this->runIo('flush', fn (): bool => fflush($handle)) !== true) {
            return false;
        }

        return $this->runIo('sync', fn (): bool => function_exists('fsync') ? @fsync($handle) : true) === true;
    }

    private function assertRegularIfExists(string $path, string $label): void
    {
        clearstatcache(true, $path);
        if (is_link($path) || (file_exists($path) && !is_file($path))) {
            throw new RuntimeException("Private storage {$label} path is not a regular file.");
        }
    }

    private function assertSafeMode(string $op, string $path, bool $isDir): void
    {
        if (!$this->isSafeMode($op, $path, $isDir)) {
            throw new RuntimeException('Private storage path has unsafe permissions.');
        }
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
