<?php

namespace App\Modules\System\AccessControl\Providers;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\ServiceProvider;

class AccessControlServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->afterResolving(Gate::class, function (Gate $gate): void {
            $gate->before(fn (User $user) => ! $user->is_active || $user->trashed() ? false : null);
        });
    }
}
