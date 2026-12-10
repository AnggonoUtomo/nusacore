<?php

namespace App\Core\ApplicationShell\Application\Queries;

use App\Core\Tables\TableRegistry;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

class UiAuthorization
{
    /** @return list<string> */
    public function for(?User $actor): array
    {
        if (! $actor || ! $actor->is_active || $actor->trashed()) {
            return [];
        }

        // Daftar eksplisit mengikuti modul tersedia; registri lengkap tetap VS-015.
        $permissions = TableRegistry::PERMISSIONS;
        $identity = require app_path('Modules/System/Identity/module.php');
        if ($identity['enabled'] && Route::has('tokens.index')) {
            $permissions = [...$permissions, ...$identity['permissions']];
        }

        return collect($permissions)->unique()->filter(fn (string $permission) => Gate::forUser($actor)->allows($permission))
            ->sort()->values()->all();
    }
}
