<?php

use App\Modules\System\Identity\Http\Api\V1\ProfileController;
use App\Modules\System\Identity\Http\Api\V1\TokenController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->name('api.v1.')->middleware(['api', 'auth:sanctum', 'throttle:identity-api'])->group(function (): void {
    Route::get('/me', ProfileController::class)->middleware('token.ability:profile:read')->name('me');
    Route::get('/auth/tokens', [TokenController::class, 'index'])->middleware('token.ability:tokens:read')->name('tokens.index');
    Route::post('/auth/tokens', [TokenController::class, 'store'])->middleware('token.ability:tokens:create')->name('tokens.store');
    Route::delete('/auth/tokens/{token}', [TokenController::class, 'destroy'])->whereNumber('token')->middleware('token.ability:tokens:revoke')->name('tokens.destroy');
});
