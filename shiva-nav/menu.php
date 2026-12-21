<?php

declare(strict_types=1);

return [
    'labels' => [
        'navigation' => ['en' => 'Main menu', 'nl' => 'Hoofdmenu'],
        'menu' => ['en' => 'Menu', 'nl' => 'Menu'],
        'home' => ['en' => 'Shiva Computers home page', 'nl' => 'Startpagina Shiva Computers'],
        'languages' => ['en' => 'Language', 'nl' => 'Taal'],
    ],
    'items' => [
        [
            'key' => 'home',
            'site' => 'main',
            'path' => '',
            'label' => ['en' => 'Home', 'nl' => 'Home'],
        ],
        [
            'key' => 'repair-services',
            'site' => 'main',
            'path' => '/computer-support/repair-services',
            'label' => ['en' => 'Repair Services', 'nl' => 'Reparaties'],
        ],
        [
            'key' => 'remote',
            'site' => 'main',
            'path' => '/remote-support',
            'label' => ['en' => 'Remote Help', 'nl' => 'Hulp op afstand'],
        ],
        [
            'key' => 'tools',
            'label' => ['en' => 'Tools', 'nl' => 'Tools'],
            'legacy' => ['services', 'rescue', 'assist'],
            'children' => [
                [
                    'key' => 'assist-intro',
                    'site' => 'main',
                    'path' => '/computer-support/assist',
                    'label' => ['en' => 'Shiva Assist', 'nl' => 'Shiva Assist'],
                    'description' => ['en' => 'Windows diagnostics during repairs', 'nl' => 'Windows-diagnose bij reparaties'],
                ],
                [
                    'key' => 'recovery-intro',
                    'site' => 'main',
                    'path' => '/computer-support/recovery',
                    'label' => ['en' => 'Shiva Recovery', 'nl' => 'Shiva Recovery'],
                    'description' => ['en' => 'Data recovery & Shiva Rescue OS', 'nl' => 'Gegevensherstel en Shiva Rescue OS'],
                ],
                [
                    'key' => 'support',
                    'site' => 'main',
                    'path' => '/computer-support',
                    'label' => ['en' => 'Overview', 'nl' => 'Overzicht'],
                    'description' => ['en' => 'All computer repair & support', 'nl' => 'Alle computerreparatie en ondersteuning'],
                ],
            ],
        ],
        [
            'key' => 'about',
            'site' => 'main',
            'path' => '/about',
            'label' => ['en' => 'About', 'nl' => 'Over ons'],
        ],
        [
            'key' => 'contact',
            'site' => 'main',
            'path' => '/contact',
            'label' => ['en' => 'Contact', 'nl' => 'Contact'],
        ],
    ],
];
