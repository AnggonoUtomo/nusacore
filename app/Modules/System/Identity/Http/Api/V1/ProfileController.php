<?php

namespace App\Modules\System\Identity\Http\Api\V1;

use App\Modules\System\UserManagement\Application\Queries\UserData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProfileController
{
    public function __invoke(Request $request): JsonResponse
    {
        Gate::authorize('identity.viewSelf');

        return response()->json(['data' => [...$request->user()->only('id', 'name', 'email', 'is_active'), 'version' => app(UserData::class)->version($request->user())]]);
    }
}
