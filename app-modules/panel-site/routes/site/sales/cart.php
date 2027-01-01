<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Vevey\PanelSite\Features\Sales\Cart\Http\Controllers\CartController;
use Vevey\PanelSite\Features\Sales\Cart\Http\Controllers\CartItemController;

Route::get('sacola', [CartController::class, 'show'])->name('cart.show');
Route::post('sacola/itens', [CartItemController::class, 'store'])->name('cart.items.store');
Route::patch('sacola/itens/{productId}', [CartItemController::class, 'update'])->whereUuid('productId')->name('cart.items.update');
Route::delete('sacola/itens/{productId}', [CartItemController::class, 'destroy'])->whereUuid('productId')->name('cart.items.destroy');
