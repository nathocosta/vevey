<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Vevey\PanelAdmin\Features\Catalog\Categories\Http\Controllers\CategoryController;
use Vevey\PanelAdmin\Features\Catalog\Categories\Http\Controllers\CategoryOrderController;

Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
Route::patch('categories/order', [CategoryOrderController::class, 'update'])->name('categories.order.update');
Route::put('categories/{category}', [CategoryController::class, 'update'])->whereUuid('category')->name('categories.update');
Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->whereUuid('category')->name('categories.destroy');
