# Kontrak Basis Data

PostgreSQL untuk satu organisasi. Entitas milik NusaCore memakai ULID sebagai kunci utama; tabel penghubung dapat memakai keunikan gabungan. Kunci asing dan relasi polimorfis harus selaras, termasuk `model_has_roles.model_id`, `model_has_permissions.model_id` dan kunci peran/izin Spatie. Relasi pemilik token Sanctum, notifikasi, dan media harus diuji dengan versi pustaka yang dipasang. Tabel internal Laravel/pustaka tidak otomatis diubah menjadi ULID; setiap penyesuaian didokumentasikan dan diuji.

| Tabel | Kolom inti dan aturan |
|---|---|
| `users` | `id` ULID; `name`, `email` unik termasuk akun terhapus sementara, `email_verified_at`, `password`, `avatar_path` boleh kosong, `is_active`, `last_login_at`, `remember_token`, waktu pembuatan/perubahan, `deleted_at` |
| `roles`, `permissions` | `id` ULID, `name`, `guard_name`, waktu; unik berdasarkan `(name, guard_name)`; definisi izin berasal dari kode |
| `model_has_roles`, `model_has_permissions`, `role_has_permissions` | Kunci asing, relasi polimorfis, indeks, dan keunikan gabungan yang kompatibel dengan Spatie; `model_id` mendukung ULID |
| `global_settings` | `id` ULID, `key` unik, `group`, `type`, `value` JSONB, `is_public`, `is_editable`, `updated_by` ULID boleh kosong, waktu |
| `user_preferences` | `id` ULID, `user_id` unik dan berkunci asing, `theme`, `accent`, `sidebar_collapsed`, `preferences` JSONB, waktu |
| `saved_table_views` | `id` ULID, `owner_user_id` berkunci asing, `table_id`, `name`, `visibility`, `definition` JSONB, `is_default`, waktu; nama unik menurut pemilik/tabel |
| `impersonation_sessions` | `id` ULID, `original_actor_id` dan `target_user_id` berkunci asing, `reason`, `started_at`, `expires_at`, `ended_at`, `ended_reason`, `client_context` JSONB |
| `audit_logs` | `id` ULID, `actor_id`, `effective_actor_id`, `impersonation_session_id`, `source`, `module`, `event`, `subject_type`, `subject_id`, `old_values`/`new_values`/`context` JSONB, `created_at`; isi tidak dapat diedit melalui aplikasi |
| `login_logs` | `id` ULID, `user_id` boleh kosong, `identifier_masked`, `outcome`, `source`, `ip_address`, `user_agent`, `occurred_at`, `context` JSONB; tanpa kredensial rahasia |
| `notifications` | Struktur notifikasi Laravel; relasi pengguna mendukung ULID dan indeks status dibaca/belum dibaca |
| `personal_access_tokens` | Struktur Sanctum; relasi polimorfis pemilik mendukung ULID, token disimpan sebagai hash, kemampuan, waktu penggunaan/kedaluwarsa |
| `media` | Struktur Spatie Media Library yang kompatibel dengan relasi pemilik ULID; kunci utama internal pustaka tidak diubah sembarangan |

## Indeks dan integritas

Indeks gabungan audit `(created_at, actor_id)` dan `(module, event, created_at)`; log masuk `(user_id, occurred_at)`; sesi `(original_actor_id, ended_at)`; tampilan tabel `(owner_user_id, table_id)`. Tinjau rencana eksekusi kueri aktual. Penghapusan pengguna tidak boleh menghapus catatan forensik secara berantai: gunakan pembatasan atau referensi yang boleh kosong dengan salinan identitas aktor sesuai migrasi yang disetujui. Keunikan surel tetap berlaku setelah penghapusan sementara; penggunaan ulang memerlukan pemulihan atau perubahan surel oleh administrator.

Simpan waktu dalam UTC; tampilkan menurut lokal dan zona waktu pengguna. Migrasi baru, pemulihan migrasi, integritas kunci, pengisian data awal berulang, dan konsistensi ekspor wajib diuji.

## Pengaturan awal bertipe

| Kunci | Nilai bawaan | Validasi |
|---|---|---|
| `ui.table.search_min_chars` | `3` | Bilangan bulat 1–10 |
| `ui.table.search_debounce_ms` | `350` | Bilangan bulat 100–2000 ms |
| `ui.table.page_size_default` | `10` | Bilangan bulat yang termasuk pilihan ukuran |
| `ui.table.page_size_options` | `[10,25,50,100]` | Larik bilangan bulat, tidak kosong, terurut, tanpa duplikasi |
| `ui.table.show_total_records` | `true` | Nilai logika |
| `security.impersonation.max_minutes` | `15` | Batas maksimum yang ditegakkan server tetap 15 menit pada v1 |
| `logs.audit.retention_days` | `365` | Retensi audit biasa; pengecualian kritis tetap berlaku |
| `logs.login.retention_days` | `180` | Retensi log masuk |

Registri menetapkan tipe, nilai bawaan, validasi, kelompok, visibilitas, editabilitas, dan pembaruan tembolok. Preferensi pengguna mengesampingkan nilai antarmuka hanya untuk dirinya. Penggantian per modul memerlukan CT/ADR terdokumentasi. API hanya membaca kunci dalam daftar izin; kunci sembarang ditolak.

## Retensi dan A02

Audit biasa 365 hari dan log masuk 180 hari. Peristiwa kritis keamanan/akses/impersonasi dikecualikan dari pembersihan otomatis. Pembersihan terjadwal menyediakan simulasi dan laporan; penghapusan log kritis memerlukan prosedur administrasi yang disetujui secara terpisah.

Penanda fitur memakai `features.<registered_key>` dalam `global_settings`, tanpa tabel tersendiri pada acuan dasar. Diagnostik dihitung tanpa tabel rekaman keadaan baru. Metadata versi berada dalam `nusacore.json`, bukan tabel wajib. Dampak relasi dan pembersihan media diuji pada VS-004/009.
