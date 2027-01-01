<?php

declare(strict_types=1);

namespace Vevey\Catalog\Support;

use App\Support\DomainText;
use Vevey\Catalog\Exceptions\SlugIsInvalid;

final class CatalogSlug
{
    /**
     * The screens validate with the same pattern.
     */
    public const string PATTERN = '/\A[a-zA-Z0-9_-]+\z/';

    /**
     * @throws SlugIsInvalid
     */
    public static function from(string $value): string
    {
        $slug = DomainText::required('slug', $value);
        throw_unless(preg_match(self::PATTERN, $slug) === 1, SlugIsInvalid::class, $slug);

        return $slug;
    }
}
