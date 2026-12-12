<?php

namespace App\Modules\System\LoginLog\Http\Api\V1;

use App\Modules\System\LoginLog\Application\Queries\ReadLoginLogsApi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LoginLogController
{
    public function index(Request $request, ReadLoginLogsApi $read): JsonResponse
    {
        return response()->json($read->index($request->user(), $request->query()));
    }

    public function show(Request $request, string $log, ReadLoginLogsApi $read): JsonResponse
    {
        return response()->json(['data' => $read->show($request->user(), $log, $request->query())]);
    }
}
