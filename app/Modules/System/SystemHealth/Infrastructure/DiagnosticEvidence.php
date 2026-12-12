<?php

namespace App\Modules\System\SystemHealth\Infrastructure;

class DiagnosticEvidence
{
    public function json(string $name): ?array
    {
        $path = storage_path('app/private/'.$name.'.json');
        if (! is_file($path) || filesize($path) > 16384 || ! is_readable($path)) {
            return null;
        }
        $value = json_decode((string) @file_get_contents($path), true);

        return is_array($value) ? $value : null;
    }

    public function scheduler(): ?int
    {
        $path = storage_path('app/private/scheduler-heartbeat');
        if (! is_file($path) || filesize($path) > 32 || ! is_readable($path)) {
            return null;
        }
        $value = trim((string) @file_get_contents($path));

        return ctype_digit($value) ? (int) $value : null;
    }
}
