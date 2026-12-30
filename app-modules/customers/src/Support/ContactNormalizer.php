<?php

declare(strict_types=1);

namespace Vevey\Customers\Support;

use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Exceptions\InvalidContact;
use Vevey\Customers\Exceptions\InvalidCpf;

/**
 * The single place where customer contacts and CPFs are normalized (ADR 7), so a value typed in the panel, in the store
 * or by an import always lands on the same stored form and the search finds it.
 *
 * Phone numbers become E.164. A number without country code is Brazilian: 10 digits (landline) or 11 digits (mobile,
 * starting with 9) after the area code; a leading trunk 0 is dropped. A number typed with "+" and another country code keeps it as typed.
 */
final class ContactNormalizer
{
    private const string BRAZIL_COUNTRY_CODE = '55';

    /**
     * @throws InvalidContact
     */
    public static function phone(string $value): string
    {
        $trimmed = mb_trim($value);
        $digits = preg_replace('/\D/', '', $trimmed) ?? '';

        if (str_starts_with($trimmed, '+') && ! str_starts_with($digits, self::BRAZIL_COUNTRY_CODE)) {
            throw_unless(preg_match('/^[1-9]\d{7,14}$/', $digits) === 1, InvalidContact::class, ContactType::Phone, $value);

            return '+' . $digits;
        }

        $digits = str_starts_with($trimmed, '+') ? $digits : mb_ltrim($digits, '0');

        if (in_array(mb_strlen($digits), [12, 13], true) && str_starts_with($digits, self::BRAZIL_COUNTRY_CODE)) {
            $digits = mb_substr($digits, 2);
        }

        throw_unless(self::isBrazilianNationalNumber($digits), InvalidContact::class, ContactType::Phone, $value);

        return '+' . self::BRAZIL_COUNTRY_CODE . $digits;
    }

    /**
     * @throws InvalidContact
     */
    public static function email(string $value): string
    {
        $email = mb_strtolower(mb_trim($value));

        throw_if(filter_var($email, FILTER_VALIDATE_EMAIL) === false, InvalidContact::class, ContactType::Email, $value);

        return $email;
    }

    /**
     * An Instagram handle in lower case and without the leading "@".
     *
     * @throws InvalidContact
     */
    public static function instagram(string $value): string
    {
        $handle = mb_strtolower(mb_ltrim(mb_trim($value), '@'));

        throw_unless(preg_match('/^[a-z0-9._]{1,30}$/', $handle) === 1, InvalidContact::class, ContactType::Instagram, $value);

        return $handle;
    }

    /**
     * The CPF as its 11 digits, with the check digits verified.
     *
     * @throws InvalidCpf
     */
    public static function cpf(string $value): string
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';

        throw_unless(self::isValidCpf($digits), InvalidCpf::class, $value);

        return $digits;
    }

    /**
     * Every contact a free search term may stand for, normalized: a staff member types a phone, an email or a handle in
     * the same box. Terms that are no valid contact give an empty list.
     *
     * @return list<array{type: ContactType, value: string}>
     */
    public static function candidates(string $term, ?ContactType $type = null): array
    {
        $types = $type instanceof ContactType ? [$type] : ContactType::cases();
        $candidates = [];

        foreach ($types as $candidateType) {
            try {
                $candidates[] = ['type' => $candidateType, 'value' => $candidateType->normalize($term)];
            } catch (InvalidContact) {
                continue;
            }
        }

        return $candidates;
    }

    private static function isBrazilianNationalNumber(string $digits): bool
    {
        return preg_match('/^[1-9][1-9](?:[2-8]\d{7}|9\d{8})$/', $digits) === 1;
    }

    private static function isValidCpf(string $digits): bool
    {
        if (preg_match('/^\d{11}$/', $digits) !== 1 || preg_match('/^(\d)\1{10}$/', $digits) === 1) {
            return false;
        }

        foreach ([9, 10] as $position) {
            $sum = 0;

            for ($index = 0; $index < $position; ++$index) {
                $sum += (int) $digits[$index] * ($position + 1 - $index);
            }

            if ((int) $digits[$position] !== ($sum * 10) % 11 % 10) {
                return false;
            }
        }

        return true;
    }
}
