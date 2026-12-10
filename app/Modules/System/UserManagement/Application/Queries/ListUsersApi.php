<?php

namespace App\Modules\System\UserManagement\Application\Queries;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class ListUsersApi
{
    public function execute(User $actor, array $input): LengthAwarePaginator
    {
        Gate::forUser($actor)->authorize('viewAny', User::class);
        $validated = Validator::make(['query' => $input], [
            'query' => 'array:page,per_page,search,sort,direction,filters',
            'query.page' => 'sometimes|integer|min:1|max:100000',
            'query.per_page' => 'sometimes|integer|in:10,25,50,100',
            'query.sort' => 'sometimes|string|in:name,email,is_active,created_at',
            'query.direction' => 'sometimes|string|in:asc,desc',
            'query.search' => ['sometimes', 'nullable', 'string', 'max:160', function ($attribute, $value, $fail) {
                if (is_string($value) && trim($value) !== '' && mb_strlen(trim($value)) < 3) {
                    $fail('Masukkan sedikitnya 3 karakter.');
                }
            }],
            'query.filters' => 'sometimes|array:status',
            'query.filters.status' => 'sometimes|string|in:all,active,inactive,deleted',
        ], ['*' => 'Parameter daftar pengguna tidak sah.'])->validate()['query'];
        $state = ['search' => trim($validated['search'] ?? ''), 'sort' => $validated['sort'] ?? 'created_at',
            'direction' => $validated['direction'] ?? 'desc', 'filters' => ['status' => $validated['filters']['status'] ?? 'all']];

        return app(UsersTable::class)->query($actor, $state)->with('media')
            ->paginate((int) ($validated['per_page'] ?? 10), ['*'], 'page', (int) ($validated['page'] ?? 1))
            ->appends($validated);
    }
}
