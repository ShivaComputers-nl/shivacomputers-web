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

    public function testExclusiveLockFailureFailsClosedWithoutMutatingFile(): void
    {
        $file = $this->tempDir . '/rl.json';
        $logs = [];
        $limiter = (new FileRateLimiter($file, $this->secret))->withHooks(
            io: static fn (string $op, \Closure $fn): mixed => $op === 'lock' ? false : $fn(),
            logger: static function (string $m) use (&$logs): void { $logs[] = $m; },
        );

        self::assertSame(IRateLimiter::UNAVAILABLE, $limiter->attempt('198.51.100.15'));
        self::assertSame('', (string) file_get_contents($file));
        self::assertStringContainsString('lock_failed', $logs[0]);
    }

    public function testCorruptJsonAndReadFailureFailClosedWithoutResettingState(): void
    {
        $file = $this->tempDir . '/corrupt.json';
        file_put_contents($file, '{not-valid-json');
        $logs = [];
        $limiter = (new FileRateLimiter($file, $this->secret))
            ->withHooks(logger: static function (string $m) use (&$logs): void { $logs[] = $m; });

        self::assertSame(IRateLimiter::UNAVAILABLE, $limiter->attempt('198.51.100.16'));
        self::assertSame('{not-valid-json', (string) file_get_contents($file));
        self::assertStringContainsString('corrupt_json', $logs[0]);
    }

    public function testShortWriteAndFlushFailuresReturnUnavailable(): void
    {
        $file = $this->tempDir . '/write.json';
        $shortWrite = (new FileRateLimiter($file, $this->secret))->withHooks(
            io: static fn (string $op, \Closure $fn): mixed => $op === 'write' ? 2 : $fn(),
            logger: static function (string $m): void {},
        );
        $flushFail = (new FileRateLimiter($this->tempDir . '/flush.json', $this->secret))->withHooks(
            io: static fn (string $op, \Closure $fn): mixed => $op === 'flush' ? false : $fn(),
            logger: static function (string $m): void {},
        );

        self::assertSame(IRateLimiter::UNAVAILABLE, $shortWrite->attempt('198.51.100.17'));
        self::assertSame(IRateLimiter::UNAVAILABLE, $flushFail->attempt('198.51.100.17'));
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
