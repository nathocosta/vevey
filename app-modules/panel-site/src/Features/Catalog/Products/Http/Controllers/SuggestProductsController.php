<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Catalog\Products\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Vevey\PanelSite\Features\Catalog\Products\Http\Requests\SuggestProductsRequest;
use Vevey\PanelSite\Features\Catalog\Products\Queries\ProductSuggestionsQuery;

final readonly class SuggestProductsController
{
    public function __invoke(SuggestProductsRequest $request, ProductSuggestionsQuery $products): JsonResponse
    {
        return response()->json($products->for($request->search()));
    }
}
