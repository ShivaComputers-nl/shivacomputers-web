<?php

declare(strict_types=1);

namespace App\Tests\Feature;

use App\Framework\Application;
use App\Framework\Request;
use App\Framework\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Repair-only homepage: services, steps, trust and a clear contact path. */
final class HomepageArchitectureTest extends TestCase
{
    private function get(string $path): Response
    {
        /** @var Application $application */
        $application = require __DIR__ . '/../../config/bootstrap.php';

        return $application->handle(new Request('GET', $path));
    }

    private function mainContent(string $body): string
    {
        self::assertSame(1, preg_match('#<main\b[^>]*>(.*?)</main>#s', $body, $match));
        return $match[1];
    }

    public static function languages(): array
    {
        return [
            'English' => ['en', 'Computer causing problems?', 'Request computer help'],
            'Dutch' => ['nl', 'Problemen met je computer?', 'Computerhulp aanvragen'],
        ];
    }

    #[DataProvider('languages')]
    public function testOneHeadingAndProminentContactLink(string $language, string $title, string $cta): void
    {
        $body = $this->get('/' . $language)->body;
        self::assertSame(1, substr_count($body, '<h1'));
        self::assertStringContainsString('<h1>' . $title . '</h1>', $body);
        self::assertStringContainsString('class="button button--primary" href="/' . $language . '/contact">' . $cta, $body);
    }

    #[DataProvider('languages')]
    public function testHeroShowsTheSameContactDetailsAsTheContactPage(string $language): void
    {
        $details = $this->contactDetails($this->get('/' . $language)->body);

        self::assertSame($this->contactDetails($this->get('/' . $language . '/contact')->body), $details);
        self::assertStringContainsString('href="mailto:support@shivacomputers.nl"', $details);
        self::assertStringContainsString('href="tel:+31628405019"', $details);
        self::assertStringContainsString('Fagotstraat 74, 1312 LC Almere', $details);
        self::assertStringContainsString('74760378', $details);
    }

    private function contactDetails(string $body): string
    {
        self::assertSame(1, preg_match('#<dl class="contact-details">.*?</dl>#s', $body, $match));
        return $match[0];
    }

    private function supportUrls(string $language): array
    {
        $prefix = '/' . $language;
        return [
            $prefix . '/computer-support/repair-services',
            $prefix . '/computer-support/repair-services#maintenance',
            $prefix . '/computer-support/recovery',
            $prefix . '/remote-support',
        ];
    }

    #[DataProvider('languages')]
    public function testExactlyFourServiceCardsInFixedOrder(string $language): void
    {
        $main = $this->mainContent($this->get('/' . $language)->body);
        preg_match_all('#<a class="info-card info-card--support" href="([^"]+)"#', $main, $cards);
        self::assertSame($this->supportUrls($language), $cards[1]);
        self::assertStringNotContainsString('https://', implode('', $cards[1]));
        self::assertStringNotContainsString('division-card--development', $main);
    }

    #[DataProvider('languages')]
    public function testAllThreeRepairStepsAppearAfterTheServiceLinks(string $language): void
    {
        $main = $this->mainContent($this->get('/' . $language)->body);
        self::assertSame(1, preg_match('#<ol class="steps steps--support">(.*?)</ol>#s', $main, $steps));
        self::assertSame(3, substr_count($steps[1], '<li>'));
        self::assertSame(3, substr_count($steps[1], '<h3>'));
        self::assertLessThan(strpos($main, '<ol class="steps steps--support">'), strpos($main, 'class="info-grid"'));
    }

    #[DataProvider('languages')]
    public function testNoSoftwarePortfolioInfrastructureOrExternalScripts(string $language): void
    {
        $body = $this->get('/' . $language)->body;
        self::assertStringNotContainsString('/software-development', $body);
        self::assertStringNotContainsString('/portfolio', $body);
        self::assertStringNotContainsStringIgnoringCase('infrastructu', $body);
        self::assertStringNotContainsString('<script src', $body);
        self::assertStringContainsString('application/ld+json', $body);
    }

    #[DataProvider('languages')]
    public function testContactInvitationAndFooterRemain(string $language): void
    {
        $body = $this->get('/' . $language)->body;
        $footer = substr($body, (int) strpos($body, '<footer'));
        self::assertStringContainsString('href="/' . $language . '/contact"', $body);
        self::assertStringContainsString('href="/' . $language . '/remote-support"', $footer);
        self::assertStringContainsString('href="/' . $language . '/privacy"', $footer);
    }

    #[DataProvider('languages')]
    public function testEveryHomepageLinkTargetsAnExistingPageOrAnchor(string $language): void
    {
        $main = $this->mainContent($this->get('/' . $language)->body);
        preg_match_all('#href="(/' . $language . '[^"]*)"#', $main, $links);
        self::assertNotEmpty($links[1]);
        foreach (array_unique($links[1]) as $link) {
            $this->assertLinkTarget($link);
        }
    }

    private function assertLinkTarget(string $link): void
    {
        [$path, $fragment] = array_pad(explode('#', $link, 2), 2, null);
        $response = $this->get($path);
        self::assertSame(200, $response->status, $link);
        if ($fragment !== null) {
            self::assertStringContainsString('id="' . $fragment . '"', $response->body);
        }
    }
}
