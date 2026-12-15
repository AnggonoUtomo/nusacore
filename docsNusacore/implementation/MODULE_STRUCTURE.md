# Menelusuri halaman, migrasi dan seeder per modul

Struktur ini berlaku sejak TASK-029/A09. Pemindahan hanya menata kepemilikan kode; URL, bentuk UI, aturan akses dan skema tidak berubah.

## Halaman fondasi

Halaman berada di `resources/js/Pages/System`. Contoh: `System/Users/Index`, `System/Access/Roles`, `System/Account/Profile` dan `System/Auth/Login`. Subfolder yang sudah ada dipertahankan agar perpindahan mudah diikuti. Controller memakai `Inertia::render('System/Users/Index')`; resolver klien/SSR tetap berakar pada `Pages`. Registri panduan dan permintaan parsial Inertia harus memakai nama komponen lengkap yang sama.

Layout, komponen, tipe dan hook bersama tetap di `resources/js/Layouts`, `Components`, `Types`, `Hooks` dan `Support`. Pada halaman yang berpindah, impor relatif sudah menyesuaikan kedalaman baru. `Pages` disediakan untuk namespace kelompok modul lain pada aplikasi turunan.

## Database domain dan Core

Contoh modul:

```text
app/Modules/System/AccessControl/
  Application/
  Domain/
  Infrastructure/
  Http/
  Providers/
  Routes/
  database/
    migrations/
      0001_01_01_000003_create_permission_tables.php
    seeders/
      AccessControlPermissionSeeder.php
      AccessControlDemoSeeder.php
```

Namespace seeder contoh adalah `App\Modules\System\AccessControl\Database\Seeders`. Composer memetakan prefix itu ke direktori `database/seeders` berhuruf kecil secara eksplisit, sehingga tidak mengandalkan perilaku Windows yang mengabaikan kapital. Saat menambah seeder/modul baru, ikuti pemetaan ini dan regenerasikan autoload tanpa memperbarui paket:

```powershell
composer dump-autoload --no-scripts --no-plugins
```

Mekanisme global hanya koordinator `Database\Seeders\DatabaseSeeder`, yang berkasnya kini berada pada `app/Core/database/seeders/DatabaseSeeder.php`. Titik masuk Laravel standar `php artisan db:seed` dan setup tetap berlaku. Factory pengguna tetap di `database/factories` karena tidak termasuk permintaan pemindahan ini.

Seeder domain yang sebelumnya dipanggil dengan nama pendek `Database\Seeders` kini memakai nama kelas lengkap. Contoh berikut hanya untuk database tujuan yang sudah diperiksa dan cakupan seed yang disetujui:

```powershell
php artisan db:seed --class='App\Modules\System\AccessControl\Database\Seeders\AccessControlPermissionSeeder'
```

Jangan menjalankan semua demo seeder pada database sumber. Batas local/testing dan validasi demo yang sudah ada tetap diterapkan. Tidak ada akun/kata sandi publik bawaan baru.

## Peta 13 migrasi yang dipertahankan

Nama, timestamp, urutan ledger dan isi seluruh migrasi tetap. Lokasi baru berikut didaftarkan oleh FoundationServiceProvider melalui MigrationPaths; diagnostik kompatibilitas memakai discovery yang sama. Pendaftaran skema tidak mengikuti penonaktifan fitur/modul. Laravel tetap mengurutkan migrasi berdasarkan nama, bukan urutan direktori.

| Migrasi | Lokasi baru |
|---|---|
| 0001_01_01_000000_create_users_table.php | [app/Modules/System/UserManagement/database/migrations](../../app/Modules/System/UserManagement/database/migrations/0001_01_01_000000_create_users_table.php) |
| 0001_01_01_000001_create_cache_table.php | [app/Core/database/migrations](../../app/Core/database/migrations/0001_01_01_000001_create_cache_table.php) |
| 0001_01_01_000002_create_jobs_table.php | [app/Core/database/migrations](../../app/Core/database/migrations/0001_01_01_000002_create_jobs_table.php) |
| 0001_01_01_000003_create_permission_tables.php | [app/Modules/System/AccessControl/database/migrations](../../app/Modules/System/AccessControl/database/migrations/0001_01_01_000003_create_permission_tables.php) |
| 0001_01_01_000004_create_personal_access_tokens_table.php | [app/Modules/System/Identity/database/migrations](../../app/Modules/System/Identity/database/migrations/0001_01_01_000004_create_personal_access_tokens_table.php) |
| 2026_12_09_000005_create_identity_logs.php | [app/Modules/System/AuditLog/database/migrations](../../app/Modules/System/AuditLog/database/migrations/2026_12_09_000005_create_identity_logs.php) |
| 2026_12_09_000006_create_shell_preferences_and_notifications.php | [app/Core/ApplicationShell/database/migrations](../../app/Core/ApplicationShell/database/migrations/2026_12_09_000006_create_shell_preferences_and_notifications.php) |
| 2026_12_09_000007_create_media_table.php | [app/Core/Media/database/migrations](../../app/Core/Media/database/migrations/2026_12_09_000007_create_media_table.php) |
| 2026_12_09_000008_create_saved_table_views.php | [app/Core/Tables/database/migrations](../../app/Core/Tables/database/migrations/2026_12_09_000008_create_saved_table_views.php) |
| 2026_12_10_000009_create_global_settings.php | [app/Modules/System/GlobalSettings/database/migrations](../../app/Modules/System/GlobalSettings/database/migrations/2026_12_10_000009_create_global_settings.php) |
| 2026_12_10_000010_index_login_logs_for_workspace.php | [app/Modules/System/LoginLog/database/migrations](../../app/Modules/System/LoginLog/database/migrations/2026_12_10_000010_index_login_logs_for_workspace.php) |
| 2026_12_12_000011_index_audit_logs_for_workspace.php | [app/Modules/System/AuditLog/database/migrations](../../app/Modules/System/AuditLog/database/migrations/2026_12_12_000011_index_audit_logs_for_workspace.php) |
| 2026_12_12_000012_create_impersonation_sessions.php | [app/Modules/System/Impersonation/database/migrations](../../app/Modules/System/Impersonation/database/migrations/2026_12_12_000012_create_impersonation_sessions.php) |

Migrasi `create_users_table` tetap membentuk users/password_reset_tokens/sessions bersama dan disimpan pada UserManagement. Migrasi historis `create_identity_logs` tetap membentuk login_logs serta audit_logs bersama dan disimpan pada AuditLog; indeks Log Masuk berada pada LoginLog. Jangan memecah, mengganti nama atau mengulang migrasi terpasang hanya untuk memisahkan kedua tabel. Media, preferensi/notifikasi, tampilan tabel, cache dan jobs mengikuti Core pemiliknya.

## Peta seeder

| Seeder | Pemilik dan lokasi |
|---|---|
| AccessControlDemoSeeder | [app/Modules/System/AccessControl/database/seeders](../../app/Modules/System/AccessControl/database/seeders/AccessControlDemoSeeder.php) |
| AccessControlPermissionSeeder | [app/Modules/System/AccessControl/database/seeders](../../app/Modules/System/AccessControl/database/seeders/AccessControlPermissionSeeder.php) |
| ActivityDemoSeeder | [app/Modules/System/AuditLog/database/seeders](../../app/Modules/System/AuditLog/database/seeders/ActivityDemoSeeder.php) |
| ActivityPermissionSeeder | [app/Modules/System/AuditLog/database/seeders](../../app/Modules/System/AuditLog/database/seeders/ActivityPermissionSeeder.php) |
| AuditLogDemoSeeder | [app/Modules/System/AuditLog/database/seeders](../../app/Modules/System/AuditLog/database/seeders/AuditLogDemoSeeder.php) |
| AuditLogPermissionSeeder | [app/Modules/System/AuditLog/database/seeders](../../app/Modules/System/AuditLog/database/seeders/AuditLogPermissionSeeder.php) |
| DatabaseSeeder | [app/Core/database/seeders](../../app/Core/database/seeders/DatabaseSeeder.php) |
| GlobalSettingsDemoSeeder | [app/Modules/System/GlobalSettings/database/seeders](../../app/Modules/System/GlobalSettings/database/seeders/GlobalSettingsDemoSeeder.php) |
| GlobalSettingsPermissionSeeder | [app/Modules/System/GlobalSettings/database/seeders](../../app/Modules/System/GlobalSettings/database/seeders/GlobalSettingsPermissionSeeder.php) |
| IdentityDemoSeeder | [app/Modules/System/Identity/database/seeders](../../app/Modules/System/Identity/database/seeders/IdentityDemoSeeder.php) |
| IdentityPermissionSeeder | [app/Modules/System/Identity/database/seeders](../../app/Modules/System/Identity/database/seeders/IdentityPermissionSeeder.php) |
| ImpersonationDemoSeeder | [app/Modules/System/Impersonation/database/seeders](../../app/Modules/System/Impersonation/database/seeders/ImpersonationDemoSeeder.php) |
| ImpersonationPermissionSeeder | [app/Modules/System/Impersonation/database/seeders](../../app/Modules/System/Impersonation/database/seeders/ImpersonationPermissionSeeder.php) |
| LoginLogDemoSeeder | [app/Modules/System/LoginLog/database/seeders](../../app/Modules/System/LoginLog/database/seeders/LoginLogDemoSeeder.php) |
| LoginLogPermissionSeeder | [app/Modules/System/LoginLog/database/seeders](../../app/Modules/System/LoginLog/database/seeders/LoginLogPermissionSeeder.php) |
| ModuleHealthDemoSeeder | [app/Modules/System/ModuleRegistry/database/seeders](../../app/Modules/System/ModuleRegistry/database/seeders/ModuleHealthDemoSeeder.php) |
| ModuleHealthPermissionSeeder | [app/Modules/System/ModuleRegistry/database/seeders](../../app/Modules/System/ModuleRegistry/database/seeders/ModuleHealthPermissionSeeder.php) |
| ShellDemoSeeder | [app/Core/ApplicationShell/database/seeders](../../app/Core/ApplicationShell/database/seeders/ShellDemoSeeder.php) |
| TableDemoSeeder | [app/Core/Tables/database/seeders](../../app/Core/Tables/database/seeders/TableDemoSeeder.php) |
| TablePermissionSeeder | [app/Core/Tables/database/seeders](../../app/Core/Tables/database/seeders/TablePermissionSeeder.php) |
| UserManagementDemoSeeder | [app/Modules/System/UserManagement/database/seeders](../../app/Modules/System/UserManagement/database/seeders/UserManagementDemoSeeder.php) |
| UserManagementPermissionSeeder | [app/Modules/System/UserManagement/database/seeders](../../app/Modules/System/UserManagement/database/seeders/UserManagementPermissionSeeder.php) |

Seeder Activity dimiliki AuditLog; ModuleHealth berada pada ModuleRegistry dan mempertahankan seed izin gabungan Registri/Kesehatan yang sudah ada. Coordinator mempertahankan urutan pemanggilan fondasi. Tidak menambah modul kosong hanya untuk menyediakan direktori.

## Pemeriksaan yang aman

`php artisan migrate:status` harus tetap membaca 13 migrasi lama sebagai Ran pada instalasi yang sudah ada. `nusacore:doctor --json` memakai penemuan migrasi modular yang sama. Memindahkan berkas tidak memerlukan migrasi baru, migrate:fresh, rollback, seed ulang atau rotasi APP_KEY sumber.

Pemasangan turunan mengikuti [panduan templat](TEMPLATE_REUSE.md); gunakan revisi yang sudah mencakup penyelesaian TASK-029. Git clone hanya membawa hasil yang telah dikomit, sehingga perubahan lokal perlu dikirim sesuai izin sebelum menjadi sumber turunan. Sesudah perpindahan namespace halaman, bangun ulang klien/SSR dan muat ulang hanya proses SSR milik aplikasi tersebut. Nama komponen baru juga dipakai saat meminta props parsial dan mengambil panduan.

Bukti pemindahan dan batas penerimaan: [laporan TASK-029](tasks/TASK-029/REPORT.md), [peta perpindahan](tasks/TASK-029/RELOCATION_MAP.json) dan [A09](../blueprint/amendments/AMENDMENT-A09.md). Rekaman tugas lama tetap memakai jalur/namespace yang berlaku pada waktunya; gunakan panduan ini untuk pekerjaan baru.

## Baseline terbaru dan modul bisnis

Peta 13 migrasi di atas merekam perpindahan TASK-029. TASK-034 menambah [mail_settings](../../app/Modules/System/GlobalSettings/database/migrations/2026_12_15_000013_create_mail_settings.php) dan [kewajiban verifikasi pengguna](../../app/Modules/System/UserManagement/database/migrations/2026_12_15_000014_add_email_verification_requirement_to_users.php), sehingga fondasi terbaru memiliki **15 migrasi**. Jangan menghapus dua migrasi baru untuk mengikuti angka historis.

Modul bisnis turunan mengikuti app/Modules/Kelompok/Modul dan Pages/Kelompok/Modul. [PROJECT_INTEGRATION](PROJECT_INTEGRATION.md) menjelaskan manifest/provider/rute, pendaftaran PSR-4 seeder, izin admin, keterbatasan grup sidebar dan perubahan nomor skema total ketika migrasi bisnis ditambah. Tidak ada modul Katalog/generator baru yang dipasang oleh dokumentasi ini.
