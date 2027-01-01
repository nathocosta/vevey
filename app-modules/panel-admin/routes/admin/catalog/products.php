<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Vevey\PanelAdmin\Features\Catalog\Products\Http\Controllers\ProductController;
use Vevey\PanelAdmin\Features\Catalog\Products\Http\Controllers\ProductCopyController;
use Vevey\PanelAdmin\Features\Catalog\Products\Http\Controllers\ProductImageController;
use Vevey\PanelAdmin\Features\Catalog\Products\Http\Controllers\ProductTrashController;

Route::get('products', [ProductController::class, 'index'])->name('products.index');
Route::get('products/create', [ProductController::class, 'create'])->name('products.create');
Route::post('products', [ProductController::class, 'store'])->name('products.store');
Route::post('products/trash', [ProductTrashController::class, 'store'])->name('products.trash.store');
Route::delete('products/trash', [ProductTrashController::class, 'destroy'])->name('products.trash.destroy');

Route::prefix('products/{product}')->whereUuid('product')->name('products.')->group(function (): void {
    Route::get('edit', [ProductController::class, 'edit'])->name('edit')->withTrashed();
    Route::put('/', [ProductController::class, 'update'])->name('update')->withTrashed();
    Route::post('copies', [ProductCopyController::class, 'store'])->name('copies.store')->withTrashed();
    Route::post('images', [ProductImageController::class, 'store'])->name('images.store')->withTrashed();
    Route::patch('images', [ProductImageController::class, 'update'])->name('images.update')->withTrashed();
    Route::delete('images/{image}', [ProductImageController::class, 'destroy'])->whereUuid('image')->name('images.destroy')->withTrashed();
});
