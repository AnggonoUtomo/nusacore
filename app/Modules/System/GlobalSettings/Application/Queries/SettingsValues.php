<?php

namespace App\Modules\System\GlobalSettings\Application\Queries;

use App\Modules\System\GlobalSettings\Domain\SettingsRegistry;
use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\GlobalSetting;
use Illuminate\Support\Facades\Schema;

class SettingsValues
{
    private ?array $values = null;

    public function all(): array
    {
        if ($this->values === null) {
            $definitions = app(SettingsRegistry::class)->definitions();
            $this->values = array_column($definitions, 'default', 'key');
            if (Schema::hasTable('global_settings')) {
                foreach (GlobalSetting::whereIn('key', array_keys($definitions))->get(['key', 'value']) as $row) {
                    // Editabilitas/visibilitas berasal dari kode, bukan metadata yang dapat tertinggal di DB.
                    if ($definitions[$row->key]['editable']) {
                        $this->values[$row->key] = $row->value;
                    }
                }
            }
            app(SettingsRegistry::class)->validate($this->values);
        }

        return $this->values;
    }

    public function get(string $key): mixed
    {
        return $this->all()[$key] ?? null;
    }

    public function version(): string
    {
        return hash('sha256', json_encode($this->all()));
    }

    public function forget(): void
    {
        $this->values = null;
    }
}
