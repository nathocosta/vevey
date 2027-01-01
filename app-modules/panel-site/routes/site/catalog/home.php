<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Vevey\PanelSite\Features\Catalog\Home\Http\Controllers\HomeController;

Route::get('/', HomeController::class)->name('home');
