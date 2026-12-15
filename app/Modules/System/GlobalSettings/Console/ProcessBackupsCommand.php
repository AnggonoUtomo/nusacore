<?php

namespace App\Modules\System\GlobalSettings\Console;

use App\Modules\System\GlobalSettings\Application\BackupManager;
use App\Modules\System\GlobalSettings\Infrastructure\Backup\BackupFailure;
use Illuminate\Console\Command;

class ProcessBackupsCommand extends Command
{
    protected $signature = 'nusacore:backups';

    protected $description = 'Memproses satu backup/restore yang disetujui atau backup harian yang jatuh tempo';

    public function handle(BackupManager $manager): int
    {
        try {
            $manager->tick();
        } catch (BackupFailure $error) {
            $this->warn($error->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
