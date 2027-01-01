<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * What a state means, from harmless to alarming. The screen decides which color each one is.
 */
enum Tone: string
{
    case Neutral = 'neutral';
    case Info = 'info';
    case Primary = 'primary';
    case Success = 'success';
    case Warning = 'warning';
    case Danger = 'danger';

    public function isNeutral(): bool
    {
        return $this === self::Neutral;
    }

    public function isInfo(): bool
    {
        return $this === self::Info;
    }

    public function isPrimary(): bool
    {
        return $this === self::Primary;
    }

    public function isSuccess(): bool
    {
        return $this === self::Success;
    }

    public function isWarning(): bool
    {
        return $this === self::Warning;
    }

    public function isDanger(): bool
    {
        return $this === self::Danger;
    }
}
