# NusaCore — Panduan Proyek

NusaCore adalah templat fondasi aplikasi satu organisasi berbasis Laravel 13, Fortify, Sanctum, PostgreSQL, Inertia React TypeScript dengan SSR, Ziggy dan Spatie. Seluruh dokumentasi berada di docsNusacore; mulai dari [indeks](INDEX.md) dan [aturan kerja](AGENTS.md).

## Status aktual — 12 Desember 2026

Base Web VS-001–016 sudah diimplementasikan dan bagian Web TASK-021 ditutup. Integrasi Spatie Activitylog 5.1.7 dan Laravel 13.46.0 terverifikasi. Hasil konsolidasi disertakan pada commit penutupan sesuai persetujuan pengguna. Lima cakupan API tetap ditunda A07; keseluruhan fondasi dan kesiapan produksi belum dinyatakan selesai. Lihat [status](implementation/STATUS.md), [laporan akhir](implementation/tasks/TASK-021/REPORT.md) dan [keterlacakan](implementation/IMPLEMENTATION_TRACEABILITY.md).

Fitur Web meliputi Fortify login/logout, privasi Back/logout lintas tab, kerangka responsif dengan tema/sebelas aksen, palet/panduan, tabel server, profil/avatar privat dengan crop/pratinjau/WebP, pengelolaan pengguna melalui halaman, Role & permission, pengaturan global/fitur, Log Masuk, Log Audit, impersonasi terkendali, Registri Modul dan Kesehatan Sistem. Profil sendiri dapat disunting. Label aksen Inggris dan Email mengikuti pengecualian A03. 2FA/passkeys/reset/verifikasi email belum aktif.

API yang sudah tersedia tetap dipertahankan: empat operasi identitas/token dan lima operasi profil/pengguna, sesuai OpenAPI dan [matriks eksposur](blueprint/api/API_EXPOSURE_MATRIX.md). API tertunda bukan alasan menambah endpoint/kemampuan tanpa kontrak dan persetujuan fase API. Web memakai rute Inertia langsung.

## Workspace lokal

http://nusacore.test memakai DB nusacore; pengujian memakai nusacore_testing dengan transaksi. Akun demo lokal terpisah memakai rahasia privat, tidak ada kata sandi bawaan publik. Jangan menjalankan seed keseluruhan, migrate:fresh, merotasi APP_KEY atau menghapus log/media untuk menerima perubahan.

SSR khusus memakai 127.0.0.1:13715; port 13714 milik proyek lain. Worker ekspor memakai koneksi database dan antrean table-exports meskipun koneksi antrean bawaan lokal sync. Gunakan queue:work dan proses tersembunyi pada Windows. Penjadwal OS belum dibuktikan terpasang. [Panduan operasional](implementation/OPERATIONS.md) menjelaskan pemilik proses, mulai ulang, diagnosis dan cadangan/pemulihan.

```bash
php artisan nusacore:about --json
php artisan nusacore:doctor --json
php artisan inertia:check-ssr
```

about hanya membaca metadata. doctor keluar 1 bila kritis; keluaran 0 masih dapat memuat peringatan dan tidak membuktikan kesiapan produksi. Versi fondasi 1.0.0, cetak biru 1.0.2, baseline skema 13 tidak menyatakan rilis final sudah diterbitkan.

## Memasang salinan proyek baru

Gunakan PHP/Composer/Node/PostgreSQL langsung tanpa Docker. Cocokkan [matriks kompatibilitas](COMPATIBILITY_MATRIX.md) dan versi yang masih didukung untuk lingkungan sasaran. Setelah pemasangan dependensi disetujui:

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
