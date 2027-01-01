<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Inventory\StockLevels\Http\Controllers;

use App\Data\Support\PageData;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;
use Vevey\Inventory\Models\StockLevel;
use Vevey\Inventory\Models\StockMovement;
use Vevey\Inventory\Models\StockOperation;
use Vevey\PanelAdmin\Features\Inventory\StockLevels\Http\Requests\ListStockLevelsRequest;
use Vevey\PanelAdmin\Features\Inventory\StockLevels\Queries\StockLevelListQuery;

final readonly class StockLevelController
{
    public function index(ListStockLevelsRequest $request, StockLevelListQuery $levels, #[CurrentUser] User $user): Response
    {
        return Inertia::render('stock-levels/index', [
            'page' => fn (): PageData => $levels->page($request),
            'can' => fn (): array => [
                'post' => $user->can('create', StockOperation::class),
                'setReorderPoint' => $user->can('update', StockLevel::class),
                'seeMovements' => $user->can('viewAny', StockMovement::class),
            ],
        ]);
    }
}
