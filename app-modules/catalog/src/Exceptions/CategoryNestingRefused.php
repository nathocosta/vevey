<?php

declare(strict_types=1);

namespace Vevey\Catalog\Exceptions;

use DomainException;

/**
 * Categories have one level of nesting: the parent is a top-level category other than itself, and a category with
 * subcategories has no parent.
 */
final class CategoryNestingRefused extends DomainException
{
    public static function ownParent(): self
    {
        return new self('A category cannot be its own parent.');
    }

    public static function parentIsSubcategory(): self
    {
        return new self('A subcategory cannot be a parent: categories have one level of nesting.');
    }

    public static function hasSubcategories(): self
    {
        return new self('A category with subcategories cannot get a parent: categories have one level of nesting.');
    }
}
