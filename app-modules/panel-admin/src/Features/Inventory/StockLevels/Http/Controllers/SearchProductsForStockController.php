<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Inventory\StockLevels\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Vevey\PanelAdmin\Features\Inventory\StockLevels\Http\Requests\SearchProductsForStockRequest;
use Vevey\PanelAdmin\Features\Inventory\StockLevels\Queries\ProductOptionsQuery;

final readonly class SearchProductsForStockController
{
    public function __invoke(SearchProductsForStockRequest $request, ProductOptionsQuery $products): JsonResponse
    {
        return response()->json($products->matching($request->search()));
    }
}
