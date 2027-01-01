<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Vevey\PanelSite\Features\Sales\Checkout\Http\Controllers\CheckoutController;
use Vevey\PanelSite\Shared\Http\Middleware\RequireCustomer;

Route::middleware(RequireCustomer::class)->group(function (): void {
    Route::get('finalizar', [CheckoutController::class, 'create'])->name('checkout.create');
    // Each order holds stock for 40 minutes without paying, so a script cannot place them at will.
    Route::post('finalizar', [CheckoutController::class, 'store'])->middleware('throttle:10,10,site-checkout')->name('checkout.store');
});
