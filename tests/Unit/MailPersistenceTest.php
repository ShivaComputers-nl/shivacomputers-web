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

    public function testFileMailerWriteAndChmodFailuresCleanUpTempFileAndFailClosed(): void
    {
        $logs = [];
        foreach (['write', 'chmod', 'chmod_dir'] as $faultOp) {
            $dir = $this->tempDir . '/unsent-' . $faultOp;
            $mailer = (new FileMailer($dir, $this->formatter))->withHooks(
                io: static fn (string $op, \Closure $fn): mixed => $op === $faultOp ? ($op === 'write' ? 4 : false) : $fn(),
                logger: static function (string $m) use (&$logs): void { $logs[] = $m; },
            );
            self::assertSame(IMailer::FAILED, $mailer->send($this->sampleMessage()));
            self::assertSame([], glob($dir . '/*') ?: []);
        }

        self::assertStringContainsString('write_failed', $logs[0]);
        self::assertStringContainsString('chmod_failed', $logs[1]);
        self::assertStringContainsString('directory_unavailable', $logs[2]);
    }

    public function testStorageSecretCreatesValidHexKeyOnceAndRejectsEmptyOrMalformedExistingKey(): void
    {
        $storage = new Storage($this->tempDir . '/private');
        $first = $storage->secret();

        self::assertSame(64, strlen($first));
        self::assertTrue(ctype_xdigit($first));
        self::assertSame($first, $storage->secret());

        foreach (['', 'corrupt-short-key', str_repeat('z', 64)] as $bad) {
            file_put_contents($storage->path('app.key'), $bad);
            self::assertTrue($this->secretThrows($storage));
        }
    }

    public function testStorageSecretInterruptedWriteOrPermissionFailureLeavesNoKeyFile(): void
    {
        foreach (['write', 'flush', 'chmod', 'rename', 'chmod_lock'] as $faultOp) {
            $dir = $this->tempDir . '/secret-' . $faultOp;
            $storage = (new Storage($dir))->withHooks(
                static fn (string $op, \Closure $fn): mixed => $op === $faultOp ? ($op === 'write' ? 4 : false) : $fn(),
            );
            self::assertTrue($this->secretThrows($storage));
            self::assertFileDoesNotExist($dir . '/app.key');
            self::assertSame([], glob($dir . '/.app.key-*.tmp') ?: []);
        }
    }

    public function testStorageSecretConcurrentInitializationProducesOneConsistentKey(): void
    {
        $dir = $this->tempDir . '/concurrent-secret';
        $secrets = $this->runParallelSecretWorkers($dir, 6);

        self::assertCount(6, $secrets);
        self::assertCount(1, array_unique($secrets));
        self::assertSame(64, strlen($secrets[0]));
        self::assertTrue(ctype_xdigit($secrets[0]));
    }

    private function secretThrows(Storage $storage): bool
    {
        try {
            $storage->secret();

            return false;
        } catch (RuntimeException) {
            return true;
        }
    }

    /** @return list<string> */
    private function runParallelSecretWorkers(string $dir, int $workers): array
    {
        $script = $this->tempDir . '/secret-worker.php';
        $autoload = var_export(dirname(__DIR__, 2) . '/vendor/autoload.php', true);
        file_put_contents($script, sprintf('<?php require %s; echo (new App\\Framework\\Storage(%s))->secret();', $autoload, var_export($dir, true)));
        $procs = $this->spawnSecretWorkers($script, $workers);

        return $this->collectSecretOutputs($procs);
    }

    /** @return list<array{0: resource, 1: array<int, resource>}> */
    private function spawnSecretWorkers(string $script, int $workers): array
    {
        $procs = [];
        for ($i = 0; $i < $workers; $i++) {
            $pipes = [];
            $proc = proc_open([PHP_BINARY, $script], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            self::assertIsResource($proc);
            $procs[] = [$proc, $pipes];
        }

        return $procs;
    }

    /**
     * @param list<array{0: resource, 1: array<int, resource>}> $procs
     * @return list<string>
     */
    private function collectSecretOutputs(array $procs): array
    {
        $secrets = [];
        foreach ($procs as [$proc, $pipes]) {
            $secrets[] = trim((string) stream_get_contents($pipes[1]));
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($proc);
        }

        return $secrets;
    }
}
