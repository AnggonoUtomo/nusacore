<?php

namespace App\Modules\System\AuditLog\Application\Queries;

use App\Modules\System\GlobalSettings\Domain\SettingsRegistry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

class AuditLogData
{
    public const MODULES = ['UserManagement' => 'Pengguna', 'AccessControl' => 'Role & permission', 'GlobalSettings' => 'Pengaturan Global', 'Identity' => 'Identitas', 'ApplicationShell' => 'Kerangka aplikasi', 'LoginLog' => 'Log Masuk', 'AuditLog' => 'Log Audit', 'Impersonation' => 'Impersonasi'];

    public const SUBJECTS = ['user' => 'Pengguna', 'role' => 'Peran', 'permission_registry' => 'Registri izin', 'global_settings' => 'Pengaturan global', 'backups' => 'Backup & Restore', 'personal_access_token' => 'Token API', 'notification' => 'Notifikasi', 'table_export' => 'Ekspor tabel', 'login_log_retention' => 'Retensi Log Masuk', 'audit_log_retention' => 'Retensi Log Audit', 'impersonation_session' => 'Sesi impersonasi'];

    public const OPERATIONAL = ['notifications.marked_read', 'tables.exported'];

    public static function events(): array
    {
        return [...ActivityPresentation::EVENTS, 'login_logs.pruned' => 'Log Masuk nonkritis dibersihkan', 'audit_logs.pruned' => 'Log Audit nonkritis dibersihkan', 'impersonation.started' => 'Impersonasi dimulai', 'impersonation.stopped' => 'Impersonasi dihentikan', 'impersonation.expired' => 'Impersonasi berakhir'];
    }

    public function protected(object $row): bool
    {
        $context = $this->json($row->context);

        return ! in_array($row->event, self::OPERATIONAL, true) || ($context['critical'] ?? null) !== false || $row->module !== 'ApplicationShell' || $row->impersonation_session_id !== null || $row->actor_id === null || $row->actor_id !== $row->effective_actor_id;
    }

    public function json(?string $value): array
    {
        $decoded = json_decode($value ?? '{}', true);

        return is_array($decoded) ? $decoded : [];
    }

    public function for(object $row, bool $detail = false): array
    {
        $result = ['id' => $row->id, 'created_at' => CarbonImmutable::parse($row->created_at, 'UTC')->utc()->toIso8601String(),
            'original_actor' => $row->original_name ? mb_substr($row->original_name, 0, 120) : 'Aktor tidak tersedia',
            'effective_actor' => $row->effective_name ? mb_substr($row->effective_name, 0, 120) : 'Aktor tidak tersedia',
            'actors_differ' => $row->actor_id !== $row->effective_actor_id,
            'event' => self::events()[$row->event] ?? 'Kejadian lain', 'module' => self::MODULES[$row->module] ?? 'Modul lain',
            'subject' => self::SUBJECTS[$row->subject_type] ?? 'Subjek lain',
            'source' => ['web' => 'Web', 'api' => 'API', 'console' => 'CLI', 'cli' => 'CLI'][$row->source] ?? 'Sistem',
            'critical' => $this->protected($row), 'impersonation' => $row->impersonation_session_id !== null];
        if ($detail) {
            $result['subject_id'] = Str::isUlid($row->subject_id) ? $row->subject_id : null;
            $result['session_id'] = Str::isUlid($row->impersonation_session_id ?? '') ? $row->impersonation_session_id : null;
            $result['changes'] = $this->changes($row);
        }

        return $result;
    }

    private function changes(object $row): array
    {
        // Daftar izin berbasis kejadian; jangan menserialisasi JSON/kunci bebas dari log historis.
        $before = $this->json($row->old_values);
        $after = $this->json($row->new_values);
        $changes = [];
        if ($row->module === 'UserManagement' && str_starts_with($row->event, 'users.')) {
            foreach (['name' => 'Nama', 'email' => 'Email', 'is_active' => 'Status aktif', 'deleted_at' => 'Penghapusan sementara', 'avatar' => 'Avatar'] as $key => $label) {
                if (! array_key_exists($key, $before) && ! array_key_exists($key, $after)) {
                    continue;
                }
                $format = fn ($values) => ! array_key_exists($key, $values) ? 'Tidak dicatat' : ($key === 'is_active' && is_bool($values[$key]) ? ($values[$key] ? 'Aktif' : 'Nonaktif') : ($values[$key] === null ? 'Tidak tersedia' : 'Tercatat; isi pribadi disamarkan'));
                $changes[] = ['label' => $label, 'before' => $format($before), 'after' => $format($after)];
            }
        } elseif ($row->module === 'GlobalSettings' && str_starts_with($row->event, 'backups.')) {
            $changes[] = ['label' => 'Backup & Restore', 'before' => 'Operasi sebelumnya dicatat', 'after' => 'Arsip dan rincian pemulihan hanya tersedia bagi super-system'];
        } elseif ($row->module === 'GlobalSettings' && $row->event === 'settings.updated') {
            $definitions = app(SettingsRegistry::class)->definitions();
            foreach ($definitions as $key => $definition) {
                if (array_key_exists($key, $before) || array_key_exists($key, $after)) {
                    $changes[] = ['label' => $definition['label'], 'before' => array_key_exists($key, $before) ? 'Nilai sebelumnya tercatat' : 'Tidak dicatat', 'after' => array_key_exists($key, $after) ? 'Diperbarui' : 'Tidak dicatat'];
                }
            }
        } elseif (in_array($row->event, ['roles.created', 'roles.updated', 'roles.deleted', 'roles.assigned', 'permissions.synced'], true) && $row->module === 'AccessControl') {
            $changes[] = ['label' => 'Pengendalian akses', 'before' => 'Keadaan sebelumnya dicatat', 'after' => 'Akses diperbarui; rincian identitas dan daftar bebas disamarkan'];
        } elseif ($row->event === 'tables.exported' && $row->module === 'ApplicationShell') {
            if (($after['format'] ?? null) === 'csv') {
                $changes[] = ['label' => 'Format', 'before' => 'Belum tersedia', 'after' => 'CSV'];
            }
            if (is_int($after['row_count'] ?? null) && $after['row_count'] >= 0 && $after['row_count'] <= 10000) {
                $changes[] = ['label' => 'Jumlah baris', 'before' => 'Belum tersedia', 'after' => (string) $after['row_count']];
            }
        } elseif ($row->event === 'notifications.marked_read' && $row->module === 'ApplicationShell' && ($after['read'] ?? null) === true) {
            $changes[] = ['label' => 'Status baca', 'before' => 'Belum dibaca', 'after' => 'Sudah dibaca'];
        }

        return $changes;
    }
}
