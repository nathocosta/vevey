<?php

declare(strict_types=1);

namespace Vevey\Catalog\Actions;

use Illuminate\Support\Facades\DB;
use Vevey\Catalog\Exceptions\AttributeValuesInUse;
use Vevey\Catalog\Models\Attribute;
use Vevey\Catalog\Support\AttributeUsage;

/**
 * Deletes an attribute and its values when no product uses any of them.
 */
final class DeleteAttribute
{
    /**
     * @throws AttributeValuesInUse
     */
    public function handle(string $attributeId): void
    {
        DB::transaction(function () use ($attributeId): void {
            $attribute = Attribute::query()->lockForUpdate()->findOrFail($attributeId);
            AttributeUsage::assertUnused($attribute);
            $attribute->delete();
        });
    }
}
