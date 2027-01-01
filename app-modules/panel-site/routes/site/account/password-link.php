<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Vevey\PanelSite\Features\Account\PasswordLink\Http\Controllers\NewPasswordController;
use Vevey\PanelSite\Features\Account\PasswordLink\Http\Controllers\PasswordLinkController;

Route::get('conta/recuperar-senha', [PasswordLinkController::class, 'create'])->name('password-link.create');
Route::post('conta/recuperar-senha', [PasswordLinkController::class, 'store'])->middleware('throttle:site-password-link')->name('password-link.store');
Route::get('conta/nova-senha/{token}', [NewPasswordController::class, 'create'])->name('new-password.create');
Route::post('conta/nova-senha/{token}', [NewPasswordController::class, 'store'])->middleware('throttle:10,10,site-new-password')->name('new-password.store');
