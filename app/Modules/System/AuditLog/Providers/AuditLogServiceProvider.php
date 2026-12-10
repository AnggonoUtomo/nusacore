<?php

namespace App\Modules\System\AuditLog\Providers;

use App\Modules\System\AuditLog\Policies\ActivityTimelinePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuditLogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('audit.viewOwnTimeline', [ActivityTimelinePolicy::class, 'view']);
    }
}
