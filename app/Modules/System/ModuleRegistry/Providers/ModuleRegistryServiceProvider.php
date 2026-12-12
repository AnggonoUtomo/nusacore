<?php

namespace App\Modules\System\ModuleRegistry\Providers;

use App\Core\Modules\ModuleCatalog;
use App\Modules\System\ModuleRegistry\Policies\ModulePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class ModuleRegistryServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(ModuleCatalog::class, ModulePolicy::class);
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->loadRoutesFrom(__DIR__.'/../Routes/api.php');
    }
}
