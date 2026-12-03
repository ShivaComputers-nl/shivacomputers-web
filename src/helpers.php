<?php

declare(strict_types=1);

/** Escapes text for safe output in HTML content and attributes. */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Chooses the private storage folder. Order: the STORAGE_PATH environment value, then the
 * shared folder of the release layout (<base>/releases/<id>/ uses <base>/shared/storage),
 * then <app root>/storage. Releases therefore never replace the form key or unsent messages.
 */
function storage_path(string $appRoot, string|false $environmentValue): string
{
    if (is_string($environmentValue) && $environmentValue !== '') {
        return $environmentValue;
    }
    $shared = dirname($appRoot, 2) . '/shared/storage';
    if (basename(dirname($appRoot)) === 'releases' && is_dir($shared)) {
        return $shared;
    }

    return $appRoot . '/storage';
}

/** Shows a configured value, or a visible placeholder when it is not set yet. */
function value_or_pending(?string $value, string $placeholder): string
{
    return $value !== null && $value !== ''
        ? e($value)
        : '<span class="pending">[' . e($placeholder) . ']</span>';
}
