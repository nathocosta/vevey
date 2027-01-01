<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Vevey\PanelSite\Features\Account\Orders\Http\Controllers\OrderController;
use Vevey\PanelSite\Shared\Http\Middleware\RequireCustomer;

Route::middleware(RequireCustomer::class)->group(function (): void {
    Route::get('conta/pedidos', [OrderController::class, 'index'])->name('orders.index');
    Route::get('conta/pedidos/{order}', [OrderController::class, 'show'])->whereUuid('order')->name('orders.show');
    Route::delete('conta/pedidos/{order}', [OrderController::class, 'destroy'])->whereUuid('order')->name('orders.destroy');
});
