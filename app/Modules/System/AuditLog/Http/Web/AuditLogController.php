<?php

namespace App\Modules\System\AuditLog\Http\Web;

use App\Core\Tables\TableExports;
use App\Core\Tables\TableRegistry;
use App\Modules\System\AuditLog\Application\Queries\AuditLogsTable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController
{
    public function index(Request $request, AuditLogsTable $logs): Response
    {
        $request->validate(['detail' => 'sometimes|nullable|ulid']);

        return Inertia::render('System/AuditLogs/Index', ['table' => fn () => $logs->for($request), 'summary' => fn () => $logs->summary($request->user()),
            'detail' => fn () => $request->filled('detail') ? $logs->find($request->user(), $request->input('detail')) : null,
            'tableExport' => fn () => app(TableExports::class)->status($request->user(), $request->input('export'), TableRegistry::AUDIT_LOGS)]);
    }
}
