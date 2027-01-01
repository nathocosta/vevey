<?php

declare(strict_types=1);

namespace Vevey\Catalog\Actions;

use Vevey\Catalog\DTOs\SaveAttributeData;
use Vevey\Catalog\Exceptions\AlreadyInCatalog;
use Vevey\Catalog\Exceptions\AttributeValueRepeated;
use Vevey\Catalog\Exceptions\AttributeValuesInUse;
use Vevey\Catalog\Models\Attribute;
use Vevey\Catalog\Support\AttributeWriter;

/**
 * Changes an attribute and its whole list of values. A value products use cannot be left out.
 */
final readonly class UpdateAttribute
{
    public function __construct(private AttributeWriter $writer) {}

    /**
     * @throws AlreadyInCatalog|AttributeValueRepeated|AttributeValuesInUse
     */
    public function handle(string $attributeId, SaveAttributeData $data): void
    {
        $this->writer->save(Attribute::query()->findOrFail($attributeId), $data);
    }
}
