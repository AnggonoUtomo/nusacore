<?php

use App\Modules\System\UserManagement\Http\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->name('api.v1.')->middleware(['api', 'auth:sanctum', 'throttle:identity-api'])->group(function (): void {
    Route::patch('/me', [UserController::class, 'profile'])->middleware('token.ability:profile:write')->name('me.update');
    Route::get('/users', [UserController::class, 'index'])->middleware('token.ability:users:read')->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->middleware('token.ability:users:create')->name('users.store');
    Route::get('/users/{user}', [UserController::class, 'show'])->whereUlid('user')->middleware('token.ability:users:read')->name('users.show');
    Route::patch('/users/{user}', [UserController::class, 'update'])->whereUlid('user')->middleware('token.ability:users:update')->name('users.update');
});
