# NusaCore — Panduan Proyek

NusaCore adalah fondasi aplikasi untuk satu organisasi, dengan cetak biru v1.0.2 dan amendemen A01/A02/A03. Pengembangan mengikuti Laravel 13, PostgreSQL, serta Inertia React TypeScript dengan perenderan sisi server (SSR). Distribusinya berupa templat proyek.

## Keadaan saat ini

Pemasangan awal Laravel 13.45.0 menggunakan PHP 8.4.16 selesai pada TASK-002. Halaman Blade sementara berbahasa Indonesia dapat dibuka di http://nusacore.test. Ini baru bagian awal VS-001: basis data belum dibuat atau dimigrasikan; Inertia, React, SSR, Ziggy, Sanctum, dan kerangka modul belum dipasang. Jangan menyatakan seluruh VS-001 selesai.

## Menjalankan pemasangan PHP

Pada workspace ini, dependensi PHP dan kunci aplikasi lokal sudah tersedia. Laragon melayani direktori `public`, sehingga cukup membuka http://nusacore.test. Apache harus selalu diarahkan ke `public`, bukan akar proyek.

Untuk salinan proyek baru, jalankan dari akar proyek setelah pemasangan dependensi diizinkan:

```bash
composer install --no-scripts --no-plugins
```

Salin `.env.example` menjadi `.env` hanya jika berkas lokal belum ada. Kemudian buat kunci aplikasi untuk salinan baru:

```bash
php artisan key:generate
```

Jangan mengganti kunci aplikasi yang sudah digunakan. `.env` tidak dimasukkan ke Git. Konfigurasi awal memakai PostgreSQL; sesi dan tembolok disimpan sebagai berkas, serta antrean berjalan sinkron agar halaman awal tidak memerlukan koneksi basis data. Sesuaikan kredensial lokal sebelum tahap basis data. Model dan migrasi bawaan belum memenuhi kontrak ULID NusaCore; penyesuaian dan migrasi memerlukan tugas serta persetujuan berikutnya.

Jika tidak memakai Laragon, jalankan `php artisan serve` pada porta yang tersedia dan sesuaikan `APP_URL`. Docker tidak diwajibkan. Pemasangan Node dan pembangunan aset belum diperlukan untuk halaman Blade sementara ini.

## Pemeriksaan pemasangan

```bash
composer validate --strict
composer check-platform-reqs
composer audit
php artisan --version
php artisan route:list
php artisan test --compact
```

Saat ini hanya rute Web bernama `home` pada `/` yang dibuka. Tidak ada registrasi publik, API baru, atau titik akhir diagnostik. Laporan dan batas bukti tersedia di [REPORT TASK-002](implementation/tasks/TASK-002/REPORT.md).

## Cara mengembangkan

1. Baca [aturan lengkap](AGENTS.md), [indeks dokumentasi](INDEX.md), dan [indeks cetak biru](blueprint/INDEX.md).
2. Pelajari BR/NFR, CT, ADR, kontrak UI/API, serta tepat satu VS terkait. Periksa [status](implementation/STATUS.md) dan [tugas berikutnya](implementation/NEXT_TASK.md).
3. Tulis PLAN dalam `docsNusacore/implementation/tasks/TASK-NNN`, catat persetujuan nyata dalam APPROVAL, lalu jalankan validator dari akar proyek.
4. Kerjakan cakupan yang disetujui, catat bukti aktual dan REPORT, kemudian perbarui serah terima. Commit/push mengikuti persetujuan tersendiri.

Web Inertia memakai rute Web Laravel dan Ziggy; tidak memakai REST API aplikasi sendiri untuk CRUD. API eksternal mengikuti matriks yang dibekukan. `laravel/wayfinder` dan `laravel/boost` dilarang. Relasi entitas NusaCore wajib ULID. Semua dokumentasi baru disimpan di `docsNusacore` dan memakai bahasa Indonesia sesuai A03.

Cetak biru mempertahankan 130 BR, 28 NFR, 27 CT, 28 ADR, 16 VS, 15 komponen UI, 11 aksen, dan 20 operasi OpenAPI. Sasaran kinerja, jalur penerbitan token, serta operasional cadangan yang belum diputuskan tetap berstatus usulan.

![Diagram alur kerja Codex NusaCore](agent/workflow/nusacore-workflow-16x9.svg)
