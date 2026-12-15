<?php

namespace App\Modules\System\AuditLog\Application\Queries;

use Carbon\CarbonImmutable;

class ActivityPresentation
{
    public const EVENTS = ['settings.updated' => 'Pengaturan global diperbarui', 'roles.created' => 'Peran dibuat', 'roles.updated' => 'Peran diperbarui', 'roles.deleted' => 'Peran dihapus', 'roles.assigned' => 'Penugasan peran diperbarui', 'permissions.synced' => 'Definisi izin disinkronkan', 'users.created' => 'Pengguna dibuat', 'users.updated' => 'Pengguna diperbarui', 'users.profile_updated' => 'Profil diperbarui', 'users.deleted' => 'Pengguna dihapus sementara', 'users.restored' => 'Pengguna dipulihkan', 'token.created' => 'Token API diterbitkan', 'token.revoked' => 'Token API dicabut',
        'notifications.marked_read' => 'Notifikasi ditandai dibaca', 'tables.exported' => 'Tabel diekspor',
        'backups.manual_requested' => 'Backup manual diminta', 'backups.automatic_requested' => 'Backup otomatis diminta', 'backups.restore_requested' => 'Restore diminta',
        'backups.manual_completed' => 'Backup manual selesai', 'backups.automatic_completed' => 'Backup otomatis selesai', 'backups.restore_completed' => 'Restore selesai',
        'backups.schedule_updated' => 'Jadwal backup diperbarui', 'backups.imported' => 'Arsip backup diunggah', 'backups.downloaded' => 'Arsip backup diunduh',
        'backups.restore_started' => 'Pemulihan data dimulai', 'backups.restored' => 'Data backup dipulihkan', 'backups.failed' => 'Operasi backup atau restore gagal',
        'identity.demo_password_rotated' => 'Kata sandi demo diperbarui',
        'identity.password_changed' => 'Password akun diubah', 'identity.verification_sent' => 'Email verifikasi dikirim',
        'identity.verification_delivery_failed' => 'Email verifikasi belum terkirim', 'identity.email_verified' => 'Email akun diverifikasi',
        'settings.email_updated' => 'Konfigurasi email diperbarui'];

    public function from(object $row, string $viewer): array
    {
        $values = json_decode($row->new_values ?? '{}', true);
        $values = is_array($values) ? $values : [];
        $changes = [];
        if (str_starts_with($row->event, 'backups.')) {
            $changes[] = ['label' => 'Backup & Restore', 'after' => 'Operasi dicatat; arsip dan rincian hanya tersedia bagi super-system'];
        } elseif ($row->event === 'settings.email_updated') {
            $changes[] = ['label' => 'Email & Aktivasi', 'after' => 'Konfigurasi diperbarui; kredensial dirahasiakan'];
        } elseif ($row->event === 'identity.password_changed') {
            $changes[] = ['label' => 'Kredensial', 'after' => 'Password diperbarui; sesi lain dan token API dicabut'];
        } elseif (in_array($row->event, ['identity.verification_sent', 'identity.verification_delivery_failed', 'identity.email_verified'], true)) {
            $changes[] = ['label' => 'Verifikasi email', 'after' => 'Status dicatat; tautan aktivasi tidak ditampilkan'];
        } elseif ($row->event === 'settings.updated') {
            $changes[] = ['label' => 'Pengaturan global', 'after' => 'Diperbarui; rincian hanya tersedia bagi administrator berwenang'];
        } elseif (str_starts_with($row->event, 'roles.') || $row->event === 'permissions.synced') {
            $changes[] = ['label' => 'Pengendalian akses', 'after' => 'Diperbarui; rincian hanya tersedia bagi administrator berwenang'];
        } elseif (str_starts_with($row->event, 'users.')) {
            foreach (['name' => 'Nama', 'email' => 'Email', 'is_active' => 'Status', 'deleted_at' => 'Keadaan akun'] as $key => $label) {
                if (array_key_exists($key, $values)) {
                    $changes[] = ['label' => $label, 'after' => $key === 'is_active' ? ($values[$key] ? 'Aktif' : 'Nonaktif') : 'Diperbarui'];
                }
            }
        } elseif ($row->event === 'token.created') {
            $labels = ['profile:read' => 'Membaca profil sendiri', 'tokens:read' => 'Melihat metadata token',
                'tokens:create' => 'Menerbitkan token', 'tokens:revoke' => 'Mencabut token'];
            $abilities = is_array($values['abilities'] ?? null) ? array_keys(array_intersect_key($labels, array_flip(array_filter($values['abilities'], 'is_string')))) : [];
            if ($abilities) {
                $changes[] = ['label' => 'Kemampuan', 'after' => implode(', ', array_map(fn ($key) => $labels[$key], $abilities))];
            }
            if (is_string($values['expires_at'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|[+-]\d{2}:\d{2})$/D', $values['expires_at'])) {
                try {
                    $changes[] = ['label' => 'Berlaku hingga', 'after' => CarbonImmutable::parse($values['expires_at'])->setTimezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB'];
                } catch (\Throwable) {
                    // Nilai historis tidak sah tidak boleh merusak atau membocorkan isi linimasa.
                }
            }
        } elseif ($row->event === 'token.revoked') {
            $changes[] = ['label' => 'Akses token', 'after' => 'Dicabut'];
        } elseif ($row->event === 'notifications.marked_read' && ($values['read'] ?? null) === true) {
            $changes[] = ['label' => 'Status baca', 'before' => 'Belum dibaca', 'after' => 'Sudah dibaca'];
        } elseif ($row->event === 'tables.exported' && ($values['format'] ?? null) === 'csv') {
            $changes[] = ['label' => 'Format', 'after' => 'CSV'];
            if (is_int($values['row_count'] ?? null) && $values['row_count'] >= 0 && $values['row_count'] <= 10000) {
                $changes[] = ['label' => 'Jumlah baris', 'after' => (string) $values['row_count']];
            }
        } elseif ($row->event === 'identity.demo_password_rotated') {
            $changes[] = ['label' => 'Kredensial', 'after' => 'Diperbarui; nilai dirahasiakan'];
        }

        return ['id' => $row->id, 'title' => self::EVENTS[$row->event],
            'occurred_at' => CarbonImmutable::parse($row->created_at, 'UTC')->utc()->toIso8601String(),
            'source' => ['web' => 'Web', 'api' => 'API', 'console' => 'CLI', 'cli' => 'CLI'][$row->source] ?? 'Sistem',
            'original_actor' => ['name' => $row->original_name ? mb_substr($row->original_name, 0, 120) : 'Aktor tidak tersedia', 'self' => $row->actor_id === $viewer],
            'effective_actor' => ['name' => $row->effective_name ? mb_substr($row->effective_name, 0, 120) : 'Aktor tidak tersedia', 'self' => $row->effective_actor_id === $viewer],
            'actors_differ' => $row->actor_id !== $row->effective_actor_id,
            'impersonation' => $row->impersonation_session_id !== null, 'changes' => $changes];
    }
}
