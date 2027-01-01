<?php

declare(strict_types=1);

namespace App\Data\Support;

use App\Contracts\Enums\HasLabel;
use App\Contracts\Enums\HasTone;
use App\Enums\Tone;
use BackedEnum;
use Spatie\LaravelData\Data;

/**
 * A value with its name for people: an option of a select, or an enum case shown as a badge.
 */
final class OptionData extends Data
{
    public function __construct(
        public string $value,
        public string $label,
        public Tone $tone = Tone::Neutral,
    ) {}

    public static function fromEnum(BackedEnum&HasLabel $case): self
    {
        return new self((string) $case->value, $case->getLabel(), $case instanceof HasTone ? $case->getTone() : Tone::Neutral);
    }

    /**
     * @param  class-string<BackedEnum&HasLabel>  $enum
     * @return list<self>
     */
    public static function allOf(string $enum): array
    {
        return array_map(self::fromEnum(...), $enum::cases());
    }
}
