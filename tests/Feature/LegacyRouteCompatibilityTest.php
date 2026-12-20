<?php

declare(strict_types=1);

namespace App\Tests\Feature;

use App\Framework\Application;
use App\Framework\Request;
use App\Framework\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Repair-only release: the former general services URL redirects to computer support. */
final class LegacyRouteCompatibilityTest extends TestCase
{
    private function get(string $path): Response
    {
        /** @var Application $application */
        $application = require __DIR__ . '/../../config/bootstrap.php';

        return $application->handle(new Request('GET', $path));
    }

    public static function languages(): array
    {
        return ['en' => ['en'], 'nl' => ['nl']];
    }

    #[DataProvider('languages')]
    public function testServicesRedirectsToCanonicalSupportPage(string $language): void
    {
        $response = $this->get('/' . $language . '/services');
        $target = '/' . $language . '/computer-support';
        self::assertSame(301, $response->status);
        self::assertSame($target, $response->headers['Location']);
        $page = $this->get($target);
        $baseUrl = (require __DIR__ . '/../../config/app.php')['base_url'];
        self::assertSame(200, $page->status);
        self::assertStringContainsString('rel="canonical" href="' . $baseUrl . $target . '"', $page->body);
    }

    #[DataProvider('languages')]
    public function testServicesTargetKeepsTheRemoteSupportLink(string $language): void
    {
        $body = $this->get('/' . $language . '/computer-support')->body;

        self::assertStringContainsString('href="/' . $language . '/remote-support"', $body);
        self::assertStringNotContainsString('href="/' . $language . '/software-development"', $body);
    }

    public function testDeploySmokeCheckPathsStillAnswer(): void
    {
        foreach (['/en', '/nl', '/en/computer-support', '/en/remote-support', '/en/contact'] as $path) {
            self::assertSame(200, $this->get($path)->status, $path);
        }
    }

    public static function retiredPages(): array
    {
        $paths = [];
        $suffixes = ['/portfolio', '/software-development', '/software-development/websites',
            '/software-development/web-applications', '/software-development/custom-software', '/software-development/automation'];
        foreach (['en', 'nl'] as $language) {
            foreach ($suffixes as $suffix) {
                $paths[] = ['/' . $language . $suffix];
            }
        }
        return $paths;
    }

    #[DataProvider('retiredPages')]
    public function testRetiredSoftwarePagesRemainLocalNotFoundUntilTargetsAreConfirmed(string $path): void
    {
        $response = $this->get($path);
        self::assertSame(404, $response->status);
        self::assertArrayNotHasKey('Location', $response->headers);
        self::assertStringContainsString('noindex', $response->body);
        self::assertStringNotContainsString('rel="canonical"', $response->body);
    }

    public function testHelpShortcutsAreUnchanged(): void
    {
        foreach (['/help' => '/en/remote-support', '/hulp' => '/nl/remote-support'] as $path => $target) {
            $response = $this->get($path);
            self::assertSame(302, $response->status);
            self::assertSame($target, $response->headers['Location']);
            self::assertSame('no-store', $response->headers['Cache-Control']);
        }
    }

    public function testRootStillRedirectsToEnglish(): void
    {
        $response = $this->get('/');

        self::assertSame(302, $response->status);
        self::assertSame('/en', $response->headers['Location']);
    }
}
