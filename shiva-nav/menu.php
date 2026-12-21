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
            'key' => 'computer-support',
            'label' => ['en' => 'Computer Support', 'nl' => 'Computerondersteuning'],
            'legacy' => ['services', 'rescue', 'assist'],
            'children' => [
                [
                    'key' => 'support',
                    'site' => 'main',
                    'path' => '/computer-support',
                    'label' => ['en' => 'Overview', 'nl' => 'Overzicht'],
                    'description' => ['en' => 'Computer Repair & Support', 'nl' => 'Computerreparatie en ondersteuning'],
                ],
                [
                    'key' => 'assist-intro',
                    'site' => 'main',
                    'path' => '/computer-support/assist',
                    'label' => ['en' => 'Shiva Assist', 'nl' => 'Shiva Assist'],
                    'description' => ['en' => 'Windows diagnostics, in development', 'nl' => 'Windows-diagnose, in ontwikkeling'],
                ],
                [
                    'key' => 'recovery-intro',
                    'site' => 'main',
                    'path' => '/computer-support/recovery',
                    'label' => ['en' => 'Shiva Recovery', 'nl' => 'Shiva Recovery'],
                    'description' => ['en' => 'Including Shiva Rescue OS, in development', 'nl' => 'Met Shiva Rescue OS, in ontwikkeling'],
                ],
                [
                    'key' => 'remote',
                    'site' => 'main',
                    'path' => '/remote-support',
                    'label' => ['en' => 'Shiva Remote', 'nl' => 'Shiva Remote'],
                    'description' => ['en' => 'Remote help with your consent', 'nl' => 'Hulp op afstand met uw toestemming'],
                ],
                [
                    'key' => 'repair-services',
                    'site' => 'main',
                    'path' => '/computer-support/repair-services',
                    'label' => ['en' => 'Repair services', 'nl' => 'Reparatiediensten'],
                    'description' => ['en' => 'Diagnosis, maintenance and next steps', 'nl' => 'Diagnose, onderhoud en vervolgstappen'],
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
