<?php

namespace App\Core\Tables;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class SavedTableView extends Model
{
    use HasUlids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['definition' => 'array', 'is_default' => 'boolean'];
    }
}
