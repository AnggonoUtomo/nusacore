<?php

namespace App\Modules\System\LoginLog\Http\Web;

use App\Core\Tables\TableExports;
use App\Core\Tables\TableRegistry;
use App\Modules\System\LoginLog\Application\Queries\LoginLogsTable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LoginLogController
{
    public function index(Request $request, LoginLogsTable $logs): Response
    {
        return Inertia::render('System/LoginLogs/Index', ['table' => fn () => $logs->for($request), 'summary' => fn () => $logs->summary($request->user()),
            'tableExport' => fn () => app(TableExports::class)->status($request->user(), $request->input('export'), TableRegistry::LOGIN_LOGS)]);
    }

    public function show(Request $request, string $log, LoginLogsTable $logs): Response
    {
        return Inertia::render('System/LoginLogs/Show', ['log' => $logs->find($request->user(), $log),
            'backUrl' => route('login-logs.index', $request->only('search', 'filters', 'sort', 'direction', 'page', 'per_page', 'columns', 'view'))]);
    }
}
