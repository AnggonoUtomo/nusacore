<?php

use App\Modules\System\AuditLog\Http\Api\V1\AuditLogController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->name('api.v1.')->middleware(['api', 'auth:sanctum', 'throttle:identity-api'])->group(function (): void {
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->middleware('token.ability:audit-logs:read')->name('audit-logs.index');
    Route::get('/audit-logs/{log}', [AuditLogController::class, 'show'])->whereUlid('log')->middleware('token.ability:audit-logs:read')->name('audit-logs.show');
});
