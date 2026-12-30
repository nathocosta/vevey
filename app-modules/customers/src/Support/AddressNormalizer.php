<?php

declare(strict_types=1);

namespace Vevey\Customers\Support;

use Vevey\Customers\Exceptions\InvalidAddress;

/**
 * Normalizes the address fields with a fixed format, so every caller stores the same thing: the zip code as its 8
 * digits and the state as one of the 27 Brazilian UFs in upper case.
 */
final class AddressNormalizer
{
    /**
     * The 27 Brazilian UFs (26 states and the Federal District).
     */
    public const array STATES = [
        'AC', 'AL', 'AM', 'AP', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MG', 'MS', 'MT', 'PA',
        'PB', 'PE', 'PI', 'PR', 'RJ', 'RN', 'RO', 'RR', 'RS', 'SC', 'SE', 'SP', 'TO',
    ];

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
     * " sp " → "SP".
     *
     * @throws InvalidAddress
     */
    public static function state(string $value): string
    {
        $state = mb_strtoupper(mb_trim($value));

        throw_unless(in_array($state, self::STATES, true), InvalidAddress::class, 'state', $value);

        return $state;
    }
}
