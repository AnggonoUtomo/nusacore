<?php

namespace App\Modules\System\AuditLog\Application\Actions;

use App\Modules\System\AuditLog\Infrastructure\Persistence\Models\AuditLog;
use LogicException;

class RecordAudit
{
    public const FIELDS = ['id', 'actor_id', 'effective_actor_id', 'impersonation_session_id', 'source', 'module', 'event', 'subject_type', 'subject_id', 'old_values', 'new_values', 'context', 'created_at'];

    /** Masukan sudah disaring oleh aksi pemilik; tidak menerima request atau model mentah. */
    public function execute(array $row): AuditLog
    {
        if (array_diff(array_keys($row), self::FIELDS) || array_diff(self::FIELDS, array_keys($row))) {
            throw new LogicException('Struktur catatan audit tidak sesuai kontrak.');
        }
        $activity = activity($row['module'])->byAnonymous()->event($row['event'])->withProperties(['nusacore' => $row])->log($row['event']);
        if (! $activity instanceof AuditLog || ! $activity->exists) {
            throw new LogicException('Audit wajib tersimpan sebelum perubahan diselesaikan.');
        }

        return $activity;
    }
}
