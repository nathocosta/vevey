<?php

declare(strict_types=1);

namespace Vevey\Catalog\Support;

/**
 * Words customers use for the same thing. One group per line, each word as `catalog_search_text()` leaves it: lower case, no
 * accents, singular. Only for words that look nothing alike; typing mistakes and plurals are found without it.
 */
final class SearchSynonyms
{
    private const array GROUPS = [
        ['balao', 'bexiga'],
        ['metalizado', 'foil'],
        ['prato', 'pratinho'],
        ['copo', 'copinho'],
        ['brigadeiro', 'docinho'],
    ];

    /**
     * @return list<string> the word itself first
     */
    public static function of(string $word): array
    {
        foreach (self::GROUPS as $group) {
            if (in_array($word, $group, true)) {
                return [$word, ...array_values(array_diff($group, [$word]))];
            }
        }

        return [$word];
    }
}
