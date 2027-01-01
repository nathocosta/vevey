<?php

declare(strict_types=1);

namespace Vevey\Catalog\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Vevey\Catalog\Models\Product;

/**
 * How a typed text finds products on Postgres (ADR 9), in two steps: every word as typed, or a synonym, in the name or the
 * description; and only when that finds nothing, words that look like the ones typed. The second step has no index to help
 * it, and mixed with the first it would put "prato" among the answers to "prata".
 */
final readonly class ProductSearch
{
    /**
     * From 0 to 1. "brigaderio" is 0.64 like "brigadeiro", "metalisado" 0.57 like "metalizado"; "sapato" is 0.29 like "prato".
     */
    private const float ALIKE = 0.5;

    /** Shorter words look like too many others. */
    private const int ALIKE_MIN_LENGTH = 4;

    /** As `catalog_search_text()` leaves them. */
    private const array CONNECTING_WORDS = ['a', 'o', 'e', 'de', 'da', 'do', 'em', 'na', 'no', 'com', 'para', 'pra', 'por'];

    /**
     * @param  Builder<Product>  $query
     */
    public static function apply(Builder $query, string $term): void
    {
        $plain = self::plain($term);

        // Quotes and a minus are the operators of full text: "bolo de chocolate", bolo -morango.
        if (preg_match('/"\S.*"|(^|\s)-\w/u', $term) === 1) {
            self::orByCode($query, $term, static fn (Builder $match) => $match
                ->whereRaw("search_vector @@ websearch_to_tsquery('simple', ?)", [$plain]));

            return;
        }

        $words = self::words($plain);
        $asTyped = static fn (Builder $match) => self::everyWord($match, $words, self::contains(...));
        $found = (clone $query)->tap(static fn (Builder $try) => self::orByCode($try, $term, $asTyped))->exists();

        self::orByCode($query, $term, $found ? $asTyped : static fn (Builder $match) => self::everyWord($match, $words, self::looksLike(...)));
    }

    /**
     * @param  Builder<Product>  $query
     */
    public static function closestFirst(Builder $query, string $term): void
    {
        $query->orderByRaw('word_similarity(?, search_name) desc', [self::plain($term)]);
    }

    private static function plain(string $term): string
    {
        return (string) DB::scalar('select catalog_search_text(?)', [$term]);
    }

    /**
     * @return list<string>
     */
    private static function words(string $plain): array
    {
        $words = array_values(array_filter(
            array_map(static fn (string $word): string => trim($word, '.,;:!?()"\''), preg_split('/\s+/u', $plain) ?: []),
            static fn (string $word): bool => $word !== '',
        ));
        $meaningful = array_values(array_diff($words, self::CONNECTING_WORDS));

        return $meaningful === [] ? $words : $meaningful;
    }

    /**
     * The SKU and the barcode are found whole, whatever the rest of the search is.
     *
     * @param  Builder<Product>  $query
     * @param  callable(Builder<Product>): mixed  $byText
     */
    private static function orByCode(Builder $query, string $term, callable $byText): void
    {
        $query->where(static fn (Builder $match) => $match
            ->whereIn('sku', array_unique([$term, mb_strtoupper($term)]))
            ->orWhere('barcode', $term)
            ->orWhere(static fn (Builder $text) => $byText($text)));
    }

    /**
     * @param  Builder<Product>  $query
     * @param  list<string>  $words
     * @param  callable(Builder<Product>, string): void  $matches
     */
    private static function everyWord(Builder $query, array $words, callable $matches): void
    {
        // Only punctuation was typed: nothing is called that.
        if ($words === []) {
            $query->whereRaw('false');
        }

        foreach ($words as $word) {
            $query->where(static function (Builder $any) use ($word, $matches): void {
                foreach (SearchSynonyms::of($word) as $synonym) {
                    $matches($any, $synonym);
                }
            });
        }
    }

    /**
     * @param  Builder<Product>  $query
     */
    private static function contains(Builder $query, string $word): void
    {
        $query
            ->orWhereRaw('search_name like ?', ['%' . addcslashes($word, '%_\\') . '%'])
            ->orWhereRaw("search_vector @@ plainto_tsquery('simple', ?)", [$word]);
    }

    /**
     * @param  Builder<Product>  $query
     */
    private static function looksLike(Builder $query, string $word): void
    {
        self::contains($query, $word);

        if (mb_strlen($word) >= self::ALIKE_MIN_LENGTH) {
            $query->orWhereRaw('word_similarity(?, search_name) >= ?', [$word, self::ALIKE]);
        }
    }
}
