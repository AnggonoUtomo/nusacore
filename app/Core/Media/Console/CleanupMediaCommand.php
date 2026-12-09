<?php

namespace App\Core\Media\Console;

use App\Core\Media\Services\OwnedMediaFiles;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

final class CleanupMediaCommand extends Command
{
    protected $signature = 'nusacore:media-cleanup {--dry-run : Periksa tanpa menghapus} {--execute : Hapus kandidat setelah konfirmasi}';

    protected $description = 'Memeriksa media yatim milik NusaCore dengan masa aman 24 jam.';

    public function handle(OwnedMediaFiles $files): int
    {
        $execute = (bool) $this->option('execute');
        if ($execute && ($this->option('dry-run') || ! app()->environment(['local', 'testing']) || ! $this->input->isInteractive())) {
            $this->error('Eksekusi hanya diizinkan secara interaktif pada lingkungan lokal/pengujian, tanpa --dry-run.');

            return self::FAILURE;
        }
        if ($execute && ! $this->confirm('Hapus berkas yatim milik NusaCore yang melewati 24 jam?')) {
            $this->info('Pembersihan dibatalkan; tidak ada berkas dihapus.');

            return self::SUCCESS;
        }
        $cutoff = now()->subDay();
        $orphans = $retired = $deleted = $failed = $checked = 0;
        $disk = Storage::disk(OwnedMediaFiles::DISK);
        foreach ($disk->getDriver()->listContents('', false) as $item) {
            if (! $item->isDir()) {
                continue;
            }
            $checked++;
            $uuid = $item->path();
            $marker = $files->marker($uuid);
            if (! $marker || $marker['created_at'] > $cutoff->timestamp || Media::where('uuid', $uuid)->exists()) {
                continue;
            }
            $orphans++;
            if ($execute) {
                try {
                    $files->removeOrphan($uuid) ? $deleted++ : $failed++;
                } catch (Throwable) {
                    $failed++;
                }
            }
        }
        Media::where('disk', OwnedMediaFiles::DISK)->whereNotNull('custom_properties->retired_at')->where('updated_at', '<=', $cutoff)
            ->chunkById(100, function ($items) use ($files, $execute, &$retired, &$deleted, &$failed) {
                foreach ($items as $media) {
                    if (! $files->marker($media->uuid)) {
                        continue;
                    }
                    $retired++;
                    if ($execute) {
                        try {
                            $media->delete();
                            $files->removeOrphan($media->uuid) ? $deleted++ : $failed++;
                        } catch (Throwable) {
                            $failed++;
                        }
                    }
                }
            });
        $this->info(($execute ? 'Eksekusi' : 'Simulasi').' pembersihan media.');
        $this->line("Direktori diperiksa: {$checked}.");
        $this->line("Kandidat yatim: {$orphans}; media lama: {$retired}; dihapus: {$deleted}; gagal: {$failed}.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
