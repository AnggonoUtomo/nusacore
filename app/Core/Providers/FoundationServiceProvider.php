<?php

namespace App\Core\Providers;

use App\Core\ApplicationShell\Providers\ApplicationShellServiceProvider;
use App\Core\Console\Commands\SetupCommand;
use App\Core\Media\Providers\MediaServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Inertia\Ssr\SsrRenderFailed;
use LogicException;

class FoundationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Daftar eksplisit untuk fondasi; penemuan registri lengkap adalah VS-015.
        $loaded = [];
        foreach (['UserManagement', 'AccessControl', 'LoginLog', 'AuditLog', 'Identity', 'GlobalSettings', 'Impersonation'] as $name) {
            $manifest = require app_path('Modules/System/'.$name.'/module.php');
            if (! $manifest['enabled']) {
                continue;
            }
            if (isset($loaded[$manifest['key']]) || array_diff($manifest['dependencies'], array_keys($loaded))) {
                throw new LogicException('Manifest fondasi memiliki kunci/dependensi yang tidak valid.');
            }
            $loaded[$manifest['key']] = true;
            foreach ($manifest['providers'] as $provider) {
                $this->app->register($provider);
            }
        }
        $this->app->register(ApplicationShellServiceProvider::class);
        $this->app->register(MediaServiceProvider::class);
    }

    public function boot(): void
    {
        $this->commands([SetupCommand::class]);
        Event::listen(SsrRenderFailed::class, function (): void {
            // Jangan mencatat props, URL pribadi, atau teks kesalahan mentah.
            Log::warning('Perenderan SSR gagal; respons memakai perenderan klien.');
        });
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->call(static function (): void {
                file_put_contents(storage_path('app/private/scheduler-heartbeat'), (string) time(), LOCK_EX);
            })->name('nusacore:scheduler-heartbeat')->everyMinute();
        });
    }
}
