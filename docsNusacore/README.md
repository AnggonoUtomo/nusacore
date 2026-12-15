# NusaCore — Panduan Proyek

NusaCore adalah templat fondasi aplikasi satu organisasi berbasis Laravel 13, Fortify, Sanctum, PostgreSQL, Inertia React TypeScript dengan SSR, Ziggy dan Spatie. Seluruh dokumentasi berada di docsNusacore; mulai dari [indeks](INDEX.md) dan [referensi NusaCore](AGENTS_NusaCore.md).

## Status aktual — 15 Desember 2026

Fondasi lokal VS-001–016 selesai, termasuk penerimaan terpadu Web+API melalui TASK-027 pada 13 Desember 2026. Spatie Activitylog 5.1.7/Laravel 13.46.0 terverifikasi; API dikirim 5d94c8a. Hasil penerimaan akhir disertakan pada commit penutupan sesuai instruksi pengiriman pengguna. Lihat [status](implementation/STATUS.md), [laporan akhir](implementation/tasks/TASK-027/REPORT.md), [gerbang](implementation/tasks/TASK-027/GATES.md) dan [keterlacakan](implementation/IMPLEMENTATION_TRACEABILITY.md). Ini bukan pernyataan siap produksi.

Fitur Web meliputi Fortify login/logout, privasi Back/logout lintas tab, kerangka responsif dengan tema/sebelas aksen, palet/panduan, tabel server, profil/avatar privat dengan crop/pratinjau/WebP, pengelolaan pengguna melalui halaman, Role & permission, pengaturan global/fitur, Log Masuk, Log Audit, impersonasi terkendali, Registri Modul dan Kesehatan Sistem. Profil sendiri dapat disunting. Label aksen Inggris dan Email mengikuti pengecualian A03. Password profil dan verifikasi email dengan konfigurasi MailHog/SMTP sudah tersedia melalui [TASK-034](implementation/tasks/TASK-034/REPORT.md), dikirim 2d69a87. Backup manual/otomatis dan restore manual dengan konfirmasi tersedia bagi super-system. 2FA/passkeys/reset password melalui email belum aktif.

API menyediakan 20 operasi: identitas/token, profil/pengguna, peran/izin, pengaturan yang diizinkan, log, metadata modul dan kesehatan minimum. Gunakan Bearer berkemampuan sesuai [OpenAPI](blueprint/api/openapi.yaml), [kontrak sistem](blueprint/contracts/API-SYSTEM-001.md) dan [matriks eksposur](blueprint/api/API_EXPOSURE_MATRIX.md). Token lama tidak diperluas; Web tetap memakai rute Inertia langsung.

## Referensi agen pada aplikasi turunan

AGENTS_NusaCore.md di akar menunjuk panduan referensi NusaCore dalam direktori ini. Pengguna menyediakan AGENTS.md tersendiri untuk instruksi khusus proyek turunan. [TASK-028](implementation/tasks/TASK-028/REPORT.md) selesai lokal: [panduan penggunaan ulang](implementation/TEMPLATE_REUSE.md) dan pemasangan baru pada salinan/DB terisolasi telah dibuktikan. Koreksi boot tanpa APP_KEY memungkinkan CLI pemasangan berjalan sebelum kunci pertama dibuat.

## Workspace lokal

http://nusacore.test memakai DB nusacore; pengujian memakai nusacore_testing dengan transaksi. Akun demo lokal terpisah memakai rahasia privat, tidak ada kata sandi bawaan publik. Jangan menjalankan seed keseluruhan, migrate:fresh, merotasi APP_KEY atau menghapus log/media untuk menerima perubahan.

SSR khusus memakai 127.0.0.1:13715; port 13714 milik proyek lain. Worker ekspor memakai koneksi database dan antrean table-exports meskipun koneksi antrean bawaan lokal sync. Gunakan queue:work dan proses tersembunyi pada Windows. Pengawas worker/penjadwal/SSR dan autostart login Windows telah dibuktikan pada TASK-032; reboot OS aktual belum diuji. Setiap turunan memasang dan menerima layanannya sendiri. [Panduan operasional](implementation/OPERATIONS.md) menjelaskan pemilik proses, mulai ulang, diagnosis dan cadangan/pemulihan.

```bash
php artisan nusacore:about --json
php artisan nusacore:doctor --json
php artisan inertia:check-ssr
```

about hanya membaca metadata. doctor keluar 1 bila kritis; keluaran 0 masih dapat memuat peringatan dan tidak membuktikan kesiapan produksi. Versi fondasi 1.0.0, cetak biru 1.0.2, baseline skema 15 tidak menyatakan rilis final sudah diterbitkan.

## Memasang salinan proyek baru

Mulai dari [panduan integrasi proyek turunan](implementation/PROJECT_INTEGRATION.md), [lembar integrasi](implementation/templates/PROJECT_BRIEF.template.md) dan [templat instruksi proyek](implementation/templates/AGENTS_PROJECT.template.md). Untuk pemasangan ikuti [panduan penggunaan ulang langkah demi langkah](implementation/TEMPLATE_REUSE.md), termasuk konfigurasi port pada vite.config.js dan INERTIA_SSR_URL yang harus sama. Bukti aktual serta batas lingkungan tersedia pada [TASK-028](implementation/tasks/TASK-028/REPORT.md). Gunakan PHP/Composer/Node/PostgreSQL langsung tanpa Docker. Cocokkan [matriks kompatibilitas](COMPATIBILITY_MATRIX.md) dan versi yang masih didukung untuk lingkungan sasaran. Setelah pemasangan dependensi disetujui:

```bash
composer install --no-scripts --no-plugins
npm ci --ignore-scripts
php artisan package:discover
npm run build
```

Salin .env.example menjadi .env hanya bila belum ada. Sediakan DB kosong khusus proyek, konfigurasi privat dan APP_KEY baru hanya untuk pemasangan baru. Jangan menyalin konfigurasi/identitas runtime workspace ke pelanggan. Jalankan setup --check, siapkan SSR/izin penyimpanan/DB, lalu setup interaktif.

```bash
php artisan nusacore:setup --check
php artisan nusacore:setup
```

Setup meminta konfirmasi migrasi dan admin pertama, tanpa membuat server/DB atau mengganti PHP sistem. Pengulangan tidak mereset akun/kata sandi. Mode produksi/noninteraktif tidak digunakan untuk pemasangan otomatis; penerapan produksi memerlukan prosedur yang disetujui. Setelah migrasi, doctor dapat memverifikasi seluruh baseline; sebelum migrasi, status skema kritis memang diharapkan.

## Mengembangkan dan memeriksa

Baca kebutuhan/kontrak/VS terkait, tulis PLAN dan rekam persetujuan pengguna, lalu jalankan check-plan. Hanya satu VS aktif; tidak ada Wayfinder/Boost atau REST internal untuk CRUD Inertia. Commit/push mengikuti instruksi pengguna.

Pengujian dipilih menurut sumber dan risiko yang berubah. Simpan hasil lulus; jangan mengulang suite, tipe, lint, build atau browser tanpa alasan relevan. Gunakan filter kasus PHP/Node yang terdampak; typecheck/build diperlukan bila sumber frontend berubah. Siapkan DB pengujian terpisah sebelum pengujian database. Jangan mengarahkan pengujian ke nusacore.

```bash
php vendor/phpunit/phpunit/phpunit tests/Feature/CompatibilityTest.php
php vendor/bin/pint --dirty
```

Audit dependensi keamanan dilakukan saat lock berubah atau pemeriksaan advisori memang diperlukan; hasil audit lama bukan jaminan advisori terbaru. Panduan penurunan produk dan peningkatan manual ada di [UPGRADE](UPGRADE.md) serta [kebijakan rilis](RELEASE_POLICY.md).

## Struktur sumber per modul

Halaman fondasi memakai namespace System pada resources/js/Pages/System. Migrasi/seeder berada pada database modul/Core pemiliknya; DatabaseSeeder standar tetap dapat dipanggil dari koordinator Core. Ikuti [panduan struktur](implementation/MODULE_STRUCTURE.md) dan [TASK-029](implementation/tasks/TASK-029/REPORT.md). Pemindahan tidak memerlukan reset/migrasi/seed ulang database sumber.
