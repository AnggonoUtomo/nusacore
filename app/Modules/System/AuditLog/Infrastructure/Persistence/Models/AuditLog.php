<?php

namespace App\Modules\System\AuditLog\Infrastructure\Persistence\Models;

use Spatie\Activitylog\Models\Activity;

class AuditLog extends Activity
{
    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'string';

    public $guarded = ['*'];

    protected $table = 'audit_logs';

    protected static function booted(): void
    {
        static::saving(function (self $activity): void {
            if ($activity->exists) {
                throw new \LogicException('Catatan audit tidak dapat disunting.');
            }
        });
        static::deleting(fn () => throw new \LogicException('Catatan audit tidak dapat dihapus melalui model.'));
    }
}
