<?php

declare(strict_types=1);

namespace App\Tests\Feature;

use App\Enums\Language;
use App\Enums\Product;
use App\Framework\Application;
use App\Framework\Container;
use App\Framework\Request;
use App\Framework\Response;
use App\Framework\Router;
use App\Framework\Translator;
use App\Middleware\SecurityHeadersMiddleware;
use App\ViewModels\ProductLinks;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function FastRoute\simpleDispatcher;

/** Repair-only navigation and the three support products. */
final class ProductsTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';

    /** @param array<string, mixed> $overrides */
    private function get(string $path, array $overrides = []): Response
    {
        $config = $overrides + (require self::ROOT . '/config/app.php');
        $container = new Container();
        (require self::ROOT . '/config/services.php')($container, $config, realpath(self::ROOT));
        $application = new Application(
            new Router(simpleDispatcher(require self::ROOT . '/config/routes.php')),
            $container,
            [new SecurityHeadersMiddleware()],
        );

        return $application->handle(new Request('GET', $path));
    }

    /** The desktop menu: everything between the first <nav and its closing tag. */
    private static function navigation(string $body): string
    {
        $start = (int) strpos($body, '<nav');
        return substr($body, $start, (int) strpos($body, '</nav>', $start) - $start);
    }

    /** @param list<string> $needles */
    private static function assertInOrder(array $needles, string $haystack): void
    {
        $last = -1;
        foreach ($needles as $needle) {
            $position = strpos($haystack, $needle);
            self::assertTrue($position !== false, 'Missing: ' . $needle);
            self::assertTrue($position > $last, 'Out of order: ' . $needle);
            $last = (int) $position;
        }
    }

    public static function languages(): array
    {
        return ['English' => ['en'], 'Dutch' => ['nl']];
    }

    #[DataProvider('languages')]
    public function testSharedMenuGroupsEverythingInFourItems(string $language): void
    {
        $menu = self::navigation($this->get('/' . $language)->body);
        self::assertSame(4, substr_count($menu, '<li><a class="snav-link') + substr_count($menu, '<li class="snav-group">'));
        self::assertInOrder($this->menuOrder($language), $menu);
        self::assertSame(5, substr_count($menu, '<li><a href='));
        self::assertStringNotContainsString('https://', $menu);
        self::assertStringNotContainsString('/software-development', $menu);
        self::assertStringNotContainsString('/portfolio', $menu);
        self::assertStringNotContainsStringIgnoringCase('infrastructu', $menu);
    }

    private function menuOrder(string $language): array
    {
        return [
            'href="/' . $language . '"',
            '<summary class="snav-link">' . ($language === 'nl' ? 'Computerondersteuning' : 'Computer Support') . '</summary>',
            'href="/' . $language . '/computer-support"',
            'href="/' . $language . '/computer-support/assist"',
            'href="/' . $language . '/computer-support/recovery"',
            'href="/' . $language . '/remote-support"><strong>Shiva Remote',
            'href="/' . $language . '/computer-support/repair-services"',
            'href="/' . $language . '/about"',
            'href="/' . $language . '/contact"',
        ];
    }

    #[DataProvider('languages')]
    public function testSupportOverviewGroupsThreeProductsAndRepairInOrder(string $language): void
    {
        $body = $this->get('/' . $language . '/computer-support')->body;
        preg_match_all('#<a class="info-card info-card--support" href="([^"]+)"#', $body, $links);
        self::assertSame([
            '/' . $language . '/computer-support/assist',
            '/' . $language . '/computer-support/recovery',
            '/' . $language . '/remote-support',
            '/' . $language . '/computer-support/repair-services',
        ], $links[1]);
    }

    public function testDevelopmentStatusIsShownHonestly(): void
    {
        $body = $this->get('/en/computer-support')->body;
        self::assertSame(2, substr_count($body, '<span class="status-tag">In development</span>'));
        self::assertSame(2, substr_count($body, '<span class="status-tag">On request</span>'));
        self::assertStringNotContainsStringIgnoringCase('guarantee', $body);
        self::assertStringNotContainsStringIgnoringCase('download', $body);
    }

    public static function currentPages(): array
    {
        return [
            'home' => ['/en', 'class="snav-link is-active" href="/en" aria-current="page">Home</a>'],
            'support overview' => ['/nl/computer-support', 'href="/nl/computer-support" aria-current="page"><strong>Overzicht'],
            'assist introduction' => ['/en/computer-support/assist', 'href="/en/computer-support/assist" aria-current="page"><strong>Shiva Assist'],
            'recovery introduction' => ['/en/computer-support/recovery', 'href="/en/computer-support/recovery" aria-current="page"><strong>Shiva Recovery'],
            'repair services' => ['/en/computer-support/repair-services', 'href="/en/computer-support/repair-services" aria-current="page"><strong>Repair services'],
            'remote support' => ['/nl/remote-support', 'href="/nl/remote-support" aria-current="page"><strong>Shiva Remote'],
            'about' => ['/nl/about', 'href="/nl/about" aria-current="page">Over ons</a>'],
            'contact' => ['/en/contact', 'href="/en/contact" aria-current="page">Contact</a>'],
        ];
    }

    #[DataProvider('currentPages')]
    public function testMenuMarksTheCurrentPage(string $path, string $expected): void
    {
        self::assertStringContainsString($expected, self::navigation($this->get($path)->body));
    }

    public function testDropdownOfTheCurrentPageIsHighlighted(): void
    {
        $menu = self::navigation($this->get('/en')->body);
        self::assertStringContainsString('<summary class="snav-link">Computer Support</summary>', $menu);
        $support = self::navigation($this->get('/en/remote-support')->body);
        self::assertStringContainsString('<summary class="snav-link is-active">Computer Support</summary>', $support);
        self::assertStringNotContainsString('Software Development', $support);
    }

    public function testEveryPageMarksAtMostOneLinkAsCurrent(): void
    {
        foreach (['/en', '/en/computer-support/repair-services', '/nl/computer-support/recovery', '/nl/contact', '/en/privacy'] as $path) {
            self::assertLessThanOrEqual(1, substr_count(self::navigation($this->get($path)->body), 'aria-current="page"'), $path);
        }
    }

    public function testLogoLinksToTheHomePage(): void
    {
        self::assertStringContainsString('<a class="snav-brand" href="/nl"', $this->get('/nl/contact')->body);
    }

    public function testPhoneMenuHasEveryLinkAndNeedsNoJavaScript(): void
    {
        $body = $this->get('/nl/about')->body;
        $desktop = self::navigation($body);
        $phone = substr($body, (int) strpos($body, '<details class="snav-mobile">'));
        $phone = substr($phone, 0, (int) strpos($phone, '</details>'));

        self::assertStringContainsString('<summary>Menu</summary>', $phone);
        self::assertSame(substr_count($desktop, 'href='), substr_count($phone, 'href=') - 1, 'Phone menu = desktop links + language');
        self::assertStringNotContainsString('<script', $body);
    }

    public function testLanguageSwitchKeepsThePageAndIsWrittenInTheTargetLanguage(): void
    {
        $body = $this->get('/en/computer-support/recovery')->body;
        self::assertStringContainsString('<a class="snav-lang" href="/nl/computer-support/recovery" hreflang="nl" lang="nl" title="Bekijk deze pagina in het Nederlands">Nederlands</a>', $body);
    }

    public function testSharedStylesheetIsLoadedBeforeTheSiteStylesheet(): void
    {
        self::assertInOrder(['/assets/shiva-nav/shiva-nav.css', '/assets/css/site.css'], $this->get('/en')->body);
    }

    public function testProductSiteAddressesCanBeConfigured(): void
    {
        $sites = ['product_sites' => ['rescue' => 'https://r.example.nl', 'assist' => 'https://a.example.nl/']];
        self::assertStringContainsString('href="https://r.example.nl/en"', $this->get('/en/computer-support/recovery', $sites)->body);
        self::assertStringContainsString('href="https://a.example.nl/en"', $this->get('/en/computer-support/assist', $sites)->body);
    }

    public static function unsafeSiteUrls(): array
    {
        return [
            'plain http' => ['http://rescue.shivacomputers.nl'],
            'with a path' => ['https://rescue.shivacomputers.nl/evil'],
            'with a query' => ['https://rescue.shivacomputers.nl?x=1'],
            'with a fragment' => ['https://rescue.shivacomputers.nl#x'],
            'with credentials' => ['https://user@rescue.shivacomputers.nl'],
            'javascript' => ['javascript:alert(1)'],
            'relative' => ['//evil.example'],
            'empty' => [''],
        ];
    }

    #[DataProvider('unsafeSiteUrls')]
    public function testUnsafeSiteUrlsAreRejected(string $url): void
    {
        self::assertFalse(ProductLinks::isSafeSiteUrl($url));
    }

    public function testLocalHttpIsOnlyAllowedInDevelopment(): void
    {
        self::assertFalse(ProductLinks::isSafeSiteUrl('http://localhost:8082'));
        self::assertTrue(ProductLinks::isSafeSiteUrl('http://localhost:8082', true));
        self::assertTrue(ProductLinks::isSafeSiteUrl('https://rescue.shivacomputers.nl'));
        self::assertTrue(ProductLinks::isSafeSiteUrl('https://rescue.shivacomputers.nl/'));
    }

    public function testAnUnsafeSettingStopsTheSiteInsteadOfLinkingAnywhere(): void
    {
        // The site answers with its normal error page; the bad link never reaches a visitor.
        $response = $this->get('/en', ['product_sites' => ['rescue' => 'http://evil.example', 'assist' => 'https://assist.shivacomputers.nl']]);
        self::assertSame(500, $response->status);
        self::assertStringNotContainsString('evil.example', $response->body);
    }

    public function testEveryProductHasTextInBothLanguages(): void
    {
        foreach (['nl', 'en'] as $language) {
            $texts = require self::ROOT . '/translations/' . $language . '.php';
            foreach (Product::ordered() as $product) {
                foreach (['tag', 'title', 'text', 'link'] as $field) {
                    self::assertArrayHasKey('products.' . $product->value . '.' . $field, $texts);
                }
            }
        }
    }

    public static function introductionPages(): array
    {
        $paths = [Product::Rescue->value => '/computer-support/recovery',
            Product::Assist->value => '/computer-support/assist', Product::RemoteSupport->value => '/remote-support'];
        $cases = [];
        foreach (Product::cases() as $product) {
            foreach (Language::cases() as $language) {
                $cases[] = [$product, $language, '/' . $language->value . $paths[$product->value]];
            }
        }
        return $cases;
    }

    #[DataProvider('introductionPages')]
    public function testEveryProductHasAnExistingLocalIntroduction(Product $product, Language $language, string $path): void
    {
        $sites = ['rescue' => 'https://rescue.shivacomputers.nl', 'assist' => 'https://assist.shivacomputers.nl'];
        $links = new ProductLinks(new Translator(self::ROOT . '/translations'), $sites);
        self::assertSame($path, $links->introductionUrl($product, $language));
        self::assertSame(200, $this->get($path)->status);
    }
}
