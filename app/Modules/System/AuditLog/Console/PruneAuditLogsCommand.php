<?php

namespace App\Modules\System\AuditLog\Console;

use App\Modules\System\AuditLog\Application\Actions\PruneAuditLogs;
use Illuminate\Console\Command;

class PruneAuditLogsCommand extends Command
{
    protected $signature = 'nusacore:audit-logs-prune {--dry-run : Hanya simulasi} {--apply : Hapus catatan operasional nonkritis} {--confirm= : Konfirmasi HAPUS_LOG_AUDIT_NONKRITIS}';

    protected $description = 'Melaporkan retensi Log Audit; catatan kritis selalu dilindungi.';

    public function handle(PruneAuditLogs $action): int
    {
        if ($this->option('apply') && ($this->option('dry-run') || $this->option('confirm') !== 'HAPUS_LOG_AUDIT_NONKRITIS')) {
            $this->error('Penghapusan memerlukan --apply dan --confirm=HAPUS_LOG_AUDIT_NONKRITIS, tanpa --dry-run.');

            return self::FAILURE;
        }
        $this->table(['Mode', 'Retensi (hari)', 'Batas UTC', 'Layak', 'Dilindungi', 'Dihapus', 'Batas per proses'], [array_values($action->execute((bool) $this->option('apply')))]);

        return self::SUCCESS;
    }
}
