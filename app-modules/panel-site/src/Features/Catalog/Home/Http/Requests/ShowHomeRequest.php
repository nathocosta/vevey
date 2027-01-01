<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Catalog\Home\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Vevey\PanelSite\Features\Catalog\Home\Data\PartyColorData;

final class ShowHomeRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The color in the address when the store has it, or the first one.
     *
     * @param  list<PartyColorData>  $colors
     */
    public function color(array $colors): ?PartyColorData
    {
        return array_find($colors, fn (PartyColorData $color): bool => $color->slug === $this->query('cor')) ?? $colors[0] ?? null;
    }
}
