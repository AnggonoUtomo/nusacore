<?php

namespace App\Modules\System\AuditLog\Application\Queries;

use App\Core\Api\PaginatedRead;
use App\Core\Api\ReadParameters;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Validation\Rule;

class ReadAuditLogsApi
{
    public function index(User $actor, array $input): array
    {
        $state = ReadParameters::page($input, ['created_at'], [
            'period' => 'sometimes|string|in:all,today,7,90,180,365',
            'module' => ['sometimes', 'string', Rule::in(['all', ...array_keys(AuditLogData::MODULES)])],
            'event' => ['sometimes', 'string', Rule::in(['all', ...array_keys(AuditLogData::events())])],
            'subject' => ['sometimes', 'string', Rule::in(['all', ...array_keys(AuditLogData::SUBJECTS)])],
            'actor' => ['sometimes', 'string', 'regex:/^(?:all|[0-7][0-9A-HJKMNP-TV-Z]{25})$/iD'],
        ], 'desc');
        $page = app(AuditLogsTable::class)->query($actor, $state)
            ->paginate((int) $state['per_page'], ['*'], 'page', (int) $state['page'])->appends($state);

        return PaginatedRead::for($page, fn ($row) => app(AuditLogData::class)->for($row));
    }

    public function show(User $actor, string $id, array $input): array
    {
        ReadParameters::only($input);

        return app(AuditLogsTable::class)->find($actor, $id);
    }
}
