<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Vevey\PanelAdmin\Features\Inventory\StockLevels\Http\Controllers\ReorderPointController;
use Vevey\PanelAdmin\Features\Inventory\StockLevels\Http\Controllers\SearchProductsForStockController;
use Vevey\PanelAdmin\Features\Inventory\StockLevels\Http\Controllers\StockCountController;
use Vevey\PanelAdmin\Features\Inventory\StockLevels\Http\Controllers\StockLevelController;
use Vevey\PanelAdmin\Features\Inventory\StockLevels\Http\Controllers\StockReceiptController;

Route::get('stock-levels', [StockLevelController::class, 'index'])->name('stock-levels.index');
Route::get('stock-levels/products', SearchProductsForStockController::class)->name('stock-levels.products');
Route::post('stock-levels/receipts', [StockReceiptController::class, 'store'])->name('stock-levels.receipts.store');
Route::post('stock-levels/counts', [StockCountController::class, 'store'])->name('stock-levels.counts.store');
Route::patch('stock-levels/{level}/reorder-point', [ReorderPointController::class, 'update'])->whereUuid('level')->name('stock-levels.reorder-point.update');
