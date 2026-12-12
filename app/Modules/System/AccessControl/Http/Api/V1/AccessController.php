<?php

namespace App\Modules\System\AccessControl\Http\Api\V1;

use App\Modules\System\AccessControl\Application\Queries\ReadAccessApi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccessController
{
    public function index(Request $request, ReadAccessApi $read): JsonResponse
    {
        return response()->json($read->roles($request->user(), $request->query()));
    }

    public function show(Request $request, string $role, ReadAccessApi $read): JsonResponse
    {
        return response()->json(['data' => $read->role($request->user(), $role, $request->query())]);
    }

    public function permissions(Request $request, ReadAccessApi $read): JsonResponse
    {
        return response()->json($read->permissions($request->user(), $request->query()));
    }

    public function effective(Request $request, ReadAccessApi $read): JsonResponse
    {
        return response()->json(['data' => $read->effective($request->user(), $request->query())]);
    }
}
