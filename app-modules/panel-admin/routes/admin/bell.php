<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Vevey\PanelAdmin\Features\Bell\Http\Controllers\ReadAllNotificationsController;
use Vevey\PanelAdmin\Features\Bell\Http\Controllers\ReadNotificationController;

Route::patch('notifications', ReadAllNotificationsController::class)->name('notifications.read-all');
Route::patch('notifications/{notification}', ReadNotificationController::class)->whereUuid('notification')->name('notifications.read');
