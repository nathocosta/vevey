<?php

declare(strict_types=1);

namespace Vevey\Customers\Exceptions;

use InvalidArgumentException;

/**
 * An address field that cannot be normalized: a zip code that is not 8 digits or a state that is no Brazilian UF.
 */
final class InvalidAddress extends InvalidArgumentException
{
    /**
     * @param  'zip_code'|'state'  $field
     */
    public function __construct(public readonly string $field, public readonly string $value)
    {
        parent::__construct(sprintf('"%s" is not a valid %s.', $value, $field));
    }
}
