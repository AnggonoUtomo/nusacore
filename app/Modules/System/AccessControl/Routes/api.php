<?php

use App\Modules\System\AccessControl\Http\Api\V1\AccessController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->name('api.v1.')->middleware(['api', 'auth:sanctum', 'throttle:identity-api'])->group(function (): void {
    Route::get('/roles', [AccessController::class, 'index'])->middleware('token.ability:roles:read')->name('roles.index');
    Route::get('/roles/{role}', [AccessController::class, 'show'])->whereUlid('role')->middleware('token.ability:roles:read')->name('roles.show');
    Route::get('/permissions', [AccessController::class, 'permissions'])->middleware('token.ability:permissions:read')->name('permissions.index');
    Route::get('/permissions/effective', [AccessController::class, 'effective'])->middleware('token.ability:permissions:read')->name('permissions.effective');
});
