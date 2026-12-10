<?php

namespace App\Modules\System\UserManagement\Http\Api\V1;

use App\Modules\System\UserManagement\Application\Actions\MutateUser;
use App\Modules\System\UserManagement\Application\Queries\ListUsersApi;
use App\Modules\System\UserManagement\Application\Queries\UserData;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UserController
{
    public function index(Request $request, ListUsersApi $query): JsonResponse
    {
        $page = $query->execute($request->user(), $request->query());

        return response()->json(['data' => $page->getCollection()->map(fn (User $user) => app(UserData::class)->for($user))->all(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
            'links' => ['prev' => $page->previousPageUrl(), 'next' => $page->nextPageUrl()]]);
    }

    public function show(string $user): JsonResponse
    {
        $target = User::withTrashed()->with('media')->findOrFail($user);
        Gate::authorize('view', $target);

        return response()->json(['data' => app(UserData::class)->for($target)]);
    }

    public function store(Request $request, MutateUser $action): JsonResponse
    {
        Gate::authorize('create', User::class);
        $target = $action->execute($request->user(), 'create', $this->input($request, ['name', 'email', 'password', 'is_active']), source: 'api');

        return response()->json(['data' => app(UserData::class)->for($target)], 201);
    }

    public function update(Request $request, string $user, MutateUser $action): JsonResponse
    {
        Gate::authorize('update', User::withTrashed()->findOrFail($user));
        $target = $action->execute($request->user(), 'update', $this->input($request, ['name', 'email', 'is_active', 'version']), $user, 'api');

        return response()->json(['data' => app(UserData::class)->for($target)]);
    }

    public function profile(Request $request, MutateUser $action): JsonResponse
    {
        Gate::authorize('updateProfile', $request->user());
        $target = $action->execute($request->user(), 'profile', $this->input($request, ['name', 'email', 'version']), $request->user()->id, 'api');

        return response()->json(['data' => [...$target->only('id', 'name', 'email', 'is_active'), 'version' => app(UserData::class)->version($target)]]);
    }

    private function input(Request $request, array $allowed): array
    {
        abort_unless($request->isJson(), 415);
        $input = $request->json()->all();
        $errors = [];
        foreach (array_diff(array_keys($input), $allowed) as $key) {
            $errors[$key] = 'Kolom ini tidak boleh diubah melalui operasi ini.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $input;
    }
}
