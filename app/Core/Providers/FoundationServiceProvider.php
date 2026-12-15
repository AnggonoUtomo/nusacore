<?php

namespace App\Core\Providers;

use App\Core\Console\Commands\AboutCommand;
use App\Core\Console\Commands\ReadinessCommand;
use App\Core\Console\Commands\RuntimeCommand;
use App\Core\Console\Commands\SetupCommand;
use App\Core\Features\ModuleAvailability;
use App\Core\Modules\ModuleCatalog;
use App\Core\Support\ApplicationDataLock;
use App\Core\Support\MigrationPaths;
use App\Modules\System\AuditLog\Console\BlockActivitylogCleanupCommand;
use App\Modules\System\SystemHealth\Console\DoctorCommand;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobPopping;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\WorkerIdle;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Inertia\Ssr\SsrRenderFailed;

class FoundationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(ModuleCatalog::class);
        foreach (app(ModuleCatalog::class)->all() as $key => $manifest) {
            if (! app(ModuleAvailability::class)->active($key)) {
                continue;
            }
            foreach ($manifest['providers'] as $provider) {
                $this->app->register($provider);
            }
        }
    }

    public function boot(): void
    {
        $jobLock = null;
        $acquireJob = function () use (&$jobLock): void {
            if (! is_resource($jobLock)) {
                $jobLock = app(ApplicationDataLock::class)->acquire();
            }
        };
        $releaseJob = function () use (&$jobLock): void {
            app(ApplicationDataLock::class)->release($jobLock);
            $jobLock = null;
        };
        // Fence reservation as well as execution: a worker waiting for a restore
        // must pop from the restored database, never retain a pre-restore payload.
        Event::listen(JobPopping::class, $acquireJob);
        Event::listen(JobProcessing::class, $acquireJob);
        Event::listen(JobProcessed::class, $releaseJob);
        Event::listen(JobExceptionOccurred::class, $releaseJob);
        Event::listen(WorkerIdle::class, $releaseJob);
        $this->loadMigrationsFrom(app(MigrationPaths::class)->directories());
        $this->commands([SetupCommand::class, AboutCommand::class, DoctorCommand::class, BlockActivitylogCleanupCommand::class, RuntimeCommand::class, ReadinessCommand::class]);
        // Rute cache Laravel baru dimuat pada callback boot terakhir. Validasi
        // dilakukan saat koleksi sudah lengkap, sebelum handler/command bekerja.
        $validateRoutes = function (): void {
            Route::getRoutes()->refreshNameLookups();
            app(ModuleCatalog::class)->validateNavigation(fn ($name) => Route::has($name));
        };
        Event::listen(RouteMatched::class, $validateRoutes);
        Event::listen(CommandStarting::class, $validateRoutes);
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
