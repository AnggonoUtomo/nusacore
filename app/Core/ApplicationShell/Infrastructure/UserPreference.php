<?php

namespace App\Core\ApplicationShell\Infrastructure;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class UserPreference extends Model
{
    use HasUlids;

    protected $fillable = ['user_id', 'theme', 'accent', 'sidebar_collapsed'];

    protected function casts(): array
    {
        return ['sidebar_collapsed' => 'boolean', 'preferences' => 'array'];
    }
}
