<?php

declare(strict_types=1);

namespace Vevey\Catalog\Actions;

use Vevey\Catalog\DTOs\SaveAttributeData;
use Vevey\Catalog\Exceptions\AlreadyInCatalog;
use Vevey\Catalog\Exceptions\AttributeValueRepeated;
use Vevey\Catalog\Models\Attribute;
use Vevey\Catalog\Support\AttributeWriter;

/**
 * Adds an attribute (Cor, Tipo) with its values (Azul, Rosa): a new one is a row, not a migration (ADR 6).
 */
final readonly class CreateAttribute
{
    public function __construct(private AttributeWriter $writer) {}

    /**
     * @return string the id of the new attribute
     *
     * @throws AlreadyInCatalog|AttributeValueRepeated
     */
    public function handle(SaveAttributeData $data): string
    {
        return $this->writer->save(new Attribute, $data)->id;
    }
}
