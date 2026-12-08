<?php

namespace App\Modules\System\Identity\Application\Queries;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;

class ListOwnTokens
{
    public function execute(User $actor, array $input): LengthAwarePaginator
    {
        Gate::forUser($actor)->authorize('viewAny', PersonalAccessToken::class);
        $input = Validator::make($input, ['page' => 'sometimes|integer|min:1|max:100000', 'per_page' => ['sometimes', 'integer', Rule::in([10, 25, 50, 100])]], ['integer' => 'Parameter halaman tidak sah.', 'min' => 'Parameter halaman tidak sah.', 'max' => 'Parameter halaman tidak sah.', 'in' => 'Parameter halaman tidak sah.'])->validate();

        return $actor->tokens()->orderByDesc('id')->paginate((int) ($input['per_page'] ?? 10), page: (int) ($input['page'] ?? 1));
    }
}
