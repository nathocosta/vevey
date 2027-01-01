<?php

declare(strict_types=1);

namespace Vevey\Catalog\Exceptions;

use DomainException;

/**
 * The slug, SKU, barcode or name already belongs to another record of the catalog. A deleted product keeps its own, because
 * it can be restored.
 */
final class AlreadyInCatalog extends DomainException
{
    /**
     * @param  'slug'|'sku'|'barcode'  $field
     */
    public function __construct(
        public readonly string $field,
        public readonly string $value,
        public readonly string $existingName,
        public readonly bool $existingIsDeleted = false,
    ) {
        parent::__construct(sprintf('The %s "%s" already belongs to "%s"%s.', $field, $value, $existingName, $existingIsDeleted ? ' (deleted)' : ''));
    }
}
