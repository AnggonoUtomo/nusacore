<?php

namespace App\Core\Console\Commands;

use App\Core\Application\Queries\ApplicationVersion;
use Illuminate\Console\Command;
use RuntimeException;

class AboutCommand extends Command
{
    protected $signature = 'nusacore:about {--json : Keluaran versi terstruktur}';

    protected $description = 'Menampilkan versi fondasi, cetak biru dan skema tanpa mengubah sistem.';

    public function handle(ApplicationVersion $version): int
    {
        try {
            $metadata = $version->read();
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        if ($this->option('json')) {
            $this->line(json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        } else {
            $this->table(['Produk', 'Fondasi', 'Cetak biru', 'Skema'], [array_values($metadata)]);
        }

        return self::SUCCESS;
    }
}
