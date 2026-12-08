<?php

namespace App\Modules\System\UserManagement\Providers;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class UserManagementServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Relation::morphMap(['user' => User::class]);
    }
}
