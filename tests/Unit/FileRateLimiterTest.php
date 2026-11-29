<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Services\FileRateLimiter;
use App\Services\Interfaces\IRateLimiter;
use PHPUnit\Framework\TestCase;

final class FileRateLimiterTest extends TestCase
{
    private string $tempDir;
    private string $secret;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/sc-rl-' . bin2hex(random_bytes(6));
        mkdir($this->tempDir, 0700, true);
        @chmod($this->tempDir, 0700);
        $this->secret = bin2hex(random_bytes(32));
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

    public function testThresholdAllowsFiveAttemptsAndBlocksSixth(): void
    {
        $limiter = (new FileRateLimiter($this->tempDir . '/rl.json', $this->secret, 5, 3600))
            ->withHooks(clock: static fn (): int => 10_000);

        for ($i = 0; $i < 5; $i++) {
            self::assertSame(IRateLimiter::ALLOWED, $limiter->attempt('198.51.100.10'));
        }
        self::assertSame(IRateLimiter::LIMITED, $limiter->attempt('198.51.100.10'));
    }

    public function testVisitorsAreIsolatedAndNoRawIpIsPersisted(): void
    {
        $file = $this->tempDir . '/rl.json';
        $limiter = (new FileRateLimiter($file, $this->secret, 2, 3600))->withHooks(clock: static fn (): int => 10_000);

        self::assertSame(IRateLimiter::ALLOWED, $limiter->attempt('198.51.100.11'));
        self::assertSame(IRateLimiter::ALLOWED, $limiter->attempt('198.51.100.11'));
        self::assertSame(IRateLimiter::LIMITED, $limiter->attempt('198.51.100.11'));
        self::assertSame(IRateLimiter::ALLOWED, $limiter->attempt('198.51.100.12'));
        self::assertStringNotContainsString('198.51.100', (string) file_get_contents($file));
    }

    public function testExpiredEntriesRestoreQuotaAtExactWindowBoundary(): void
    {
        $now = 20_000;
        $limiter = (new FileRateLimiter($this->tempDir . '/rl.json', $this->secret, 1, 3600))
            ->withHooks(clock: static function () use (&$now): int { return $now; });

        self::assertSame(IRateLimiter::ALLOWED, $limiter->attempt('198.51.100.13'));
        $now = 23_599;
        self::assertSame(IRateLimiter::LIMITED, $limiter->attempt('198.51.100.13'));
        $now = 23_600;
        self::assertSame(IRateLimiter::ALLOWED, $limiter->attempt('198.51.100.13'));
    }

    public function testOpenFailureFailsClosedWithoutLoggingVisitorIp(): void
    {
        $logs = [];
        $limiter = (new FileRateLimiter($this->tempDir . '/missing-dir/rl.json', $this->secret))
            ->withHooks(logger: static function (string $m) use (&$logs): void { $logs[] = $m; });

        self::assertSame(IRateLimiter::UNAVAILABLE, $limiter->attempt('198.51.100.14'));
        self::assertCount(1, $logs);
        self::assertStringNotContainsString('198.51.100.14', $logs[0]);
    }

    public function testExclusiveLockFailureFailsClosedWithoutCreatingOrMutatingState(): void
    {
        $file = $this->tempDir . '/rl.json';
        $logs = [];
        $limiter = (new FileRateLimiter($file, $this->secret))->withHooks(
            io: static fn (string $op, \Closure $fn): mixed => $op === 'lock' ? false : $fn(),
            logger: static function (string $m) use (&$logs): void { $logs[] = $m; },
        );

        self::assertSame(IRateLimiter::UNAVAILABLE, $limiter->attempt('198.51.100.15'));
        self::assertFileDoesNotExist($file);
        self::assertStringContainsString('lock_failed', $logs[0]);
    }

    public function testExistingEmptyAndCorruptFilesFailClosedWithoutResettingState(): void
    {
        $emptyFile = $this->tempDir . '/empty.json';
        $corruptFile = $this->tempDir . '/corrupt.json';
        file_put_contents($emptyFile, '');
        file_put_contents($corruptFile, '{not-valid-json');
        $logs = [];
        $logger = static function (string $m) use (&$logs): void { $logs[] = $m; };

        self::assertSame(IRateLimiter::UNAVAILABLE, (new FileRateLimiter($emptyFile, $this->secret))->withHooks(logger: $logger)->attempt('198.51.100.16'));
        self::assertSame(IRateLimiter::UNAVAILABLE, (new FileRateLimiter($corruptFile, $this->secret))->withHooks(logger: $logger)->attempt('198.51.100.16'));
        self::assertSame('{not-valid-json', (string) file_get_contents($corruptFile));
        self::assertStringContainsString('empty_existing_file', $logs[0]);
        self::assertStringContainsString('corrupt_json', $logs[1]);
    }

    public function testInterruptedPersistencePreservesCommittedQuotaForSubsequentRequests(): void
    {
        $file = $this->tempDir . '/crash-safe.json';
        $base = (new FileRateLimiter($file, $this->secret, 2, 3600))->withHooks(clock: static fn (): int => 30_000);
        self::assertSame(IRateLimiter::ALLOWED, $base->attempt('198.51.100.17'));
        $committedBefore = (string) file_get_contents($file);

        foreach (['write', 'flush', 'sync', 'chmod', 'rename'] as $faultOp) {
            $faulty = $this->limiterWithFault($file, $faultOp, 30_000);
            self::assertSame(IRateLimiter::UNAVAILABLE, $faulty->attempt('198.51.100.17'));
            self::assertSame($committedBefore, (string) file_get_contents($file));
        }

        self::assertSame([], glob($this->tempDir . '/.ratelimit-*.tmp') ?: []);
        self::assertSame(IRateLimiter::ALLOWED, $base->attempt('198.51.100.17'));
        self::assertSame(IRateLimiter::LIMITED, $base->attempt('198.51.100.17'));
    }

    public function testUnsafeExistingDirectoryLockAndStatePermissionsFailClosed(): void
    {
        $file = $this->tempDir . '/perm-check.json';
        self::assertSame(IRateLimiter::ALLOWED, (new FileRateLimiter($file, $this->secret))->attempt('198.51.100.18'));
        $checks = [['perms_dir', 0755], ['perms_lock', 0644], ['perms_file', 0644]];

        foreach ($checks as [$op, $unsafeMode]) {
            $limiter = (new FileRateLimiter($file, $this->secret))->withHooks(
                io: static fn (string $k, \Closure $fn): mixed => $k === $op ? $unsafeMode : $fn(),
                logger: static function (string $m): void {},
            );
            self::assertSame(IRateLimiter::UNAVAILABLE, $limiter->attempt('198.51.100.18'));
        }
    }

    public function testLockChmodFailureCleansLockAndRetryStillEnforcesPermissions(): void
    {
        $file = $this->tempDir . '/retry.json';
        $failing = (new FileRateLimiter($file, $this->secret))->withHooks(
            io: static fn (string $op, \Closure $fn): mixed => $op === 'chmod_lock' ? false : $fn(),
            logger: static function (string $m): void {},
        );
        self::assertSame(IRateLimiter::UNAVAILABLE, $failing->attempt('198.51.100.19'));
        self::assertFileDoesNotExist($file . '.lock');

        file_put_contents($file . '.lock', '');
        $unsafeRetry = (new FileRateLimiter($file, $this->secret))->withHooks(
            io: static fn (string $op, \Closure $fn): mixed => $op === 'perms_lock' ? 0644 : $fn(),
            logger: static function (string $m): void {},
        );
        self::assertSame(IRateLimiter::UNAVAILABLE, $unsafeRetry->attempt('198.51.100.19'));
    }

    public function testTempFilePermissionsAreRestrictedBeforeWritingQuotaPayload(): void
    {
        $ops = [];
        $limiter = (new FileRateLimiter($this->tempDir . '/order.json', $this->secret))->withHooks(
            io: static function (string $op, \Closure $fn) use (&$ops): mixed {
                $ops[] = $op;
                return $op === 'chmod' ? false : $fn();
            },
            logger: static function (string $m): void {},
        );

        self::assertSame(IRateLimiter::UNAVAILABLE, $limiter->attempt('198.51.100.20'));
        self::assertContains('chmod', $ops);
        self::assertNotContains('write', $ops);
    }

    public function testParallelProcessesNeverExceedConfiguredQuota(): void
    {
        $file = $this->tempDir . '/parallel.json';
        $outcomes = $this->runParallelAttempts($file, 8);
        $decoded = json_decode((string) file_get_contents($file), true, 16, JSON_THROW_ON_ERROR);

        self::assertSame(5, count(array_keys($outcomes, IRateLimiter::ALLOWED, true)));
        self::assertSame(3, count(array_keys($outcomes, IRateLimiter::LIMITED, true)));
        self::assertSame(0, count(array_keys($outcomes, IRateLimiter::UNAVAILABLE, true)));
        self::assertCount(5, array_values($decoded)[0]);
    }

    private function limiterWithFault(string $file, string $faultOp, int $now): FileRateLimiter
    {
        return (new FileRateLimiter($file, $this->secret, 2, 3600))->withHooks(
            clock: static fn (): int => $now,
            io: static fn (string $op, \Closure $fn): mixed => $op === $faultOp ? ($op === 'write' ? 2 : false) : $fn(),
            logger: static function (string $m): void {},
        );
    }

    /** @return list<string> */
    private function runParallelAttempts(string $file, int $workers): array
    {
        $script = $this->writeWorkerScript($file);
        $procs = $this->spawnWorkers($script, $workers);

        return $this->collectWorkerOutputs($procs);
    }

    private function writeWorkerScript(string $file): string
    {
        $script = $this->tempDir . '/worker.php';
        $autoload = var_export(dirname(__DIR__, 2) . '/vendor/autoload.php', true);
        $code = sprintf(
            "<?php require %s; echo (new App\\Services\\FileRateLimiter(%s, %s, 5, 3600))->attempt('198.51.100.99');",
            $autoload,
            var_export($file, true),
            var_export($this->secret, true),
        );
        file_put_contents($script, $code);

        return $script;
    }

    /** @return list<array{0: resource, 1: array<int, resource>}> */
    private function spawnWorkers(string $script, int $workers): array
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
    private function collectWorkerOutputs(array $procs): array
    {
        $outcomes = [];
        foreach ($procs as [$proc, $pipes]) {
            $outcomes[] = trim((string) stream_get_contents($pipes[1]));
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($proc);
        }

        return $outcomes;
    }
}
