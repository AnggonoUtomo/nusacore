<?php

use App\Modules\System\LoginLog\Http\Api\V1\LoginLogController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->name('api.v1.')->middleware(['api', 'auth:sanctum', 'throttle:identity-api'])->group(function (): void {
    Route::get('/login-logs', [LoginLogController::class, 'index'])->middleware('token.ability:login-logs:read')->name('login-logs.index');
    Route::get('/login-logs/{log}', [LoginLogController::class, 'show'])->whereUlid('log')->middleware('token.ability:login-logs:read')->name('login-logs.show');
});
