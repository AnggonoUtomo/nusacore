<?php

namespace App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class GlobalSetting extends Model
{
    use HasUlids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['value' => 'json', 'is_public' => 'boolean', 'is_editable' => 'boolean'];
    }
}
