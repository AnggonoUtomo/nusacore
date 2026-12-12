<?php

namespace App\Modules\System\AuditLog\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::saving(fn () => throw new \LogicException('Catatan audit tidak dapat disunting.'));
        static::deleting(fn () => throw new \LogicException('Catatan audit tidak dapat dihapus melalui model.'));
    }
}
