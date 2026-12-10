<?php

namespace App\Modules\System\UserManagement\Providers;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use App\Modules\System\UserManagement\Policies\UserPolicy;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class UserManagementServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->loadRoutesFrom(__DIR__.'/../Routes/api.php');
        Relation::morphMap(['user' => User::class]);
    }
}
