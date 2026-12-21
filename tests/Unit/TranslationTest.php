<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class TranslationTest extends TestCase
{
    public function testDutchAndEnglishHaveTheSameKeys(): void
    {
        $dutch = array_keys(require __DIR__ . '/../../translations/nl.php');
        $english = array_keys(require __DIR__ . '/../../translations/en.php');

        sort($dutch);
        sort($english);

        self::assertSame($dutch, $english);
    }

    /** Same keys is not enough: lists must have the same length and the same fields per item (P05). */
    public function testDutchAndEnglishValuesHaveTheSameShape(): void
    {
        $dutch = require __DIR__ . '/../../translations/nl.php';
        $english = require __DIR__ . '/../../translations/en.php';

        foreach ($english as $key => $value) {
            self::assertSame($this->translationShape($value), $this->translationShape($dutch[$key]), $key);
        }
    }

    private function translationShape(mixed $value): mixed
    {
        if (!is_array($value)) {
            return gettype($value);
        }
        $result = [];
        foreach ($value as $key => $item) {
            $result[$key] = $this->translationShape($item);
        }
        ksort($result);
        return $result;
    }

    public function testNoTextIsEmptyOrLeftUntranslatedOnNewPages(): void
    {
        $dutch = require __DIR__ . '/../../translations/nl.php';
        $english = require __DIR__ . '/../../translations/en.php';
        $same = ['Shiva Assist', 'Shiva Recovery', 'Shiva Remote', 'Status', 'Contact', 'Home'];

        foreach ($english as $key => $value) {
            if (is_string($value)) {
                self::assertNotSame('', trim($value), $key);
                if (preg_match('/^(division|support|home\.(title|lead|service|support|products))/', $key) === 1
                    && !in_array($value, $same, true) && !str_ends_with($key, '.title') ) {
                    self::assertNotSame($value, $dutch[$key], 'Untranslated: ' . $key);
                }
            }
        }
    }

    public function testRemovedSoftwareAndPortfolioTranslationKeysAreAbsent(): void
    {
        foreach (['nl', 'en'] as $language) {
            $texts = require __DIR__ . '/../../translations/' . $language . '.php';
            $legacy = preg_grep('/^(meta\.(services|portfolio|software-development)|portfolio\.|development\.|division\.development|home\.(development|portfolio|projects)|products\.software|nav\.portfolio|services\.)/', array_keys($texts));
            self::assertSame([], $legacy, $language . ' contains retired translation keys');
        }
    }
}
