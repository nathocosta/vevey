<?php

declare(strict_types=1);

namespace App\Support;

use App\Exceptions\TextIsBlank;
use App\Exceptions\TextIsTooLong;

/**
 * The texts an action writes, trimmed and checked whoever calls it: a screen, a command or another action (ADR 11).
 */
final class DomainText
{
    public const int MAX = 255;

    /**
     * @throws TextIsBlank|TextIsTooLong
     */
    public static function required(string $field, string $value, int $max = self::MAX): string
    {
        return self::optional($field, $value, $max) ?? throw new TextIsBlank($field);
    }

    /**
     * @throws TextIsTooLong
     */
    public static function optional(string $field, ?string $value, int $max = self::MAX): ?string
    {
        $text = mb_trim($value ?? '');
        throw_if(mb_strlen($text) > $max, TextIsTooLong::class, $field, $max);

        return $text === '' ? null : $text;
    }
}
