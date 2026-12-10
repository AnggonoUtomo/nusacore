<?php

use App\Modules\System\GlobalSettings\Http\Web\SettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'throttle:application-shell'])->prefix('system/settings')->name('settings.')->group(function (): void {
    Route::get('/', [SettingsController::class, 'index'])->name('index');
    Route::put('/', [SettingsController::class, 'update'])->name('update');
});
