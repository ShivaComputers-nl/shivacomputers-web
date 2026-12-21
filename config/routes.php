<?php

declare(strict_types=1);

use App\Controllers\AboutController;
use App\Controllers\ContactController;
use App\Controllers\HomeController;
use App\Controllers\PrivacyController;
use App\Controllers\RemoteSupportController;
use App\Controllers\SeoController;
use App\Controllers\SupportController;
use FastRoute\RouteCollector;

$registerSupport = static function (RouteCollector $routes): void {
    $routes->addRoute('GET', '/services', [SupportController::class, 'legacyServices']);
    $routes->addRoute('GET', '/computer-support', [SupportController::class, 'index']);
    $routes->addRoute('GET', '/computer-support/assist', [SupportController::class, 'assist']);
    $routes->addRoute('GET', '/computer-support/recovery', [SupportController::class, 'recovery']);
    $routes->addRoute('GET', '/computer-support/repair-services', [SupportController::class, 'repairServices']);
    $routes->addRoute('GET', '/remote-support', [RemoteSupportController::class, 'index']);
};

$registerPages = static function (RouteCollector $routes) use ($registerSupport): void {
    $routes->addRoute('GET', '', [HomeController::class, 'index']);
    $routes->addRoute('GET', '/about', [AboutController::class, 'index']);
    $routes->addRoute('GET', '/contact', [ContactController::class, 'index']);
    $routes->addRoute('POST', '/contact', [ContactController::class, 'submit']);
    $routes->addRoute('GET', '/privacy', [PrivacyController::class, 'index']);
    $registerSupport($routes);
};

return static function (RouteCollector $routes) use ($registerPages): void {
    $routes->addRoute('GET', '/', [HomeController::class, 'redirectToDefaultLanguage']);
    $routes->addRoute('GET', '/robots.txt', [SeoController::class, 'robots']);
    $routes->addRoute('GET', '/sitemap.xml', [SeoController::class, 'sitemap']);
    $routes->addRoute('GET', '/hulp', [RemoteSupportController::class, 'startDutch']);
    $routes->addRoute('GET', '/help', [RemoteSupportController::class, 'startEnglish']);
    $routes->addGroup('/{language:nl|en}', $registerPages);
};
