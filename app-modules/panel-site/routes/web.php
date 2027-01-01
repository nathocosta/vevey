<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Vevey\PanelSite\Shared\Http\Middleware\EndSessionsOfOldPassword;
use Vevey\PanelSite\Shared\Http\Middleware\HandleSiteInertiaRequests;

/*
 * The store, open to anyone; buying and seeing orders need the customer signed in (`RequireCustomer`). Each feature has its own file in routes/site, and every endpoint its own form request, which is
 * where access is checked: what belongs to one customer answers 404 to the others.
 */
Route::middleware(['web', EndSessionsOfOldPassword::class, HandleSiteInertiaRequests::class])->name('site.')->group(function (): void {
    foreach (glob(__DIR__ . '/site/*/*.php') ?: [] as $file) {
        require $file;
    }

    // An address that does not exist goes through the session too, so the error is shown inside the store.
    Route::fallback(static fn (): never => abort(404))->name('fallback');
});
