<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ContactMessage;
use App\Services\Interfaces\IMailer;
use Closure;

/**
 * Persists messages atomically to private storage using verified writes, permission checks and rename.
 * Used as the primary local development transport and as a durable fallback when mail() fails.
 */
final class FileMailer implements IMailer
{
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
        if (is_dir($this->directory)) {
            return true;
        }
        $created = $this->runIo('mkdir', fn (): bool => @mkdir($this->directory, 0700, true));
        if ($created !== true && !is_dir($this->directory)) {
            return false;
        }

        return $this->runIo('chmod_dir', fn (): bool => @chmod($this->directory, 0700)) === true;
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
        $tempFile = sprintf('%s/.tmp-%s', $this->directory, bin2hex(random_bytes(8)));
        if (!$this->writeVerifiedTempFile($tempFile, $payload)) {
            @unlink($tempFile);

            return false;
        }
        if ($this->runIo('rename', fn (): bool => @rename($tempFile, $target)) !== true) {
            @unlink($tempFile);
            $this->logFailure('rename_failed');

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
            return $this->writeAndFlushHandle($handle, $tempFile, $payload);
        } finally {
            fclose($handle);
        }
    }

    /** @param resource $handle */
    private function writeAndFlushHandle($handle, string $tempFile, string $payload): bool
    {
        if ($this->runIo('write', fn () => fwrite($handle, $payload)) !== strlen($payload)) {
            $this->logFailure('write_failed');

            return false;
        }
        if ($this->runIo('flush', fn (): bool => fflush($handle)) !== true) {
            $this->logFailure('flush_failed');

            return false;
        }
        if ($this->runIo('chmod', fn (): bool => @chmod($tempFile, 0600)) !== true) {
            $this->logFailure('chmod_failed');

            return false;
        }

        return true;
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
