<?php

namespace App\Modules\System\LoginLog\Console;

use App\Modules\System\LoginLog\Application\Actions\PruneLoginLogs;
use Illuminate\Console\Command;

class PruneLoginLogsCommand extends Command
{
    protected $signature = 'nusacore:login-logs-prune {--dry-run : Hanya simulasi} {--apply : Hapus catatan nonkritis yang memenuhi retensi} {--confirm= : Konfirmasi HAPUS_LOG_MASUK_NONKRITIS}';

    protected $description = 'Melaporkan retensi Log Masuk; penghapusan nyata memerlukan opsi dan konfirmasi tegas.';

    public function handle(PruneLoginLogs $action): int
    {
        if ($this->option('apply') && ($this->option('dry-run') || $this->option('confirm') !== 'HAPUS_LOG_MASUK_NONKRITIS')) {
            $this->error('Penghapusan memerlukan --apply dan --confirm=HAPUS_LOG_MASUK_NONKRITIS, tanpa --dry-run.');

            return self::FAILURE;
        }
        $result = $action->execute((bool) $this->option('apply'));
        $this->table(['Mode', 'Retensi (hari)', 'Batas UTC', 'Layak', 'Dilindungi', 'Dihapus', 'Batas per proses'], [array_values($result)]);

        return self::SUCCESS;
    }
}
