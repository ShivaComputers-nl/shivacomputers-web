<?php

declare(strict_types=1);

return [
    'name' => 'Shiva Computers',
    // Canonical and hreflang URLs use this value, never the request's Host header.
    'base_url' => rtrim(getenv('APP_URL') ?: 'https://shivacomputers.nl', '/'),
    // 'development' shows errors and screenshot placeholders. Production must keep the default.
    'env' => getenv('APP_ENV') ?: 'production',
    // Legacy indexing toggle: defaults to true to preserve existing SEO/indexing behavior, and can be
    // overridden with CONTENT_APPROVED=false for non-indexed previews. This boolean is NOT owner approval
    // of redesigned SC-WEB-RELEASE-001 public copy; see 'redesign_content_approval' and docs/CONTENT-APPROVAL.md.
    'content_approved' => filter_var(getenv('CONTENT_APPROVED') ?: 'true', FILTER_VALIDATE_BOOLEAN),
    'redesign_content_approval' => [
        'status' => 'pending_owner_approval',
        'approved_commit' => null,
        'register' => 'docs/CONTENT-APPROVAL.md',
    ],
    // Remote support portal (separate app on the VPS). Leave null until the portal passes its
    // production gate: the page then asks visitors to call, and /hulp and /help open that page.
    // Example: 'https://remote.shivacomputers.nl'. The REMOTE_SUPPORT_URL environment variable overrides it.
    'remote_support_url' => getenv('REMOTE_SUPPORT_URL') ?: null,
    // Private folder for the form's secret key, rate limits and unsent messages. Never inside public/.
    // In the release layout this resolves to <base>/shared/storage; see storage_path() and
    // docs/PRODUCTION-RELEASE-RUNBOOK.md.
    'storage' => storage_path(dirname(__DIR__), getenv('STORAGE_PATH')),
    // Contact form email. 'mail' sends with PHP mail() on STRATO; 'file' only saves messages in storage.
    'mail' => [
        'transport' => getenv('MAIL_TRANSPORT') ?: ((getenv('APP_ENV') ?: 'production') === 'development' ? 'file' : 'mail'),
        // Preserve the VPS contact-recipient override without changing the existing default.
        'to' => getenv('MAIL_TO') ?: 'Shiva.almere@gmail.com',
        'from' => 'website@shivacomputers.nl',
        'from_name' => 'Shiva Computers website',
    ],
    // Product sites on their own subdomain, linked from the main menu and the home page.
    // Only https addresses without a path are accepted. Override locally with the environment variables.
    'product_sites' => [
        'rescue' => getenv('RESCUE_SITE_URL') ?: 'https://rescue.shivacomputers.nl',
        'assist' => getenv('ASSIST_SITE_URL') ?: 'https://assist.shivacomputers.nl',
    ],
    'contact' => [
        'email' => 'support@shivacomputers.nl',
        'phone' => '+31 6 28405019',
        'address' => 'Fagotstraat 74, 1312 LC Almere',
        'kvk' => '74760378',
        'vat' => 'NL002498444B35',
    ],
];
