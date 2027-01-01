<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Vevey\PanelAdmin\Features\Sales\PointOfSale\Http\Controllers\PointOfSaleController;
use Vevey\PanelAdmin\Features\Sales\PointOfSale\Http\Controllers\SearchProductsForSaleController;

Route::get('point-of-sale', [PointOfSaleController::class, 'create'])->name('point-of-sale.create');
Route::post('point-of-sale', [PointOfSaleController::class, 'store'])->name('point-of-sale.store');
Route::get('point-of-sale/products', SearchProductsForSaleController::class)->name('point-of-sale.products');
