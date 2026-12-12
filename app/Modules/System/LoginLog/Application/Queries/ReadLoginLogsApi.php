<?php

namespace App\Modules\System\LoginLog\Application\Queries;

use App\Core\Api\PaginatedRead;
use App\Core\Api\ReadParameters;
use App\Modules\System\LoginLog\Domain\LoginPrivacy;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Validation\Rule;

class ReadLoginLogsApi
{
    public function index(User $actor, array $input): array
    {
        $state = ReadParameters::page($input, ['occurred_at', 'outcome', 'source'], [
            'period' => 'sometimes|string|in:all,today,7,90,180,365',
            'outcome' => ['sometimes', 'string', Rule::in(['all', ...array_keys(LoginPrivacy::OUTCOMES)])],
            'source' => 'sometimes|string|in:all,web',
            'user' => ['sometimes', 'string', 'regex:/^(?:all|[0-7][0-9A-HJKMNP-TV-Z]{25})$/iD'],
        ], 'desc');
        $page = app(LoginLogsTable::class)->query($actor, $state)
            ->paginate((int) $state['per_page'], ['*'], 'page', (int) $state['page'])->appends($state);

        return PaginatedRead::for($page, fn ($row) => app(LoginLogData::class)->for($row, $actor));
    }

    public function show(User $actor, string $id, array $input): array
    {
        ReadParameters::only($input);

        return app(LoginLogsTable::class)->find($actor, $id);
    }
}
