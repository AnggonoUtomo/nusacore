<?php

namespace App\Modules\System\AuditLog\Infrastructure;

use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\AuditLog\Infrastructure\Persistence\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use LogicException;
use Spatie\Activitylog\Actions\LogActivityAction;

class SpatieAuditAction extends LogActivityAction
{
    protected function save(Model $activity): void
    {
        $row = $activity->getProperty('nusacore');
        if (! $activity instanceof AuditLog || ! is_array($row) || array_diff(array_keys($row), RecordAudit::FIELDS) || array_diff(RecordAudit::FIELDS, array_keys($row)) || ! Str::isUlid($row['id'] ?? null)) {
            throw new LogicException('Gunakan pencatat audit NusaCore dengan identitas dan nilai yang telah disaring.');
        }
        // Buang atribut konvensional paket; hanya kolom kontrak lama disimpan.
        $activity->setRawAttributes($row);
        // Wajib sinkron pada koneksi/transaksi yang sama, sekalipun buffering paket diubah.
        $activity->saveOrFail();
    }
}
