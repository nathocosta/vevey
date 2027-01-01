<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Vevey\PanelSite\Features\Catalog\Products\Http\Controllers\ProductController;
use Vevey\PanelSite\Features\Catalog\Products\Http\Controllers\SuggestProductsController;

Route::get('produtos', [ProductController::class, 'index'])->name('products.index');
Route::get('produtos/{product:slug}', [ProductController::class, 'show'])->name('products.show');
// Asked while people type, so the limit is far above what one person reaches.
Route::get('busca/sugestoes', SuggestProductsController::class)->middleware('throttle:240,1,site-suggestions')->name('products.suggest');
