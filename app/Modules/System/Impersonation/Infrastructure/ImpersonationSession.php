<?php

namespace App\Modules\System\Impersonation\Infrastructure;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ImpersonationSession extends Model
{
    use HasUlids;

    public $timestamps = false;

    // PostgreSQL harus menerima offset UTC, termasuk saat zona sesi basis data berbeda.
    protected $dateFormat = 'Y-m-d H:i:sP';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['reason' => 'encrypted', 'started_at' => 'immutable_datetime', 'expires_at' => 'immutable_datetime', 'ended_at' => 'immutable_datetime', 'client_context' => 'array'];
    }
}
