<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Vevey\PanelAdmin\Features\Sales\Orders\Http\Controllers\OrderController;
use Vevey\PanelAdmin\Features\Sales\Orders\Http\Controllers\OrderFulfillmentController;
use Vevey\PanelAdmin\Features\Sales\Orders\Http\Controllers\OrderRefundController;
use Vevey\PanelAdmin\Features\Sales\Orders\Http\Controllers\OrderStockController;

Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
Route::get('orders/{order}', [OrderController::class, 'show'])->whereUuid('order')->name('orders.show');
Route::patch('orders/{order}/fulfillment', [OrderFulfillmentController::class, 'update'])->whereUuid('order')->name('orders.fulfillment.update');
Route::post('orders/{order}/refunds', [OrderRefundController::class, 'store'])->whereUuid('order')->name('orders.refunds.store');
Route::post('orders/{order}/stock', [OrderStockController::class, 'store'])->whereUuid('order')->name('orders.stock.store');
