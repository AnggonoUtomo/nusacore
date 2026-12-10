<?php

namespace App\Modules\System\GlobalSettings\Domain;

use App\Core\ApplicationShell\Domain\UiPreferences;
use App\Core\Features\FeatureRegistry;
use App\Core\Tables\TableSettings;
use Illuminate\Validation\ValidationException;

class SettingsRegistry
{
    public const GROUPS = ['appearance' => 'Tampilan', 'tables' => 'Tabel dan pencarian', 'security' => 'Keamanan', 'logs' => 'Retensi log', 'features' => 'Penanda fitur'];

    public function definitions(): array
    {
        $items = [
            'ui.theme' => ['appearance', 'Tema bawaan', 'enum', 'light', true, ['light' => 'Terang', 'dark' => 'Gelap'], 'Berlaku bagi pengguna tanpa preferensi pribadi.'],
            'ui.accent' => ['appearance', 'Aksen bawaan', 'enum', 'default', true, UiPreferences::ACCENTS, 'Preferensi aksen pribadi tetap diutamakan.'],
            'ui.table.search_min_chars' => ['tables', 'Minimum karakter pencarian', 'integer', config('ui.table.search_min_chars'), true, [1, 10], 'Pencarian dimulai setelah 1–10 karakter.'],
            'ui.table.search_debounce_ms' => ['tables', 'Jeda pencarian (ms)', 'integer', config('ui.table.search_debounce_ms'), true, [100, 2000], 'Tunggu 100–2000 milidetik sebelum mengirim pencarian.'],
            'ui.table.page_size_default' => ['tables', 'Baris per halaman bawaan', 'integer', config('ui.table.page_size_default'), true, [1, 100], 'Harus termasuk pilihan ukuran halaman.'],
            'ui.table.page_size_options' => ['tables', 'Pilihan baris per halaman', 'integer_array', config('ui.table.page_size_options'), true, [], 'Pisahkan dengan koma; 1–100, terurut, unik, maksimal sepuluh pilihan.'],
            'ui.table.show_total_records' => ['tables', 'Tampilkan total baris', 'boolean', config('ui.table.show_total_records'), true, [], 'Menampilkan jumlah data pada paginasi.'],
            'security.impersonation.max_minutes' => ['security', 'Durasi maksimum impersonasi (menit)', 'integer', 15, false, [1, 15], 'Batas server tetap 15 menit. Digunakan setelah modul impersonasi tersedia.'],
            'logs.audit.retention_days' => ['logs', 'Retensi audit biasa (hari)', 'integer', 365, false, [1, 3650], 'Log kritis dikecualikan. Pengaturan ini tidak menjalankan pembersihan otomatis.'],
            'logs.login.retention_days' => ['logs', 'Retensi log masuk (hari)', 'integer', 180, false, [1, 3650], 'Pembersihan log disediakan pada tahap pengelolaan log berikutnya.'],
        ];
        $result = [];
        foreach ($items as $key => [$group, $label, $type, $default, $public, $options, $description]) {
            $result[$key] = compact('key', 'group', 'label', 'type', 'default', 'options', 'description') + ['public' => $public, 'editable' => true];
        }
        foreach (app(FeatureRegistry::class)->definitions() as $name => $feature) {
            $key = 'features.'.$name;
            $result[$key] = ['key' => $key, 'group' => 'features', 'label' => $feature['label'], 'type' => 'boolean', 'default' => $feature['default'],
                'options' => [], 'description' => $feature['description'], 'public' => false, 'editable' => $feature['editable']];
        }

        return $result;
    }

    public function validate(array $values): array
    {
        $definitions = $this->definitions();
        foreach ($values as $key => $value) {
            $d = $definitions[$key] ?? null;
            $valid = $d && match ($d['type']) {
                'integer' => is_int($value) && $value >= $d['options'][0] && $value <= $d['options'][1],
                'boolean' => is_bool($value),
                'enum' => is_string($value) && array_key_exists($value, $d['options']),
                'integer_array' => is_array($value) && array_is_list($value) && count($value) > 0 && count($value) <= 10
                    && count(array_unique($value, SORT_REGULAR)) === count($value)
                    && ! array_filter($value, fn ($item) => ! is_int($item) || $item < 1 || $item > 100),
                default => false,
            };
            if (! $valid) {
                throw ValidationException::withMessages(['values.'.$key => ($d['label'] ?? 'Kunci pengaturan').' tidak sah. Periksa tipe dan batas nilai.']);
            }
        }
        $table = [];
        foreach ($values as $key => $value) {
            if (str_starts_with($key, 'ui.table.')) {
                $table[substr($key, 9)] = $value;
            }
        }
        try {
            app(TableSettings::class)->validate($table);
        } catch (ValidationException $exception) {
            $errors = [];
            foreach ($exception->errors() as $key => $messages) {
                $errors['values.ui.table.'.$key] = $messages;
            }
            throw ValidationException::withMessages($errors);
        }

        return $values;
    }
}
