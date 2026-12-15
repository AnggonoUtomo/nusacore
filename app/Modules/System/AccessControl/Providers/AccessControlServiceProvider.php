<?php

namespace App\Modules\System\AccessControl\Providers;

use App\Modules\System\AccessControl\Application\Queries\PermissionRegistry;
use App\Modules\System\AccessControl\Console\AssignSystemAdministratorCommand;
use App\Modules\System\AccessControl\Console\SyncPermissionsCommand;
use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\AccessControl\Policies\RolePolicy;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\ServiceProvider;

class AccessControlServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(PermissionRegistry::class);
        $this->app->afterResolving(Gate::class, function (Gate $gate): void {
            $gate->before(fn (User $user) => ! $user->is_active || $user->trashed() ? false : null);
            // Hanya izin fitur terdaftar; Policy objek dan aturan keselamatan tetap berlaku.
            $gate->before(fn (User $user, string $ability, array $arguments = []) => $arguments === []
                && isset(app(PermissionRegistry::class)->definitions()[$ability]) && AccessRules::system($user) ? true : null);
        });
    }

    public function boot(Gate $gate): void
    {
        $gate->policy(Role::class, RolePolicy::class);
        $gate->define('access.assignRoles', fn (User $actor, User $target) => ! $target->trashed()
            && (! $target->hasRole(AccessRules::SYSTEM, 'web') || AccessRules::system($actor)) && AccessRules::allowed($actor, 'system.roles.assign'));
        $gate->define('access.preview', fn (User $actor, User $target) => $actor->is_active && ! $actor->trashed() && ($actor->id === $target->id || AccessRules::allowed($actor, 'system.permissions.view')));
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->loadRoutesFrom(__DIR__.'/../Routes/api.php');
        $this->commands([SyncPermissionsCommand::class, AssignSystemAdministratorCommand::class]);
    }
}
