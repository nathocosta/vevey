<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Categories\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Vevey\Catalog\Actions\ReorderCategories;
use Vevey\PanelAdmin\Features\Catalog\Categories\Http\Requests\ReorderCategoriesRequest;

final readonly class CategoryOrderController
{
    public function update(ReorderCategoriesRequest $request, ReorderCategories $reorder): RedirectResponse
    {
        $reorder->handle($request->ids());

        return back();
    }
}
