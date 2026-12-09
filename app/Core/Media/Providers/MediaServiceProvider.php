<?php

namespace App\Core\Media\Providers;

use App\Core\Media\Console\CleanupMediaCommand;
use App\Core\Media\Contracts\ManageMediaAttachment;
use App\Core\Media\Services\SpatieMediaAttachments;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

final class MediaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ManageMediaAttachment::class, SpatieMediaAttachments::class);
    }

    public function boot(): void
    {
        $this->commands([CleanupMediaCommand::class]);
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('nusacore:media-cleanup --dry-run')->daily()->withoutOverlapping()
                ->appendOutputTo(storage_path('logs/media-cleanup.log'));
        });
    }
}
