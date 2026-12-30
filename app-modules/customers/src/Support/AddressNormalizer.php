<?php

declare(strict_types=1);

namespace Vevey\Customers\Support;

use Vevey\Customers\Enums\BrazilianState;
use Vevey\Customers\Exceptions\InvalidAddress;

/**
 * Normalizes the address fields with a fixed format, so every caller stores the same thing: the zip code as its 8
 * digits and the state as one of the 27 Brazilian UFs (BrazilianState).
 */
final class AddressNormalizer
{
    /**
     * "09015-100" or "09015100" → "09015100".
     *
     * @throws InvalidAddress
     */
    public static function zipCode(string $value): string
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';

        throw_if(mb_strlen($digits) !== 8, InvalidAddress::class, 'zip_code', $value);

        return $digits;
    }

    /**
     * " sp " → BrazilianState::SaoPaulo.
     *
     * @throws InvalidAddress
     */
    public static function state(BrazilianState|string $value): BrazilianState
    {
        if ($value instanceof BrazilianState) {
            return $value;
        }

        return BrazilianState::tryFrom(mb_strtoupper(mb_trim($value)))
            ?? throw new InvalidAddress('state', $value);
    }
}
