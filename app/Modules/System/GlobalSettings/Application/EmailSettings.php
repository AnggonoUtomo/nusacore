<?php

namespace App\Modules\System\GlobalSettings\Application;

use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\GlobalSetting;
use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\MailSetting;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmailSettings
{
    public function configuration(): array
    {
        $local = app()->environment('local', 'testing');
        $defaults = ['mode' => $local ? 'mailhog' : 'smtp', 'host' => $local ? '127.0.0.1' : config('mail.mailers.smtp.host', ''),
            'port' => $local ? 1025 : (int) config('mail.mailers.smtp.port', 587), 'encryption' => $local ? 'none' : 'tls',
            'username' => $local ? '' : (string) config('mail.mailers.smtp.username'), 'password' => $local ? '' : (string) config('mail.mailers.smtp.password'),
            'from_address' => config('mail.from.address', 'noreply@example.test'), 'from_name' => config('mail.from.name', config('app.name')), 'activation_enabled' => false];

        return array_replace($defaults, Schema::hasTable('mail_settings') ? (MailSetting::find(1)?->payload ?? []) : []);
    }

    public function workspace(): array
    {
        $configuration = $this->configuration();
        $hasPassword = $configuration['password'] !== '';
        unset($configuration['password']);

        return ['config' => $configuration, 'password_set' => $hasPassword, 'version' => $this->version()];
    }

    public function version(): string
    {
        return hash_hmac('sha256', json_encode($this->configuration()), config('app.key'));
    }

    public function update(User $actor, #[\SensitiveParameter] array $input): void
    {
        Gate::forUser($actor)->authorize('manageEmail', GlobalSetting::class);
        $rules = ['version' => ['required', 'string', 'size:64'], 'mode' => ['required', Rule::in(['mailhog', 'smtp'])],
            'host' => ['required', 'string', 'max:253', function ($attribute, $value, $fail): void {
                if (! is_string($value) || (! filter_var($value, FILTER_VALIDATE_IP) && ! preg_match('/\A[a-zA-Z0-9](?:[a-zA-Z0-9.-]*[a-zA-Z0-9])?\z/D', $value))) {
                    $fail('Gunakan nama host atau alamat IP, tanpa URL, jalur atau kredensial.');
                }
            }], 'port' => ['required', 'integer', 'between:1,65535'], 'encryption' => ['required', Rule::in(['none', 'tls', 'ssl'])],
            'username' => ['nullable', 'string', 'max:255', 'not_regex:/[\r\n\x00]/'], 'smtp_password' => ['nullable', 'string', 'max:1024', 'not_regex:/[\r\n\x00]/'],
            'clear_password' => ['required', 'boolean'], 'from_address' => ['required', 'email', 'max:255'],
            'from_name' => ['required', 'string', 'max:120', 'not_regex:/[\r\n\x00]/'], 'activation_enabled' => ['required', 'boolean']];
        $data = Validator::make($input, $rules, ['required' => 'Kolom ini wajib diisi.', 'in' => 'Pilihan tidak sah.', 'integer' => 'Gunakan angka bulat.',
            'between' => 'Port harus antara 1 dan 65535.', 'email' => 'Masukkan alamat email yang sah.', 'max' => 'Isian melebihi batas.', 'not_regex' => 'Karakter kontrol tidak diizinkan.'])->validate();
        if ($unknown = array_diff(array_keys($input), array_keys($rules))) {
            throw ValidationException::withMessages([array_values($unknown)[0] => 'Atribut ini tidak diizinkan.']);
        }
        if ($data['mode'] === 'mailhog' && (! in_array($data['host'], ['127.0.0.1', 'localhost', '::1'], true) || $data['encryption'] !== 'none')) {
            throw ValidationException::withMessages(['host' => 'Profil MailHog lokal memakai loopback dan tanpa TLS.']);
        }
        if ($data['mode'] === 'smtp' && $data['encryption'] === 'none' && ! in_array($data['host'], ['127.0.0.1', 'localhost', '::1'], true)) {
            throw ValidationException::withMessages(['encryption' => 'SMTP jaringan memerlukan STARTTLS atau TLS langsung.']);
        }
        if ($data['clear_password'] && ($data['smtp_password'] ?? '') !== '') {
            throw ValidationException::withMessages(['smtp_password' => 'Pilih mengganti atau menghapus password, bukan keduanya.']);
        }
        DB::transaction(function () use ($actor, $data): void {
            DB::select('SELECT pg_advisory_xact_lock(642017)');
            $locked = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($locked)->authorize('manageEmail', GlobalSetting::class);
            if (! hash_equals($this->version(), $data['version'])) {
                throw ValidationException::withMessages(['version' => 'Pengaturan email telah berubah. Muat ulang sebelum menyimpan.']);
            }
            $before = $this->configuration();
            $payload = array_intersect_key($data, $before);
            $payload['port'] = (int) $payload['port'];
            $payload['username'] = $payload['username'] ?? '';
            $payload['password'] = $data['clear_password'] ? '' : (($data['smtp_password'] ?? '') !== '' ? $data['smtp_password'] : $before['password']);
            MailSetting::updateOrCreate(['id' => 1], ['payload' => $payload, 'updated_by' => $locked->id]);
            $fields = array_keys(array_filter($payload, fn ($value, $key) => $before[$key] !== $value, ARRAY_FILTER_USE_BOTH));
            app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $locked->id, 'effective_actor_id' => $locked->id, 'impersonation_session_id' => null,
                'source' => 'web', 'module' => 'GlobalSettings', 'event' => 'settings.email_updated', 'subject_type' => 'global_settings', 'subject_id' => 'mail-settings',
                'old_values' => null, 'new_values' => json_encode(['fields' => $fields]), 'context' => json_encode(['critical' => true]), 'created_at' => now()]);
        });
    }
}
