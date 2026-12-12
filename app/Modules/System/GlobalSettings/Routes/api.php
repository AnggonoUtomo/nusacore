<?php

use App\Modules\System\GlobalSettings\Http\Api\V1\SettingsController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->name('api.v1.')->middleware(['api', 'auth:sanctum', 'throttle:identity-api'])->group(function (): void {
    Route::get('/settings', SettingsController::class)->middleware('token.ability:settings:read')->name('settings.index');
});
