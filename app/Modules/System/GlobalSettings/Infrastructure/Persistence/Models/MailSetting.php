<?php

namespace App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Hidden(['payload'])]
class MailSetting extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['payload' => 'encrypted:array'];
    }
}
