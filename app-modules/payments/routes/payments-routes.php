<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Vevey\Payments\Http\Controllers\PaymentWebhookController;

/*
 * Webhooks come from the provider's servers: outside the `web` group, so no session, cookie or CSRF. They come from a
 * few addresses, so the per-address limit is generous enough for a burst of Pix payments; a forged notice costs one
 * signature check and stores nothing.
 */
Route::post('webhooks/payments/{provider}', PaymentWebhookController::class)
    ->middleware('throttle:1000,1')
    ->name('payments::webhooks.store');
