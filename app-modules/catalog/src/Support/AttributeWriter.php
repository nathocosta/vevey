<?php

declare(strict_types=1);

namespace Vevey\Catalog\Support;

use App\Support\DomainText;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Vevey\Catalog\DTOs\AttributeValueItemData;
use Vevey\Catalog\DTOs\SaveAttributeData;
use Vevey\Catalog\Exceptions\AlreadyInCatalog;
use Vevey\Catalog\Exceptions\AttributeValueRepeated;
use Vevey\Catalog\Exceptions\AttributeValuesInUse;
use Vevey\Catalog\Models\Attribute;
use Vevey\Catalog\Models\AttributeValue;

/**
 * The rules every write of an attribute and its values follows. Internal to the module: callers use the Actions.
 */
final class AttributeWriter
{
    /**
     * @throws AlreadyInCatalog|AttributeValueRepeated
     * @throws AttributeValuesInUse when a value left out is still used by products
     */
    public function save(Attribute $attribute, SaveAttributeData $data): Attribute
    {
        $attribute->fill(['name' => DomainText::required('name', $data->name), 'slug' => CatalogSlug::from($data->slug)]);
        $values = $this->values($data->values);
        $this->assertAvailable($attribute);

        try {
            DB::transaction(function () use ($attribute, $values): void {
                $attribute->save();
                $this->replaceValues($attribute, $values);
            });
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            $this->assertAvailable($attribute);

            throw $uniqueConstraintViolationException;
        }

        return $attribute;
    }

    /**
     * @param  list<AttributeValueItemData>  $items
     * @return array<string, array{id: string|null, value: string}> keyed by slug
     */
    private function values(array $items): array
    {
        $values = [];

        foreach ($items as $item) {
            $slug = CatalogSlug::from($item->slug);
            throw_if(isset($values[$slug]), AttributeValueRepeated::class, $slug);
            $values[$slug] = ['id' => $item->id, 'value' => DomainText::required('value', $item->value)];
        }

        return $values;
    }

    /**
     * @param  array<string, array{id: string|null, value: string}>  $values
     */
    private function replaceValues(Attribute $attribute, array $values): void
    {
        $existing = $attribute->values()->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $keptIds = array_filter(array_column($values, 'id'));
        $removed = $existing->except($keptIds);

        AttributeUsage::assertUnused($attribute, array_values($removed->modelKeys()));
        AttributeValue::query()->whereKey($removed->modelKeys())->delete();

        // Two values may swap slugs: the ones that change first step aside, so the unique index never sees a repeat.
        foreach ($values as $slug => $item) {
            $value = $existing->get($item['id'] ?? '');

            if ($value instanceof AttributeValue && $value->slug !== $slug) {
                $value->update(['slug' => $value->id]);
            }
        }

        foreach ($values as $slug => $item) {
            $value = $existing->get($item['id'] ?? '') ?? $attribute->values()->make();
            $value->fill(['value' => $item['value'], 'slug' => $slug])->save();
        }
    }

    private function assertAvailable(Attribute $attribute): void
    {
        $existing = Attribute::query()->where('slug', $attribute->slug)->whereKeyNot($attribute->getKey())->first();

        if ($existing instanceof Attribute) {
            throw new AlreadyInCatalog('slug', $attribute->slug, $existing->name);
        }
    }
}
