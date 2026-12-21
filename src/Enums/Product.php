<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Support products with a local page or an independently hosted product site.
 */
enum Product: string
{
    case Rescue = 'rescue';
    case Assist = 'assist';
    case RemoteSupport = 'remote';

    /** @return list<self> */
    public static function ordered(): array
    {
        return [self::Rescue, self::Assist, self::RemoteSupport];
    }

    /** The page on this website, or null when the product lives on its own subdomain. */
    public function page(): ?Page
    {
        return match ($this) {
            self::RemoteSupport => Page::RemoteSupport,
            self::Rescue, self::Assist => null,
        };
    }

    public function isExternal(): bool
    {
        return $this->page() === null;
    }
}
