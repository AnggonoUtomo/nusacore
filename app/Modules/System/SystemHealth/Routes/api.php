<?php

use App\Modules\System\SystemHealth\Http\Api\V1\HealthController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->name('api.v1.')->middleware(['api', 'auth:sanctum', 'throttle:identity-api'])->group(function (): void {
    Route::get('/health', HealthController::class)->middleware('token.ability:health:read')->name('health.show');
});
