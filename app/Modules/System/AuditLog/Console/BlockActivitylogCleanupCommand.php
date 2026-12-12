<?php

namespace App\Modules\System\AuditLog\Console;

use Illuminate\Console\Command;

class BlockActivitylogCleanupCommand extends Command
{
    protected $signature = 'activitylog:clean {log? : Nama log} {--days= : Usia catatan} {--force : Tetap tidak mengizinkan pembersihan generik}';

    protected $description = 'Menolak pembersihan generik agar audit kritis tetap terlindungi.';

    public function handle(): int
    {
        $this->error('Pembersihan generik audit dinonaktifkan. Gunakan simulasi nusacore:audit-logs-prune dan prosedur retensi yang disetujui.');

        return self::FAILURE;
    }
}
