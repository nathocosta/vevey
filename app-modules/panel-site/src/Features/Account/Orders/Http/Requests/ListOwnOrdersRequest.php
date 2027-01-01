<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\Orders\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The query only reads the orders of who asks.
 */
final class ListOwnOrdersRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }
}
