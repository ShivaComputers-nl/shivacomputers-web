<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Enums\Language;
use App\Framework\Storage;
use App\Models\ContactMessage;
use App\Services\FileMailer;
use App\Services\Interfaces\IMailer;
use App\Services\MailFormatter;
use App\Services\NativeMailer;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MailPersistenceTest extends TestCase
{
    private string $tempDir;
    private MailFormatter $formatter;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/sc-mail-' . bin2hex(random_bytes(6));
        mkdir($this->tempDir, 0700, true);
        $this->formatter = new MailFormatter('website@shivacomputers.nl', 'Shiva Computers website');
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry !== '.' && $entry !== '..') {
                $path = $dir . '/' . $entry;
                is_dir($path) ? $this->removeDirectory($path) : @unlink($path);
            }
        }
        @rmdir($dir);
    }

    private function sampleMessage(): ContactMessage
    {
        return new ContactMessage('Jan de Vries', 'jan@example.com', '+31 6 12345678', 'Synthetic secret body text.', Language::English);
    }

    public function testTransportAcceptanceIsDistinctFromFallbackStorage(): void
    {
        $fallback = new FileMailer($this->tempDir . '/unsent', $this->formatter, isFallback: true);
        $mailer = new NativeMailer('owner@example.test', $this->formatter, $fallback, static fn (): bool => true);

        self::assertSame(IMailer::ACCEPTED_BY_TRANSPORT, $mailer->send($this->sampleMessage()));
        self::assertDirectoryDoesNotExist($this->tempDir . '/unsent');
    }

    public function testPrimaryTransportFailureStoresVerifiedFallbackAndLogsTruthfully(): void
    {
        $logs = [];
        $fallback = new FileMailer($this->tempDir . '/unsent', $this->formatter, isFallback: true);
        $mailer = (new NativeMailer('owner@example.test', $this->formatter, $fallback, static fn (): bool => false))
            ->withLogger(static function (string $m) use (&$logs): void { $logs[] = $m; });

        self::assertSame(IMailer::STORED_FALLBACK, $mailer->send($this->sampleMessage()));
        self::assertCount(1, glob($this->tempDir . '/unsent/*.txt') ?: []);
        self::assertStringContainsString('stored in private fallback', $logs[0]);
        self::assertStringNotContainsString('Synthetic secret body text', $logs[0]);
    }

    public function testBothTransportAndFallbackFailureReturnsFailedWithoutFalseStoredLog(): void
    {
        $logs = [];
        $failingFallback = (new FileMailer($this->tempDir . '/unsent', $this->formatter, isFallback: true))->withHooks(
            io: static fn (string $op, \Closure $fn): mixed => $op === 'write' ? 1 : $fn(),
            logger: static function (string $m): void {},
        );
        $mailer = (new NativeMailer('owner@example.test', $this->formatter, $failingFallback, static fn (): bool => false))
            ->withLogger(static function (string $m) use (&$logs): void { $logs[] = $m; });

        self::assertSame(IMailer::FAILED, $mailer->send($this->sampleMessage()));
        self::assertCount(0, glob($this->tempDir . '/unsent/*') ?: []);
        self::assertStringContainsString('fallback storage failed', $logs[0]);
    }

    public function testAmbiguousTransportExceptionReturnsUncertainWithoutDuplicateFallback(): void
    {
        $logs = [];
        $fallback = new FileMailer($this->tempDir . '/unsent', $this->formatter, isFallback: true);
        $mailer = (new NativeMailer('owner@example.test', $this->formatter, $fallback, static function (): bool {
            throw new RuntimeException('ambiguous MTA timeout');
        }))->withLogger(static function (string $m) use (&$logs): void { $logs[] = $m; });

        self::assertSame(IMailer::UNCERTAIN, $mailer->send($this->sampleMessage()));
        self::assertDirectoryDoesNotExist($this->tempDir . '/unsent');
        self::assertStringContainsString('uncertain', $logs[0]);
    }

    public function testFileMailerShortWriteCleansUpTempFileAndLeavesNoPartialMessage(): void
    {
        $logs = [];
        $mailer = (new FileMailer($this->tempDir . '/unsent', $this->formatter))->withHooks(
            io: static fn (string $op, \Closure $fn): mixed => $op === 'write' ? 4 : $fn(),
            logger: static function (string $m) use (&$logs): void { $logs[] = $m; },
        );

        self::assertSame(IMailer::FAILED, $mailer->send($this->sampleMessage()));
        self::assertSame([], array_diff(scandir($this->tempDir . '/unsent') ?: [], ['.', '..']));
        self::assertStringContainsString('write_failed', $logs[0]);
    }

    public function testStorageSecretCreatesValidHexKeyOnceAndRejectsMalformedKey(): void
    {
        $storage = new Storage($this->tempDir . '/private');
        $first = $storage->secret();

        self::assertSame(64, strlen($first));
        self::assertTrue(ctype_xdigit($first));
        self::assertSame($first, $storage->secret());

        file_put_contents($storage->path('app.key'), 'corrupt-short-key');
        $this->expectException(RuntimeException::class);
        $storage->secret();
    }
}
