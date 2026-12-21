<?php

declare(strict_types=1);

namespace App\ViewModels;

use App\Enums\Language;
use App\Enums\Page;
use App\Framework\Translator;
use App\Models\BusinessDetails;
use App\Services\Interfaces\IBusinessDetailsService;
use ShivaNav\Navigation;

final class PageViewModelFactory
{
    public function __construct(
        private readonly Translator $translator,
        private readonly IBusinessDetailsService $businessDetails,
        private readonly string $baseUrl,
        private readonly bool $contentApproved,
        private readonly bool $isDevelopment,
        private readonly Navigation $navigation,
    ) {
    }

    public function create(Language $language, Page $page): PageViewModel
    {
        $business = $this->businessDetails->get();
        $other = $language->other();

        return new PageViewModel(
            ...$this->metadata($language, $page),
            language: $language,
            shivaNav: $this->navigation->build($language->value, $page->navigationKey(), $this->languageLinks($language, $page)),
            languageSwitchUrl: $page->path($other),
            otherLanguage: $other,
            business: $business,
            showPreviewNotice: !$this->contentApproved,
            showScreenshotPlaceholders: $this->isDevelopment,
            structuredData: $page === Page::Home ? $this->organisationData($language, $business) : null,
        );
    }

    private function metadata(Language $language, Page $page): array
    {
        $key = 'meta.' . $page->value;
        $indexable = $page->isIndexable();

        return [
            'title' => $this->translator->text($language, $key . '.title'),
            'description' => $this->translator->text($language, $key . '.description'),
            'robots' => $indexable && $this->contentApproved ? 'index,follow' : 'noindex,follow',
            'canonicalUrl' => $indexable ? $this->baseUrl . $page->path($language) : null,
            'alternateUrls' => $indexable ? $this->alternateUrls($page) : [],
        ];
    }

    private function alternateUrls(Page $page): array
    {
        return [
            'nl' => $this->baseUrl . $page->path(Language::Dutch),
            'en' => $this->baseUrl . $page->path(Language::English),
            'x-default' => $this->baseUrl . $page->path(Language::DEFAULT),
        ];
    }

    private function languageLinks(Language $language, Page $page): array
    {
        return [[
            'code' => $language->other()->value,
            'name' => $this->translator->text($language, 'nav.switch'),
            'title' => $this->translator->text($language, 'nav.switch_title'),
            'url' => $page->path($language->other()),
        ]];
    }

    /** schema.org data that tells search engines who the business is (JSON-LD). */
    private function organisationData(Language $language, BusinessDetails $business): string
    {
        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'ProfessionalService',
            'name' => $business->name,
            'url' => $this->baseUrl . Page::Home->path($language),
            'description' => $this->translator->text($language, 'meta.home.description'),
            'logo' => $this->baseUrl . '/assets/img/favicon.svg',
            'areaServed' => 'NL',
        ];
        $data += $this->organisationContact($business);
        $data += $this->organisationAddress($business);
        return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR);
    }

    private function organisationContact(BusinessDetails $business): array
    {
        return array_filter([
            'email' => $business->email,
            'telephone' => $business->phone ? str_replace(' ', '', $business->phone) : null,
            'vatID' => $business->vat,
        ]);
    }

    private function organisationAddress(BusinessDetails $business): array
    {
        if (!$business->address || preg_match('/^(.+),\s*(\d{4}\s?[A-Z]{2})\s+(.+)$/', $business->address, $match) !== 1) {
            return [];
        }

        return ['address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => $match[1],
            'postalCode' => $match[2],
            'addressLocality' => $match[3],
            'addressCountry' => 'NL',
        ]];
    }
}
