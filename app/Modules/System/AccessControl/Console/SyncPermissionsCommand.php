<?php

namespace App\Modules\System\AccessControl\Console;

use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use Illuminate\Console\Command;

class SyncPermissionsCommand extends Command
{
    protected $signature = 'nusacore:permissions-sync {--dry-run : Tampilkan perubahan tanpa menulis data}';

    protected $description = 'Sinkronkan izin dari manifest kode tanpa menghapus izin atau penugasan lama.';

    public function handle(SyncPermissionRegistry $sync): int
    {
        $result = $sync->execute((bool) $this->option('dry-run'));
        $this->info(($result['dry_run'] ? 'Simulasi: ' : 'Sinkronisasi selesai: ').count($result['added']).' izin baru, '.count($result['legacy']).' izin lama dipertahankan.');
        foreach ($result['added'] as $name) {
            $this->line('Baru: '.$name);
        }
        foreach ($result['legacy'] as $name) {
            $this->line('Lama, tidak dihapus: '.$name);
        }

        return self::SUCCESS;
    }
}
