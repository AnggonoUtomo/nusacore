<?php

namespace App\Modules\System\AuditLog\Application\Actions;

use LogicException;
use Spatie\Activitylog\Actions\CleanActivityLogAction;

class BlockGenericAuditCleanup extends CleanActivityLogAction
{
    public function execute(int $maxAgeInDays, ?string $logName = null): int
    {
        throw new LogicException('Pembersihan generik audit dinonaktifkan. Gunakan simulasi nusacore:audit-logs-prune dan persetujuan retensi khusus.');
    }
}
