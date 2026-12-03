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
        @chmod($this->tempDir, 0700);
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
                (!is_link($path) && is_dir($path)) ? $this->removeDirectory($path) : @unlink($path);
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
        $files = glob($this->tempDir . '/unsent/*.txt') ?: [];
        self::assertCount(1, $files);
        self::assertStringContainsString('stored in private fallback', $logs[0]);
        self::assertStringNotContainsString('Synthetic secret body text', $logs[0]);
        if (PHP_OS_FAMILY !== 'Windows') {
            self::assertSame(0700, fileperms($this->tempDir . '/unsent') & 0777);
            self::assertSame(0600, fileperms($files[0]) & 0777);
        }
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

    public function testFileMailerWriteSyncAndPermissionFailuresFailClosed(): void
    {
        foreach (['write', 'sync', 'chmod', 'chmod_dir'] as $faultOp) {
            $dir = $this->tempDir . '/unsent-' . $faultOp;
            $mailer = (new FileMailer($dir, $this->formatter))->withHooks(
                io: static fn (string $op, \Closure $fn): mixed => $op === $faultOp ? ($op === 'write' ? 4 : false) : $fn(),
                logger: static function (string $m): void {},
            );
            self::assertSame(IMailer::FAILED, $mailer->send($this->sampleMessage()));
            self::assertSame([], glob($dir . '/*') ?: []);
        }
    }

    public function testFileMailerRejectsUnsafeDirectoryTypesAndPermissions(): void
    {
        $notDir = $this->tempDir . '/regular-not-dir';
        file_put_contents($notDir, 'x');
        $logger = static function (string $m): void {};
        self::assertSame(IMailer::FAILED, (new FileMailer($notDir, $this->formatter))->withHooks(logger: $logger)->send($this->sampleMessage()));

        $dir = $this->tempDir . '/unsent-perms';
        mkdir($dir, 0700, true);
        @chmod($dir, PHP_OS_FAMILY === 'Windows' ? 0700 : 0755);
        $mailer = (new FileMailer($dir, $this->formatter))->withHooks(
            io: PHP_OS_FAMILY === 'Windows' ? static fn (string $op, \Closure $fn): mixed => $op === 'perms_dir' ? 0755 : $fn() : null,
            logger: $logger,
        );
        self::assertSame(IMailer::FAILED, $mailer->send($this->sampleMessage()));
    }

    public function testFileMailerRestrictsTempPermissionsBeforeWritingCustomerData(): void
    {
        $dir = $this->tempDir . '/unsent-order';
        mkdir($dir, 0700, true);
        @chmod($dir, 0700);
        $ops = [];
        $chmodFail = (new FileMailer($dir, $this->formatter))->withHooks(
            io: static function (string $op, \Closure $fn) use (&$ops): mixed {
                $ops[] = $op;
                return $op === 'chmod' ? false : $fn();
            },
            logger: static function (string $m): void {},
        );

        self::assertSame(IMailer::FAILED, $chmodFail->send($this->sampleMessage()));
        self::assertContains('chmod', $ops);
        self::assertNotContains('write', $ops);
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
            @chmod($storage->path('app.key'), 0600);
            self::assertTrue($this->secretThrows($storage));
        }
    }

    public function testStorageRejectsPathTraversalAndUnsafeFilesystemObjects(): void
    {
        $storage = new Storage($this->tempDir . '/private-obj');
        self::assertTrue($this->pathThrows($storage, '../escape.key'));
        self::assertTrue($this->pathThrows($storage, '/etc/passwd'));

        $dirAsKey = $this->tempDir . '/dir-as-key';
        mkdir($dirAsKey . '/app.key', 0700, true);
        @chmod($dirAsKey, 0700);
        self::assertTrue($this->secretThrows(new Storage($dirAsKey)));

        if (PHP_OS_FAMILY !== 'Windows') {
            $this->assertStorageDanglingSymlinksRejected();
        }
    }

    public function testStorageNativePosixPermissionsAndStableLockAcrossRetries(): void
    {
        $dir = $this->tempDir . '/private-perms';
        $storage = new Storage($dir);
        $secret = $storage->secret();
        if (PHP_OS_FAMILY === 'Windows') {
            $this->assertStorageHookPermissionFailures($storage);

            return;
        }
        $this->assertStorageNativePosixEnforcement($dir, $storage, $secret);
    }

    public function testStorageRestrictsTempBeforeWritingAndRetriesSafelyAfterFailure(): void
    {
        $dir = $this->tempDir . '/secret-retry';
        $ops = [];
        $chmodFail = (new Storage($dir))->withHooks(static function (string $op, \Closure $fn) use (&$ops): mixed {
            $ops[] = $op;
            return $op === 'chmod' ? false : $fn();
        });
        self::assertTrue($this->secretThrows($chmodFail));
        self::assertContains('chmod', $ops);
        self::assertNotContains('write', $ops);
        self::assertFileDoesNotExist($dir . '/app.key');

        self::assertSame(64, strlen((new Storage($dir))->secret()));
    }

    public function testStorageSecretInterruptedWriteOrPermissionFailureLeavesNoKeyFile(): void
    {
        foreach (['write', 'flush', 'sync', 'chmod', 'rename', 'chmod_lock'] as $faultOp) {
            $dir = $this->tempDir . '/secret-' . $faultOp;
            $storage = (new Storage($dir))->withHooks(
                static fn (string $op, \Closure $fn): mixed => $op === $faultOp ? ($op === 'write' ? 4 : false) : $fn(),
            );
            self::assertTrue($this->secretThrows($storage));
            self::assertFileDoesNotExist($dir . '/app.key');
            self::assertSame([], glob($dir . '/.app.key*.tmp') ?: []);
        }
    }

    public function testStorageSecretConcurrentInitializationUnderBarrierProducesOneKey(): void
    {
        $dir = $this->tempDir . '/concurrent-secret';
        $secrets = $this->runBarrierSecretWorkers($dir, 6);

        self::assertCount(6, $secrets);
        self::assertCount(1, array_unique($secrets));
        self::assertSame(64, strlen($secrets[0]));
        self::assertTrue(ctype_xdigit($secrets[0]));
        if (PHP_OS_FAMILY !== 'Windows') {
            self::assertSame(0700, fileperms($dir) & 0777);
            self::assertSame(0600, fileperms($dir . '/app.key') & 0777);
            self::assertSame(0600, fileperms($dir . '/app.key.lock') & 0777);
        }
    }

    private function assertStorageNativePosixEnforcement(string $dir, Storage $storage, string $expected): void
    {
        $lock = $dir . '/app.key.lock';
        $key = $dir . '/app.key';
        self::assertSame(0700, fileperms($dir) & 0777);
        self::assertSame(0600, fileperms($lock) & 0777);
        self::assertSame(0600, fileperms($key) & 0777);
        $inode = fileinode($lock);

        chmod($lock, 0644);
        self::assertTrue($this->secretThrows($storage));
        self::assertTrue($this->secretThrows($storage));
        self::assertSame($inode, fileinode($lock));

        chmod($lock, 0600);
        $this->assertStorageUnsafeKeyAndDirRejectedNatively($dir, $key, $storage, $expected);
    }

    private function assertStorageUnsafeKeyAndDirRejectedNatively(string $dir, string $key, Storage $storage, string $expected): void
    {
        chmod($key, 0644);
        self::assertTrue($this->secretThrows($storage));
        chmod($key, 0600);

        chmod($dir, 0755);
        self::assertTrue($this->secretThrows($storage));
        chmod($dir, 0700);
        self::assertSame($expected, $storage->secret());
    }

    private function assertStorageHookPermissionFailures(Storage $storage): void
    {
        foreach ([['perms_dir', 0755], ['perms_lock', 0644], ['perms_secret', 0644]] as [$op, $mode]) {
            $faulty = $storage->withHooks(static fn (string $k, \Closure $fn): mixed => $k === $op ? $mode : $fn());
            self::assertTrue($this->secretThrows($faulty));
        }
    }

    private function assertStorageDanglingSymlinksRejected(): void
    {
        $neverTarget = $this->tempDir . '/never-secret-target';
        $danglingDir = $this->tempDir . '/dangling-storage-dir';
        symlink($neverTarget, $danglingDir);
        self::assertTrue($this->secretThrows(new Storage($danglingDir)));

        $validDir = $this->tempDir . '/valid-for-dangling-key';
        mkdir($validDir, 0700, true);
        @chmod($validDir, 0700);
        symlink($neverTarget, $validDir . '/app.key');
        self::assertTrue($this->secretThrows(new Storage($validDir)));
        self::assertFileDoesNotExist($neverTarget);
    }

    private function pathThrows(Storage $storage, string $name): bool
    {
        try {
            $storage->path($name);

            return false;
        } catch (RuntimeException) {
            return true;
        }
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
    private function runBarrierSecretWorkers(string $dir, int $workers): array
    {
        $barrier = $this->tempDir . '/secret-go.barrier';
        $script = $this->tempDir . '/secret-worker.php';
        $autoload = var_export(dirname(__DIR__, 2) . '/vendor/autoload.php', true);
        file_put_contents($script, sprintf('<?php require %s; while (!file_exists(%s)) { usleep(1000); } echo (new App\\Framework\\Storage(%s))->secret();', $autoload, var_export($barrier, true), var_export($dir, true)));
        $procs = $this->spawnSecretWorkers($script, $workers);
        file_put_contents($barrier, 'go');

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
