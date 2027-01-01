<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Vevey\PanelAdmin\Features\Customers\CustomerAddresses\Http\Controllers\CustomerAddressController;
use Vevey\PanelAdmin\Features\Customers\CustomerAddresses\Http\Controllers\DefaultAddressController;
use Vevey\PanelAdmin\Features\Customers\CustomerContacts\Http\Controllers\CustomerContactController;
use Vevey\PanelAdmin\Features\Customers\CustomerContacts\Http\Controllers\PrimaryContactController;
use Vevey\PanelAdmin\Features\Customers\Customers\Http\Controllers\CustomerController;
use Vevey\PanelAdmin\Features\Customers\Customers\Http\Controllers\CustomerTrashController;

Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
Route::get('customers/create', [CustomerController::class, 'create'])->name('customers.create');
Route::post('customers', [CustomerController::class, 'store'])->name('customers.store');
Route::post('customers/trash', [CustomerTrashController::class, 'store'])->name('customers.trash.store');
Route::delete('customers/trash', [CustomerTrashController::class, 'destroy'])->name('customers.trash.destroy');

Route::prefix('customers/{customer}')->whereUuid(['customer', 'identity', 'address'])->name('customers.')->scopeBindings()->group(function (): void {
    Route::get('/', [CustomerController::class, 'show'])->name('show')->withTrashed();
    Route::put('/', [CustomerController::class, 'update'])->name('update')->withTrashed();

    Route::post('contacts', [CustomerContactController::class, 'store'])->name('contacts.store')->withTrashed();
    Route::put('contacts/{identity}', [CustomerContactController::class, 'update'])->name('contacts.update')->withTrashed();
    Route::delete('contacts/{identity}', [CustomerContactController::class, 'destroy'])->name('contacts.destroy')->withTrashed();
    Route::put('contacts/{identity}/primary', PrimaryContactController::class)->name('contacts.primary')->withTrashed();

    Route::post('addresses', [CustomerAddressController::class, 'store'])->name('addresses.store')->withTrashed();
    Route::put('addresses/{address}', [CustomerAddressController::class, 'update'])->name('addresses.update')->withTrashed();
    Route::delete('addresses/{address}', [CustomerAddressController::class, 'destroy'])->name('addresses.destroy')->withTrashed();
    Route::put('addresses/{address}/default', DefaultAddressController::class)->name('addresses.default')->withTrashed();
});
