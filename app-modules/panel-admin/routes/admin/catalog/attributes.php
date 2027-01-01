<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Vevey\PanelAdmin\Features\Catalog\Attributes\Http\Controllers\AttributeController;

Route::get('attributes', [AttributeController::class, 'index'])->name('attributes.index');
Route::post('attributes', [AttributeController::class, 'store'])->name('attributes.store');
Route::put('attributes/{attribute}', [AttributeController::class, 'update'])->whereUuid('attribute')->name('attributes.update');
Route::delete('attributes/{attribute}', [AttributeController::class, 'destroy'])->whereUuid('attribute')->name('attributes.destroy');
