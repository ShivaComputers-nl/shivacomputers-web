<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Every public page. The value is the fixed path after /{language} (no leading slash) and the
 * middle part of its metadata keys: meta.<value>.title and meta.<value>.description.
 */
enum Page: string
{
    case Home = 'home';
    case About = 'about';
    case Contact = 'contact';
    case Privacy = 'privacy';
    case RemoteSupport = 'remote-support';

    // Computer Repair & Support division
    case Support = 'computer-support';
    case Assist = 'computer-support/assist';
    case Recovery = 'computer-support/recovery';
    case RepairServices = 'computer-support/repair-services';

    case NotFound = 'not-found';

    /** Key of this page in the shared Shiva Computers menu (shiva-nav/menu.php), or null when it is not in the menu. */
    public function navigationKey(): ?string
    {
        return match ($this) {
            self::Home => 'home',
            self::About => 'about',
            self::Contact => 'contact',
            self::RemoteSupport => 'remote',
            self::Support => 'support',
            self::Assist => 'assist-intro',
            self::Recovery => 'recovery-intro',
            self::RepairServices => 'repair-services',
            self::Privacy, self::NotFound => null,
        };
    }

    public function path(Language $language): string
    {
        return '/' . $language->value . match ($this) {
            self::Home, self::NotFound => '',
            default => '/' . $this->value,
        };
    }

    public function template(): string
    {
        return match ($this) {
            self::Home => 'Home/index',
            self::About => 'About/index',
            self::Contact => 'Contact/index',
            self::Privacy => 'Privacy/index',
            self::RemoteSupport => 'RemoteSupport/index',
            self::Support => 'Support/index',
            self::Assist, self::Recovery => 'Support/product',
            self::RepairServices => 'Support/repair-services',
            self::NotFound => 'Errors/not-found',
        };
    }

    public function isIndexable(): bool
    {
        return $this !== self::NotFound;
    }
}
