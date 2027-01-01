<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Vevey\PanelSite\Features\Account\Login\Http\Controllers\CustomerLoginController;
use Vevey\PanelSite\Features\Account\Registration\Http\Controllers\RegistrationController;

Route::get('conta/entrar', [CustomerLoginController::class, 'create'])->name('login.create');
Route::post('conta/entrar', [CustomerLoginController::class, 'store'])->name('login.store');
Route::delete('conta/entrar', [CustomerLoginController::class, 'destroy'])->name('login.destroy');
Route::get('conta/criar', [RegistrationController::class, 'create'])->name('registration.create');
Route::post('conta/criar', [RegistrationController::class, 'store'])->middleware('throttle:10,10,site-registration')->name('registration.store');
