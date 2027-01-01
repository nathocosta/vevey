<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Vevey\PanelAdmin\Features\Inventory\StockMovements\Http\Controllers\StockMovementController;

Route::get('stock-movements', [StockMovementController::class, 'index'])->name('stock-movements.index');
