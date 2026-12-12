<?php

namespace App\Modules\System\AuditLog\Http\Api\V1;

use App\Modules\System\AuditLog\Application\Queries\ReadAuditLogsApi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController
{
    public function index(Request $request, ReadAuditLogsApi $read): JsonResponse
    {
        return response()->json($read->index($request->user(), $request->query()));
    }

    public function show(Request $request, string $log, ReadAuditLogsApi $read): JsonResponse
    {
        return response()->json(['data' => $read->show($request->user(), $log, $request->query())]);
    }
}
