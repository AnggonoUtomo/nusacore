<?php

use App\Modules\System\AuditLog\Http\Web\AuditLogController;
use App\Modules\System\AuditLog\Infrastructure\Persistence\Models\AuditLog;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth:web', 'throttle:application-shell', 'can:viewAny,'.AuditLog::class])->get('system/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
