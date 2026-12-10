<?php

namespace App\Core\Tables;

use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

class BuildTableExport implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 60;

    public function __construct(public string $owner, public string $exportId, public string $tableId, public array $state) {}

    public function handle(TableExports $exports): void
    {
        $exports->build($this->owner, $this->exportId, $this->tableId, $this->state);
    }

    public function failed(?\Throwable $exception): void
    {
        // Tidak mencatat isi kueri/kolom pesan pada log kegagalan.
        $key = app(TableExports::class)->key($this->owner, $this->exportId);
        $metadata = Cache::get($key);
        if ($metadata) {
            Cache::put($key, [...$metadata, 'status' => 'failed'], max(1, $metadata['expires_at'] - now()->timestamp));
        }
    }
}
