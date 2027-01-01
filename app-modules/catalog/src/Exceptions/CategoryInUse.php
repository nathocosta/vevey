<?php

declare(strict_types=1);

namespace Vevey\Catalog\Exceptions;

use DomainException;

/**
 * Products or subcategories still point to the category. Deleting it would unlink them silently.
 */
final class CategoryInUse extends DomainException
{
    /**
     * @param  list<string>  $products  the first names, in order
     * @param  list<string>  $subcategories  the first names, in order
     */
    public function __construct(
        public readonly string $name,
        public readonly int $productsCount,
        public readonly array $products,
        public readonly int $subcategoriesCount,
        public readonly array $subcategories,
    ) {
        parent::__construct("The category \"{$name}\" has {$productsCount} product(s) and {$subcategoriesCount} subcategory(ies).");
    }
}
