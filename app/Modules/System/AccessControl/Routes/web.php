<?php

use App\Modules\System\AccessControl\Http\Web\AccessController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth:web', 'throttle:application-shell'])->group(function (): void {
    Route::get('/system/access/roles', [AccessController::class, 'roles'])->name('roles.index');
    Route::post('/system/access/roles', [AccessController::class, 'store'])->name('roles.store');
    Route::get('/system/access/roles/{role}', [AccessController::class, 'roles'])->whereUlid('role')->name('roles.show');
    Route::patch('/system/access/roles/{role}', [AccessController::class, 'update'])->whereUlid('role')->name('roles.update');
    Route::delete('/system/access/roles/{role}', [AccessController::class, 'destroy'])->whereUlid('role')->name('roles.destroy');
    Route::patch('/system/users/{user}/roles', [AccessController::class, 'assign'])->whereUlid('user')->name('users.roles.update');
    Route::get('/system/access/permissions', [AccessController::class, 'permissions'])->name('permissions.index');
    Route::get('/account/access', [AccessController::class, 'preview'])->name('access.self');
    Route::get('/system/access/users/{user}', [AccessController::class, 'preview'])->whereUlid('user')->name('access.preview');
});
