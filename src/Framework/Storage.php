<?php

declare(strict_types=1);

namespace App\Framework;

use RuntimeException;

/**
 * The private storage folder next to public/. Deployments never overwrite or delete it,
 * so it keeps the secret key, rate-limit data and any message that could not be emailed.
 */
final class Storage
{
    private const SECRET_HEX_LENGTH = 64;
    private const MAX_SECRET_BYTES = 128;

    public function __construct(private readonly string $directory)
    {
    }

    public function path(string $name): string
    {
        $this->ensureDirectory();

        return $this->directory . '/' . $name;
    }

    /** The secret used to sign form tokens and hash IP addresses, created atomically once. */
    public function secret(): string
    {
        $file = $this->path('app.key');
        $handle = @fopen($file, 'c+');
        if ($handle === false) {
            throw new RuntimeException('Cannot open private storage secret file.');
        }

        try {
            return $this->loadOrCreateLockedSecret($handle, $file);
        } finally {
            @flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function ensureDirectory(): void
    {
        if (is_dir($this->directory)) {
            return;
        }
        if (!@mkdir($this->directory, 0700, true) && !is_dir($this->directory)) {
            throw new RuntimeException("Cannot create storage folder {$this->directory}.");
        }
    }

    /** @param resource $handle */
    private function loadOrCreateLockedSecret($handle, string $file): string
    {
        if (!flock($handle, LOCK_EX)) {
            throw new RuntimeException('Cannot lock private storage secret file.');
        }

        $raw = stream_get_contents($handle, self::MAX_SECRET_BYTES);
        if ($raw === false) {
            throw new RuntimeException('Cannot read private storage secret file.');
        }

        $trimmed = trim($raw);
        if ($trimmed === '') {
            return $this->writeNewLockedSecret($handle, $file);
        }

        return $this->assertValidSecret($trimmed);
    }

    /** @param resource $handle */
    private function writeNewLockedSecret($handle, string $file): string
    {
        $secret = bin2hex(random_bytes(32));
        if (!rewind($handle) || !ftruncate($handle, 0)) {
            throw new RuntimeException('Cannot prepare private storage secret file.');
        }

        $written = fwrite($handle, $secret);
        if ($written !== strlen($secret) || !fflush($handle)) {
            throw new RuntimeException('Cannot persist private storage secret file.');
        }
        @chmod($file, 0600);

        return $secret;
    }

    private function assertValidSecret(string $secret): string
    {
        if (strlen($secret) !== self::SECRET_HEX_LENGTH || !ctype_xdigit($secret)) {
            throw new RuntimeException('Private storage secret file is malformed.');
        }

        return $secret;
    }
}
