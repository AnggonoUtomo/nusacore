<?php

use App\Modules\System\ModuleRegistry\Http\Api\V1\ModuleController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->name('api.v1.')->middleware(['api', 'auth:sanctum', 'throttle:identity-api'])->group(function (): void {
    Route::get('/modules', ModuleController::class)->middleware('token.ability:modules:read')->name('modules.index');
});
