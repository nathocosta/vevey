<?php

declare(strict_types=1);

namespace Vevey\Orders\Exceptions;

use DomainException;

/**
 * The cart has products that are no longer for sale (inactive, deleted or unknown): no order is placed.
 */
final class ProductsUnavailable extends DomainException
{
    /**
     * @param  list<string>  $productIds
     */
    public function __construct(public readonly array $productIds)
    {
        parent::__construct(count($productIds) . ' product(s) of the cart are not for sale.');
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return ['product_ids' => $this->productIds];
    }
}
