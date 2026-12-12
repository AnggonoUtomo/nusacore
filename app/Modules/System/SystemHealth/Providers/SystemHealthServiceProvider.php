<?php

namespace App\Modules\System\SystemHealth\Providers;

use App\Modules\System\SystemHealth\Application\Queries\SystemDiagnostics;
use App\Modules\System\SystemHealth\Console\DoctorCommand;
use App\Modules\System\SystemHealth\Policies\HealthPolicy;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class SystemHealthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(SystemDiagnostics::class, HealthPolicy::class);
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->commands([DoctorCommand::class]);
        Event::listen(Looping::class, function (Looping $event): void {
            // Bukti berasal dari pekerja yang benar-benar berputar, bukan dari probe.
            @file_put_contents(storage_path('app/private/queue-heartbeat.json'), json_encode([
                'connection' => $event->connectionName, 'queue' => $event->queue, 'observed_at' => time(),
            ]), LOCK_EX);
        });
    }
}
