<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Inventory\StockMovements\Http\Controllers;

use App\Data\Support\OptionData;
use App\Data\Support\PageData;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;
use Vevey\Inventory\Enums\StockMovementDirection;
use Vevey\Inventory\Enums\StockMovementReason;
use Vevey\PanelAdmin\Features\Inventory\StockLevels\Queries\ProductOptionsQuery;
use Vevey\PanelAdmin\Features\Inventory\StockMovements\Http\Requests\ListStockMovementsRequest;
use Vevey\PanelAdmin\Features\Inventory\StockMovements\Queries\StockMovementListQuery;

final readonly class StockMovementController
{
    public function index(ListStockMovementsRequest $request, StockMovementListQuery $movements, ProductOptionsQuery $products, #[CurrentUser] User $user): Response
    {
        return Inertia::render('stock-movements/index', [
            'page' => fn (): PageData => $movements->page($request, $user),
            'product' => fn (): ?OptionData => $products->find($request->productId()),
            'reasons' => fn (): array => OptionData::allOf(StockMovementReason::class),
            'directions' => fn (): array => OptionData::allOf(StockMovementDirection::class),
        ]);
    }
}
