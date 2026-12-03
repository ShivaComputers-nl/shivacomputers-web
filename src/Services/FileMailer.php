<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ContactMessage;
use App\Services\Interfaces\IMailer;
use Closure;

/**
 * Persists messages to private storage with strict directory/object validation, pre-write
 * permission enforcement, verified writes, fsync where supported, and atomic rename for
 * process-crash consistency (without claiming system-crash or power-loss durability).
 */
final class FileMailer implements IMailer
{
    private const FILE_TYPE_MASK = 0170000;
    private const DIR_TYPE = 0040000;
    private const REGULAR_TYPE = 0100000;

    private ?Closure $io = null;
    private ?Closure $logger = null;

    public function __construct(
        private readonly string $directory,
        private readonly MailFormatter $formatter,
        private readonly bool $isFallback = false,
    ) {
    }

    public function withHooks(?Closure $io = null, ?Closure $logger = null): self
    {
        $clone = clone $this;
        $clone->io = $io;
        $clone->logger = $logger;

        return $clone;
    }

    public function send(ContactMessage $message): string
    {
        if (!$this->ensureDirectory()) {
            $this->logFailure('directory_unavailable');

            return self::FAILED;
        }

        $target = $this->buildTargetPath();
        if (!$this->writeAtomically($target, $this->formatPayload($message))) {
            return self::FAILED;
        }

        return $this->isFallback ? self::STORED_FALLBACK : self::ACCEPTED_BY_TRANSPORT;
    }

    private function ensureDirectory(): bool
    {
        $stat = $this->inspectPath($this->directory);
        if ($stat === false) {
            return false;
        }
        if ($stat === null) {
            return $this->createPrivateDirectory();
        }
        if (($stat['mode'] & self::FILE_TYPE_MASK) !== self::DIR_TYPE) {
            return false;
        }

        return $this->isSafeDirMode($this->directory);
    }

    private function createPrivateDirectory(): bool
    {
        $created = $this->runIo('mkdir', fn (): bool => @mkdir($this->directory, 0700, true));
        if ($created !== true && !is_dir($this->directory)) {
            return false;
        }
        $stat = $this->inspectPath($this->directory);
        if (!is_array($stat) || ($stat['mode'] & self::FILE_TYPE_MASK) !== self::DIR_TYPE) {
            return false;
        }
        if ($this->runIo('chmod_dir', fn (): bool => @chmod($this->directory, 0700)) !== true) {
            return false;
        }

        return $this->isSafeDirMode($this->directory);
    }

    private function buildTargetPath(): string
    {
        return sprintf('%s/%s-%s.txt', $this->directory, gmdate('Ymd-His'), bin2hex(random_bytes(8)));
    }

    private function formatPayload(ContactMessage $message): string
    {
        $headers = '';
        foreach ($this->formatter->headers($message) as $name => $value) {
            $headers .= "{$name}: {$value}\r\n";
        }

        return $headers . 'Subject: ' . $this->formatter->subject($message) . "\r\n\r\n" . $this->formatter->body($message);
    }

    private function writeAtomically(string $target, string $payload): bool
    {
        if ($this->inspectPath($target) !== null) {
            $this->logFailure('target_exists_or_unsafe');

            return false;
        }
        $tempFile = sprintf('%s/.tmp-%s', $this->directory, bin2hex(random_bytes(8)));
        if (!$this->writeVerifiedTempFile($tempFile, $payload)) {
            @unlink($tempFile);

            return false;
        }

        return $this->commitAndVerifyTarget($tempFile, $target);
    }

    private function commitAndVerifyTarget(string $tempFile, string $target): bool
    {
        if ($this->runIo('rename', fn (): bool => @rename($tempFile, $target)) !== true) {
            @unlink($tempFile);
            $this->logFailure('rename_failed');

            return false;
        }
        $stat = $this->inspectPath($target);
        if (!is_array($stat) || ($stat['mode'] & self::FILE_TYPE_MASK) !== self::REGULAR_TYPE) {
            $this->logFailure('invalid_persisted_target');

            return false;
        }

        return true;
    }

    private function writeVerifiedTempFile(string $tempFile, string $payload): bool
    {
        $handle = $this->runIo('open', fn () => @fopen($tempFile, 'xb'));
        if (!is_resource($handle)) {
            $this->logFailure('open_failed');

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

    /** @param resource $handle */
    private function isRegularHandle($handle): bool
    {
        $fstat = fstat($handle);

        return is_array($fstat) && ($fstat['mode'] & self::FILE_TYPE_MASK) === self::REGULAR_TYPE;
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

    private function runIo(string $operation, Closure $default): mixed
    {
        return $this->io !== null ? ($this->io)($operation, $default) : $default();
    }

    private function logFailure(string $reason): void
    {
        $entry = 'Contact form file storage failed: ' . $reason;
        if ($this->logger !== null) {
            ($this->logger)($entry);

            return;
        }
        error_log($entry);
    }
}
