<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Vevey\PanelSite\Features\Account\Password\Http\Controllers\PasswordController;
use Vevey\PanelSite\Features\Account\Profile\Http\Controllers\ProfileController;
use Vevey\PanelSite\Shared\Http\Middleware\RequireCustomer;

Route::middleware(RequireCustomer::class)->group(function (): void {
    Route::get('conta', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('conta', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('conta/senha', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('conta/senha', [PasswordController::class, 'update'])->middleware('throttle:10,10,site-password')->name('password.update');
});
