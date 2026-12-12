<?php

namespace App\Modules\System\ModuleRegistry\Application\Queries;

use App\Core\Api\PaginatedRead;
use App\Core\Api\ReadParameters;
use App\Core\Features\ModuleAvailability;
use App\Core\Modules\ModuleCatalog;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;

class ReadModulesApi
{
    public function execute(User $actor, array $input): array
    {
        Gate::forUser($actor)->authorize('viewAny', ModuleCatalog::class);
        $state = ReadParameters::page($input, ['name', 'key']);
        $rows = collect(app(ModuleCatalog::class)->all())->filter(fn ($module, $key) => app(ModuleAvailability::class)->active($key)
            && ($module['permissions'] === [] || collect($module['permissions'])->contains(fn ($permission) => $actor->can($permission))))
            ->map(fn ($module) => array_intersect_key($module, array_flip(['key', 'name', 'version'])))
            ->filter(fn ($module) => $state['search'] === '' || mb_stripos($module['name'].' '.$module['key'], $state['search']) !== false)
            ->sortBy([[$state['sort'], $state['direction']], ['key', 'asc']])->values();
        $page = new LengthAwarePaginator($rows->forPage((int) $state['page'], (int) $state['per_page'])->values(), $rows->count(), (int) $state['per_page'], (int) $state['page'], ['path' => request()->url()]);
        $page->appends($state);

        return PaginatedRead::for($page, fn ($row) => $row);
    }
}
