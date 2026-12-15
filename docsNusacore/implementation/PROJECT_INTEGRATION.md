# Integrasi NusaCore ke proyek turunan

Panduan ini menghubungkan pemasangan fondasi dengan pengembangan aplikasi bisnis. Mulai dari revisi NusaCore **2d69a87** atau revisi lebih baru yang sudah diterima. Baseline itu memuat password profil, email/aktivasi, backup, dua tingkat administrasi dan struktur database modular: **15 migrasi fondasi, 29 izin, 20 operasi API**. Angka tersebut adalah baseline sebelum penambahan modul bisnis.

Setiap instalasi melayani satu organisasi. Domain bisnis, nama aplikasi, server, OS dan domain ditentukan per proyek sesuai [baseline pengembangan](TEMPLATE_BASELINE.md). Panduan ini tidak membuat proyek, database atau deployment baru secara otomatis.

## 1. Catat identitas dan pisahkan repositori

Salin [lembar integrasi](templates/PROJECT_BRIEF.template.md) ke dokumentasi proyek baru, lalu isi identitas, revisi asal, batas data, modul pertama dan penerima hasil. Gunakan [TEMPLATE_REUSE](TEMPLATE_REUSE.md) untuk clone, dependensi terkunci, database kosong, APP_KEY baru, SSR dan setup admin. Jalankan seluruh contoh perintah pada direktori turunan yang sudah diperiksa.

Setelah clone, remote origin masih menunjuk sumber. Pisahkan dengan contoh berikut; ganti URL contoh sebelum menjalankannya:

```powershell
git remote rename origin nusacore
git remote add origin https://github.com/ORGANISASI/PROYEK-TURUNAN.git
git remote -v
git rev-parse HEAD
```

Remote `nusacore` menjadi sumber pembaruan; `origin` menjadi repositori aplikasi. Periksa keduanya sebelum push. Jangan mengirim perubahan bisnis ke repositori NusaCore. Simpan commit asal dalam lembar integrasi, pertahankan lockfile dan riwayat Git; tidak perlu menghapus direktori .git.

Salin [templat instruksi proyek](templates/AGENTS_PROJECT.template.md) sebagai AGENTS.md pada proyek turunan, lalu sesuaikan. AGENTS_NusaCore.md tetap referensi. Templat instruksi ini bukan AGENTS.md aktif pada workspace NusaCore dan tidak menghidupkan kembali instruksi lama yang sudah dicabut.

## 2. Terima fondasi sebelum modul bisnis

| Bagian | Bukti yang dicatat pada aplikasi baru |
|---|---|
| Identitas | APP_NAME/APP_URL/VITE_APP_NAME, document root public, merek/logo; sebagian teks/logo UI masih literal dan perlu disunting di turunan |
| Isolasi | Database/role, APP_KEY, cookie, cache/prefix Redis jika digunakan, storage/media, port SSR/Vite dan identitas layanan berbeda dari sumber |
| Admin | Setup membuat developer super-system; developer membuat akun super-admin aplikasi. Password privat baru, tanpa akun/demo sumber |
| Email | Konfigurasi MailHog lokal, pengirim/domain aplikasi, email uji dan akun latihan/verifikasi; saat online gunakan SMTP/TLS dan URL HTTPS tujuan |
| Operasi | Worker ekspor database/table-exports, penjadwal dan SSR aktif dari path turunan; satu pola pengawas per aplikasi |
| Penerimaan | Login, dashboard, izin, pengaturan, email/password, UI desktop/seluler; doctor tanpa kritis, peringatan lokal dicatat apa adanya |
| Pemulihan | Backup manual dengan konfirmasi, jadwal otomatis, salinan luar mesin dan restore terisolasi milik aplikasi baru |

Gunakan [akun/email](ACCOUNT_EMAIL.md), [operasi](OPERATIONS.md), [backup](BACKUP_RESTORE.md) dan [akses](ACCESS_CONTROL.md). Keberhasilan NusaCore atau instalasi TASK-028 adalah referensi; bukan bukti bahwa lingkungan tujuan telah diuji. Jangan menyalin runtime.json, heartbeat, katalog backup atau bukti restore sumber ke turunan.

## 3. Tempatkan satu modul bisnis pertama

Contoh berikut memakai katalog produk. Ganti domain/nama sesuai proyek; nama ini tidak berarti modul Katalog sudah tersedia di NusaCore. Buat satu alur lengkap terlebih dahulu: data tersimpan, Policy, halaman dan hasil yang bisa dipakai pengguna.

```text
app/Modules/Business/Catalog/
  module.php
  Application/Actions/
  Application/Queries/
  Domain/
  Http/Web/
  Infrastructure/Persistence/Models/Product.php
  Policies/ProductPolicy.php
  Providers/CatalogServiceProvider.php
  Routes/web.php
  database/migrations/
  database/seeders/CatalogPermissionSeeder.php
resources/js/Pages/Business/Catalog/Index.tsx
tests/Feature/Business/CatalogTest.php
```

Discovery membaca `app/Modules/*/*/module.php`; gunakan tepat dua tingkat kelompok/modul. Namespace kelas contoh adalah `App\Modules\Business\Catalog`. Halaman memakai `Inertia::render('Business/Catalog/Index')`. Layout/komponen/tipe bersama tetap dipakai dari direktori bersama; fondasi System tetap pada Pages/System. Rincian [struktur modul](MODULE_STRUCTURE.md).

Seeder dengan namespace `App\Modules\Business\Catalog\Database\Seeders` perlu pemetaan PSR-4 eksplisit ke `app/Modules/Business/Catalog/database/seeders/` dalam composer.json, mengikuti modul System. Kapitalisasi path harus benar di Linux maupun Windows. Setelah menambah pemetaan, jalankan:

```powershell
composer dump-autoload --no-scripts --no-plugins
```

Ini menghasilkan ulang autoload, tanpa memperbarui paket. Tidak ada perintah generator modul khusus NusaCore yang harus dijalankan.

## 4. Hubungkan manifest, provider dan rute

Manifest berikut adalah contoh satu menu baca. Buat kelas/rute yang dirujuk terlebih dahulu; simpan module.php terakhir agar boot tidak membaca modul setengah jadi.

```php
<?php

use App\Modules\Business\Catalog\Infrastructure\Persistence\Models\Product;
use App\Modules\Business\Catalog\Policies\ProductPolicy;
use App\Modules\Business\Catalog\Providers\CatalogServiceProvider;

return [
    'key' => 'business.catalog',
    'namespace' => 'App\\Modules\\Business\\Catalog',
    'name' => 'Katalog Produk',
    'version' => '1.0.0',
    'enabled' => true,
    'providers' => [CatalogServiceProvider::class],
    'dependencies' => ['system.access-control', 'core.application-shell'],
    'routes' => ['Routes/web.php'],
    'permissions' => ProductPolicy::PERMISSIONS,
    'navigation' => [[
        'route' => 'business.catalog.products.index', 'label' => 'Produk',
        'icon' => 'modules', 'group' => 'Ruang kerja',
        'permission' => 'business.products.view',
        'ability' => 'viewAny', 'subject' => Product::class, 'order' => 10,
    ]],
    'capabilities' => [], 'features' => [], 'health' => [],
];
```

`ProductPolicy::PERMISSIONS` berisi `['business.products.view']` untuk contoh ini; tambah create/update/delete hanya ketika alurnya diterapkan. Kunci modul/izin harus unik. Provider mewarisi ServiceProvider; boot mendaftarkan `Gate::policy(Product::class, ProductPolicy::class)` dan `loadRoutesFrom(__DIR__.'/../Routes/web.php')`. FoundationServiceProvider menemukan provider dari manifest: tidak perlu mendaftarkan provider yang sama lagi di bootstrap/providers.php.

Daftar `routes` pada manifest memvalidasi lokasi berkas; **provider tetap memuat rutenya**. Routes/web.php memakai grup middleware `['web', 'auth:web']`, prefix URL `/business/catalog` dan prefix nama `business.catalog.`. Rute GET `/products` diarahkan ke controller dalam namespace modul dan diberi nama `products.index`. Controller memanggil `Gate::authorize('viewAny', Product::class)` sebelum membaca data. Jangan menjadikan GET sebagai tindakan mutasi.

EnsureModuleActive mengenali namespace controller; gunakan controller modul, bukan closure yang kehilangan identitas namespace. Penonaktifan modul/dependensi menutup provider dan navigasi, sedangkan migrasi tetap ditemukan agar skema tidak hilang. Uji juga URL langsung ketika modul dimatikan, termasuk sesudah cache rute dibuat pada lingkungan uji.

Sidebar saat ini hanya merender grup **Ruang kerja, Sistem, Akun**. Grup baru pada manifest saja belum tampil; perlu perubahan ApplicationLayout terpisah jika proyek membutuhkannya. Ikon harus ada pada WorkspaceIcon; ikon tidak dikenal memakai fallback home. Status aktif halaman turunan/create/edit juga perlu dicocokkan pada ApplicationLayout. Palet/pintasan halaman memakai registri/perintah tersendiri; deklarasi menu tidak menjamin semua perintah bisnis otomatis muncul.

## 5. Daftarkan izin dan peran secara aditif

Policy memeriksa akun aktif/tidak terhapus dan `$actor->can('business.products.view')`, lalu pembatas objek/query sesuai domain. Menu dan tombol mengikuti izin yang sama; otorisasi server tetap wajib untuk URL langsung, ekspor, pekerjaan antrean dan mutasi. Daftar izin manifest dipakai oleh PermissionRegistry/UI; baris izin database juga harus dibuat.

Pada database turunan yang sudah diperiksa, sinkronkan izin terdaftar:

```powershell
php artisan nusacore:permissions-sync --dry-run
php artisan nusacore:permissions-sync
```

Sinkronisasi bersifat aditif: tidak menghapus izin/penugasan lama dan memperbarui hak super-system atas izin terdaftar. **Ini tidak memberikan izin baru secara otomatis kepada super-admin atau peran bisnis.** Jika admin aplikasi perlu mengelola Katalog, CatalogPermissionSeeder memberikan hanya izin Katalog yang disetujui kepada super-admin, memakai model Role/Permission milik AccessControl, guard web dan `givePermissionTo`, lalu membersihkan cache PermissionRegistrar. Jangan memakai syncPermissions untuk menimpa seluruh izin peran.

Tambahkan pemanggilan seeder modul ke koordinator `app/Core/database/seeders/DatabaseSeeder.php` agar pemasangan baru melalui setup mendapat izin bisnis juga. Untuk peningkatan aplikasi lama, jalankan seeder modul yang ditinjau secara eksplisit, bukan seluruh demo seeder. Kedua peran administrasi dilindungi dari penyuntingan biasa melalui UI; penambahan hak admin dilakukan lewat seeder kode yang ditinjau. Developer dapat membuat peran bisnis biasa melalui UI dan menugaskannya ke akun sesuai kebijakan.

Super-system memperoleh izin fitur yang terdaftar; Policy objek, status akun, modul nonaktif dan batas keselamatan tetap berlaku. Super-admin tidak melihat kedua peran cadangan. Jangan membuat bypass super-admin global atau mengganti user provider/guard untuk modul bisnis. Impersonasi tetap mengikuti pembatasan fondasi; mutasi bisnis tidak otomatis dibolehkan.

## 6. Migrasi, data dan nomor skema

MigrationPaths menemukan `app/Modules/*/*/database/migrations` tanpa pendaftaran per folder. Beri nama migrasi baru yang unik dan berurutan; jangan mengubah nama/isi migrasi fondasi yang sudah dijalankan. Seed referensi bisnis harus idempoten dan terpisah dari data demo/pelanggan. Jangan membawa akun, token, log atau dump sumber.

Ada penyesuaian wajib saat menambah migrasi bisnis: CheckCompatibility membandingkan **jumlah seluruh berkas migrasi** dengan `ApplicationVersion::SCHEMA`, lalu dengan ledger DB. Jadi turunan yang menambah satu migrasi menjadi 16, tidak tetap 15. Tinjau dan ubah `app/Core/Application/Queries/ApplicationVersion.php::SCHEMA` serta `nusacore.json.schema_version` bersama migrasi yang benar-benar dirilis; simpan revisi asal fondasi secara terpisah dalam lembar integrasi. Jangan sekadar menaikkan angka agar doctor hijau ketika migrasi belum ada/berjalan. Versi produk/cetak biru fondasi tetap mengikuti acuan yang diadopsi.

Jalankan migrate:status dan periksa database tujuan sebelum migrasi. Untuk pengujian, DB_DATABASE dan DB_URL harus diatur eksplisit di proses/phpunit.xml; --env=testing saja tidak menjamin database terpisah. Tidak perlu migrate:fresh/rollback/seed penuh pada instalasi berisi data.

Manifest backup memuat versi/skema aplikasi. Sesudah rilis skema baru, buat baseline backup baru; arsip versi/skema lama dipakai hanya bersama kode/schema asal yang cocok. Restore lintas skema ditolak. Latih pemulihan pada DB/direktori terisolasi dengan prosedur [backup](BACKUP_RESTORE.md); jangan mengganti data aktif untuk mencoba modul.

## 7. Gunakan layanan bersama dan tentukan API

| Kebutuhan | Integrasi yang tersedia dan batasnya |
|---|---|
| UI/form | ApplicationLayout, NusaFormField, NusaConfirmDialog, badge dan token CSS; ikuti [UI_COMPONENTS](UI_COMPONENTS.md), checkbox berjarak, kontrol 44 px, scrollbar tipis, 320/390 px tanpa overflow halaman |
| Tabel | [TABLES](TABLES.md): ID tabel unik, query server dan whitelist filter/sort; TableRegistry perlu kasus eksplisit untuk tabel baru, ekspor/saved view tidak otomatis dari manifest |
| Media privat | [CORE_MEDIA](CORE_MEDIA.md): gunakan layanan kepemilikan/otorisasi; jangan membuat URL publik langsung untuk dokumen/avatar privat |
| Email | ConfiguredMail membaca pengaturan tersimpan setiap pengiriman; gunakan [ACCOUNT_EMAIL](ACCOUNT_EMAIL.md), jangan menaruh SMTP/password pada props/riwayat/log |
| Audit | RecordAudit menerima struktur whitelist lengkap dari aksi pemilik; [AUDIT_LOGS](AUDIT_LOGS.md) menjelaskan original/effective actor dan transaksi. Kirim perubahan yang disaring, bukan request/model mentah |
| Panduan/palet | [GUIDES_AND_ACTIVITY](GUIDES_AND_ACTIVITY.md) dan [UI_AUTHORIZATION](UI_AUTHORIZATION.md); nama halaman Business/... harus sama dengan komponen Inertia |

Tentukan di lembar integrasi apakah konsumen eksternal membutuhkan API. Web memakai sesi/Fortify/Inertia; tidak memerlukan API token untuk memanggil halaman sendiri. API baru membutuhkan kontrak endpoint, validasi, Policy, token.ability dan kemampuan token yang didaftarkan secara eksplisit pada TokenCapabilities beserta batas/ujinya. Field capabilities pada module.php tidak otomatis menambah kemampuan Sanctum. Token lama tidak boleh diperluas diam-diam; jangan memakai wildcard untuk menghindari pendaftaran. Perbarui kontrak OpenAPI milik proyek ketika API disetujui.

## 8. Terima modul dan simpan pegangan proyek

Isi hasil pada [lembar integrasi](templates/PROJECT_BRIEF.template.md). Cukup jalankan pemeriksaan yang terkait perubahan; bukti fondasi yang masih cocok dipertahankan.

1. Pengguna berizin dapat menyelesaikan alur bisnis, perubahan tersimpan dan hasil terlihat setelah muat ulang. Pengguna tanpa izin ditolak lewat menu maupun URL; query tidak membocorkan objek yang dibatasi.
2. Akun nonaktif/belum verifikasi dan modul nonaktif ditolak sesuai fondasi; super-system/super-admin/peran bisnis berperilaku sesuai matriks. Mutasi ditolak saat impersonasi kecuali ada perubahan kontrak yang disetujui.
3. Migrasi/seed diterapkan pada DB uji baru dan peningkatan aditif yang relevan. Doctor membaca skema turunan yang benar, tanpa menyalin bukti sumber.
4. UI alur baru diuji desktop/390/320 px, keyboard/label, tema dan konsol. Typecheck/build hanya diulang jika frontend atau konfigurasi bundel berubah.
5. Email, worker, ekspor/media atau API diuji jika modul memakainya. Catat PASS/FAIL/NOT_TESTED, revisi, lingkungan dan batas hasil; jangan mencatat rahasia/signed URL.
6. Sebelum produksi, terima konfigurasi HTTPS/debug/kuki, layanan yang hidup setelah restart/login OS, salinan backup luar mesin dan restore terisolasi di lingkungan tujuan.

## 9. Mengambil pembaruan NusaCore

Di repo turunan, mulai dari worktree yang sudah disimpan dan backup milik aplikasi. `git fetch nusacore` hanya mengambil riwayat; tinjau log/diff dari commit asal ke revisi target. Catat perubahan auth, schema, lockfile, provider/manifest, layout dan layanan yang tersentuh. Pilih merge atau cherry-pick berdasarkan hubungan riwayat; selesaikan konflik di branch integrasi dan jangan menyalin menimpa seluruh folder System/Core.

Jangan menganggap paket yang sama berarti migrasi/Policy tidak berubah. Cocokkan ulang nomor skema total aplikasi, jalankan migrasi/seeder yang relevan, build jika perlu dan muat ulang hanya layanan milik turunan. Buktikan alur bisnis yang terdampak serta regresi auth/akses terkait, lalu catat commit fondasi baru dan keputusan lokal pada lembar integrasi. Rollback kode yang mengubah skema harus dipasangkan dengan rencana data yang cocok; `git reset --hard`, rotasi APP_KEY atau restore dump sumber bukan prosedur upgrade.

Rujukan mekanisme yang diperiksa pada TASK-035: [ModuleCatalog](../../app/Core/Modules/ModuleCatalog.php), [provider fondasi](../../app/Core/Providers/FoundationServiceProvider.php), [MigrationPaths](../../app/Core/Support/MigrationPaths.php), [kompatibilitas](../../app/Core/Application/Queries/CheckCompatibility.php), [sinkronisasi izin](../../app/Modules/System/AccessControl/Application/Actions/SyncPermissionRegistry.php), [aturan peran](../../app/Modules/System/AccessControl/Application/Actions/EnsureSystemRoles.php), [layout](../../resources/js/Layouts/ApplicationLayout.tsx), [kemampuan token](../../app/Modules/System/Identity/Domain/TokenCapabilities.php). Contoh ini panduan pengembangan; belum menjadi implementasi atau bukti runtime modul Katalog.
