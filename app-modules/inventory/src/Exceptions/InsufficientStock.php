<?php

declare(strict_types=1);

namespace Vevey\Inventory\Exceptions;

use DomainException;
use Vevey\Inventory\DTOs\StockShortageData;

/**
 * The site and WhatsApp never sell beyond what is available (ADR 5): the whole reservation is refused.
 */
final class InsufficientStock extends DomainException
{
    /**
     * @param  list<StockShortageData>  $shortages
     */
    public function __construct(public readonly array $shortages)
    {
        parent::__construct('Not enough stock available for ' . count($shortages) . ' product(s).');
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return ['shortages' => $this->shortages];
    }
}
