<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use PHPUnit\Framework\TestCase;

/** The release layout keeps private storage outside every release folder. */
final class StoragePathTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        $this->base = sys_get_temp_dir() . '/sc-storage-path-' . bin2hex(random_bytes(6));
        mkdir($this->base . '/releases/abc123', 0700, true);
    }

    protected function tearDown(): void
    {
        foreach (['/shared/storage', '/shared', '/releases/abc123', '/releases', ''] as $folder) {
            @rmdir($this->base . $folder);
        }
    }

    public function testEnvironmentValueWins(): void
    {
        mkdir($this->base . '/shared/storage', 0700, true);

        self::assertSame('/custom/storage', storage_path($this->base . '/releases/abc123', '/custom/storage'));
    }

    public function testReleaseUsesSharedStorageWhenItExists(): void
    {
        mkdir($this->base . '/shared/storage', 0700, true);

        $resolved = storage_path($this->base . '/releases/abc123', false);

        self::assertSame($this->base . '/shared/storage', $resolved);
    }

    public function testReleaseFallsBackWithoutSharedStorage(): void
    {
        $resolved = storage_path($this->base . '/releases/abc123', false);

        self::assertSame($this->base . '/releases/abc123/storage', $resolved);
    }

    public function testClassicLayoutKeepsItsOwnStorage(): void
    {
        mkdir($this->base . '/shared/storage', 0700, true);
        mkdir($this->base . '/site', 0700);

        self::assertSame($this->base . '/site/storage', storage_path($this->base . '/site', ''));
        rmdir($this->base . '/site');
    }

    public function testRootHtaccessDeniesEverythingOutsidePublic(): void
    {
        $rules = (string) file_get_contents(dirname(__DIR__, 2) . '/.htaccess');

        self::assertStringContainsString('RewriteEngine On', $rules);
        self::assertMatchesRegularExpression('/^RewriteRule \^ - \[F\]$/m', $rules);
    }
}
