<?php

declare(strict_types=1);

use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Route;
use Vevey\PanelAdmin\Auth\Http\Controllers\LoginController;
use Vevey\PanelAdmin\Auth\Http\Middleware\EnsureStaff;
use Vevey\PanelAdmin\Features\Home\Http\Controllers\HomeController;
use Vevey\PanelAdmin\Shared\Http\Middleware\HandleAdminInertiaRequests;

/*
 * The staff panel. Each feature has its own file in routes/admin, and every endpoint its own form request, which is
 * where access is checked.
 */
Route::middleware(['web', HandleAdminInertiaRequests::class])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->name('login.store');

    Route::middleware([EnsureStaff::class, AuthenticateSession::class])->group(function (): void {
        Route::delete('login', [LoginController::class, 'destroy'])->name('login.destroy');
        Route::get('/', HomeController::class)->name('home');

        foreach (glob(__DIR__ . '/admin/{,*/}*.php', GLOB_BRACE) ?: [] as $file) {
            require $file;
        }

        // An address that does not exist goes through the session too, so staff see the error inside the panel.
        Route::fallback(static fn (): never => abort(404));
    });
});
