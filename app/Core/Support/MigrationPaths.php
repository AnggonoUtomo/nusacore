<?php

namespace App\Core\Support;

class MigrationPaths
{
    public function directories(?string $root = null): array
    {
        $root ??= base_path();

        return array_values(array_filter([
            $root.'/app/Core/database/migrations',
            ...glob($root.'/app/Core/*/database/migrations', GLOB_ONLYDIR),
            ...glob($root.'/app/Modules/*/*/database/migrations', GLOB_ONLYDIR),
        ], is_dir(...)));
    }

    public function files(?string $root = null): array
    {
        $root ??= base_path();

        return app('migrator')->getMigrationFiles([$root.'/database/migrations', ...$this->directories($root)]);
    }
}
