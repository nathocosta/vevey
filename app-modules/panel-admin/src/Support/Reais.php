<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Support;

use Brick\Money\Money;
use Illuminate\Support\Number;

/**
 * Money as the staff reads it, wherever it is not a table column: "R$ 12,50".
 */
final class Reais
{
    public static function format(Money $money): string
    {
        return (string) Number::currency($money->getAmount()->toFloat(), 'BRL', 'pt_BR');
    }
}
