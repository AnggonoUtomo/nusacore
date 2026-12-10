# NusaCore — Panduan Proyek

NusaCore adalah fondasi aplikasi untuk satu organisasi. Cetak biru v1.0.2 dan A01/A02/A03 mengatur Laravel 13, PostgreSQL, Inertia React TypeScript dengan perenderan sisi server (SSR), serta Ziggy. Distribusinya berupa templat proyek.

## Keadaan saat ini

VS-001 sampai VS-006 selesai untuk pengembangan lokal melalui TASK-002 sampai TASK-010. http://nusacore.test menampilkan halaman Inertia berbahasa Indonesia dengan SSR dan hidrasi React; [halaman masuk](http://nusacore.test/login), beranda terlindungi serta pengelolaan token sudah tersedia. PostgreSQL sudah dimigrasikan; pengguna/peran/izin/pemilik token memakai ULID. Akun admin nyata belum dibuat. Pengisi utama membuat peran/izin secara idempoten; pengisi demo terpisah membuat akun lokal terbatas dengan rahasia privat.

TASK-004 telah dikirim melalui 60905e1, TASK-005 melalui 49f0a7d dan TASK-006/007 melalui 88b22c0. Formulir TASK-008 serta revisi privasi riwayat/ikon TASK-009 telah dikirim melalui 3aff3e0; baca [laporan komponen/media](implementation/tasks/TASK-006/REPORT.md) dan [status](implementation/STATUS.md). Tindak lanjut rotasi demo lokal sudah selesai dengan persetujuan pengguna. TASK-010/VS-006 selesai lokal dan belum dikomit/dikirim; kandidat berikutnya TASK-011/VS-007.

Kerangka bersama menyediakan navigasi lipat/seluler, profil sendiri hanya-baca, notifikasi, tema terang/gelap dan sebelas aksen tersimpan. Perubahan preferensi tanpa progress bar/toast; label aksen Inggris sesuai permintaan pengguna. Ctrl+K membuka palet perintah, / untuk pencarian, dan ? atau tombol lingkaran melayang membuka panduan kontekstual bergambar. Modul/izin masa depan tidak ditampilkan sebagai menu mati.

Autentikasi masuk/keluar Web memakai **Laravel Fortify 1.45.0**, sedangkan token API tetap Sanctum. Batas percobaan, akun aktif, remember 14 hari dan log tersamar dipertahankan. 2FA/passkeys/reset/verifikasi belum aktif; registrasi publik tetap tertutup. Baca [integrasi autentikasi dan langkah perluasan](implementation/AUTHENTICATION.md).

## Menjalankan workspace ini

Laragon melayani direktori public pada http://nusacore.test. Kunci aplikasi lokal, dependensi dan bundel sudah tersedia. Jangan mengganti kunci atau menimpa .env. Periksa fondasi:

Akun demo workspace ini adalah demo@nusacore.test. Kata sandi acak lokal tersedia pada NUSACORE_DEMO_PASSWORD dalam .env; jangan membagikan berkas/nilainya. Akun ini hanya mengelola token sendiri dan memakai halaman pribadi kerangka. Untuk menambahkan preferensi/notifikasi demo setelah akun tersedia, jalankan php artisan db:seed --class=ShellDemoSeeder pada lingkungan local/testing. Pengulangan tidak mereset pilihan atau status dibaca. Untuk salinan baru, pengisian demo bersifat opsional: tetapkan kata sandi kuat privat melalui lingkungan, lalu jalankan php artisan db:seed --class=IdentityDemoSeeder. Perintah menolak produksi, tidak mengambil alih akun yang bentrok dan tidak mereset kata sandi saat diulang. Admin nyata tetap dibuat interaktif melalui php artisan nusacore:setup.

```bash
php artisan nusacore:setup --check
php artisan inertia:check-ssr
```

SSR NusaCore memakai 127.0.0.1:13715; porta 13714 dipakai proyek lain. Jika layanan NusaCore berhenti dan portanya bebas, jalankan pada terminal tersendiri:

```bash
php artisan inertia:start-ssr --no-stop-before-start
```

Mode perenderan klien menjadi cadangan saat SSR gagal dan telah diuji. Kegagalan SSR dicatat dengan pesan aman. Proses lokal belum didaftarkan sebagai layanan saat sistem dimulai. Penjadwal rutin sistem operasi belum dipasang; --check memberi peringatan bila sinyal penjadwal tidak tersedia atau kedaluwarsa. Satu pemanggilan berikut menjalankan jadwal yang jatuh tempo, termasuk pencatatan heartbeat:

```bash
php artisan schedule:run
```

Ini tidak menggantikan penjadwalan tiap menit oleh sistem operasi. Pengaturan produksi memerlukan pengelola proses, HTTPS, akun PostgreSQL terbatas, cadangan terverifikasi dan prosedur penerapan tersendiri.

## Salinan proyek baru

Jalankan dari akar proyek setelah pemasangan dependensi diizinkan:

```bash
composer install --no-scripts --no-plugins
npm ci --ignore-scripts
```

Salin .env.example menjadi .env hanya jika belum ada. Buat kunci hanya untuk salinan baru dengan php artisan key:generate. Sediakan PostgreSQL dan basis data kosong khusus proyek, lalu atur kredensial di .env tanpa membagikannya. Perintah setup tidak membuat server atau basis data dan tidak mengubah PHP sistem.

```bash
php artisan package:discover
npm run build
php artisan nusacore:setup --check
php artisan nusacore:setup
```

Setup interaktif meminta konfirmasi sebelum migrasi dan sebelum admin pertama. Kata sandi dimasukkan secara rahasia, minimal 12 karakter dengan huruf besar/kecil, angka dan simbol; tidak ada kata sandi bawaan publik. Pengulangan tidak menggandakan admin atau mengganti hash/config yang sudah ada. Pembatalan sebelum migrasi tidak mengubah data. Mutasi noninteraktif dan produksi ditolak; gunakan prosedur operasi produksi yang disetujui. Pengisi data awal tidak membuat akun pengguna.

Untuk pengembangan aset gunakan npm run dev; plugin Inertia menangani SSR pengembangan. Untuk menjalankan hasil build gunakan layanan SSR terpisah seperti di atas. Pada Windows, penghentian SSR dapat menutup koneksi sebelum respons lengkap dan perintah pustaka memberi pesan gagal; periksa inertia:check-ssr serta pemilik porta sebelum memulai ulang. Jangan menghentikan layanan proyek lain.

## Pemeriksaan pengembangan

Basis data lokal nusacore dan basis data pengujian nusacore_testing sudah tersedia pada workspace ini. Untuk salinan baru, siapkan target pengujian yang kosong dan jalankan migrasi pada target tersebut secara eksplisit sebelum pengujian; jangan arahkan pengujian ke data operasional. Uji aplikasi memakai transaksi dan tidak memakai migrate:fresh.

```bash
php artisan test --compact
npm run typecheck
npm run build
composer validate --strict
composer check-platform-reqs
composer audit
npm audit
```

Rute Web meliputi home, login/login.store, logout, dashboard dan tokens.index/store/destroy, profile.show, preferences.update serta notifications.index/read/read-all. API yang tersedia hanya GET /api/v1/me, GET/POST /api/v1/auth/tokens dan DELETE /api/v1/auth/tokens/{token}. API wajib Bearer dengan kemampuan DAN Policy/izin; kuki Web tidak diterima. Penerbitan token pertama melalui Web; penerbitan API tidak memperluas kemampuan/masa berlaku token asal. Lihat [API-AUTH-001](blueprint/contracts/API-AUTH-001.md). Tidak ada registrasi publik atau rute csrf-cookie Sanctum tambahan.

## Cara mengembangkan

1. Baca [aturan lengkap](AGENTS.md), [indeks dokumentasi](INDEX.md), dan [indeks cetak biru](blueprint/INDEX.md).
2. Pelajari BR/NFR, CT, ADR, UI/API serta satu VS terkait; periksa [tugas berikutnya](implementation/NEXT_TASK.md).
3. Susun PLAN dan catat persetujuan nyata dalam APPROVAL pada docsNusacore/implementation/tasks/TASK-NNN, kemudian jalankan validator dari akar proyek.
4. Kerjakan cakupan yang disetujui, catat bukti aktual/REPORT, dan perbarui serah terima. Pengiriman mengikuti izin yang sesuai.

Model pengguna berada di app/Modules/System/UserManagement; peran/izin di AccessControl. Core menyimpan perintah pemasangan dan halaman fondasi. Manifest/penyedia fondasi dimuat eksplisit; registri lengkap tetap VS-015. Web menggunakan rute Laravel langsung dan Ziggy, bukan REST API aplikasi sendiri. API eksternal mengikuti matriks yang dibekukan. Wayfinder/Boost dilarang dan Docker tidak diwajibkan.

Preferensi sidebar/tema/aksen langsung diterapkan; UiPreferencesProvider pada akar aplikasi menggabungkan masukan 150 ms dan menyimpan satu per satu melalui rute Web Inertia asinkron dengan respons parsial ui. Kontrol tetap aktif; kegagalan mengembalikan pilihan terkonfirmasi dengan Coba lagi. Lihat [hasil pengukuran lokal dan batasnya](implementation/tasks/TASK-005/PERFORMANCE.md).

Komponen dasar tersedia untuk kartu/status/keadaan kosong/dialog konfirmasi dan kepala halaman; baca [panduan komponen](implementation/UI_COMPONENTS.md). Fondasi media internal memakai Spatie Media Library 11.23.16, cakram privat, Policy pemilik dan penggantian aman; baca [kontrak penggunaan](implementation/CORE_MEDIA.md). Tidak ada rute media umum; avatar/profil tulis pengguna tetap VS-009. Delapan migrasi lokal/testing telah diterapkan tanpa reset.

Seluruh dokumentasi baru berada di docsNusacore, memakai bahasa Indonesia. Katalog tetap 130 BR, 28 NFR, 27 CT, 28 ADR, 16 VS, 15 komponen UI, 11 aksen dan 20 operasi OpenAPI. Jalur penerbitan token disetujui Web + API terautentikasi pada TASK-004. Sasaran kinerja serta operasional cadangan yang belum diputuskan tetap berstatus usulan/menunggu penetapan.

![Diagram alur kerja Codex NusaCore](agent/workflow/nusacore-workflow-16x9.svg)

## Formulir bersama

VS-005 tersedia melalui [TASK-008](implementation/tasks/TASK-008/REPORT.md). Tombol Buat token membuka panel dengan validasi/fokus/konfirmasi perubahan; login tetap halaman dan pencabutan token tetap dialog. Panduan pemakaian dan pemulihan draf Kembali/Maju ada pada [komponen bersama](implementation/UI_COMPONENTS.md). Kata sandi/rahasia token tidak diingat dalam draf. Login memerlukan JavaScript aktif; kontrol terkunci sampai hidrasi dan metode HTML tetap POST.

Pada Windows dengan mod_php Apache, bootstrap/app.php memakai Env::disablePutenv untuk menghindari lingkungan proses bersama antarutas. CLI/FPM tidak berubah. Setelah interupsi, periksa layanan SSR 13715 sebelum menyimpulkan HTML SSR tersedia; jangan menghentikan 13714 milik proyek lain. Kandidat berikutnya TASK-009/VS-006 belum dimulai.

## Riwayat aman setelah logout dan ikon ruang kerja

[TASK-009](implementation/tasks/TASK-009/REPORT.md) memperbaiki salinan halaman yang dapat terlihat melalui Back sesudah keluar, walaupun sesi server sudah berakhir. [Panduan privasi riwayat](implementation/SESSION_PRIVACY.md) menjelaskan no-store, enkripsi HTTPS, penanda/memori HTTP, validasi ulang dokumen dan tab ganda. Muat ulang aplikasi setelah pembaruan untuk memakai bundel baru. Ikon navigasi/kepala/kartu/palet kini memakai warna ruang kerja bersama yang tetap terbaca terang/gelap. Tidak ada dependensi/migrasi baru. Kandidat Infrastruktur Tabel kini TASK-010/VS-006, belum dimulai.

Pusat notifikasi kini memakai tabel server, pencarian/penyaring/paginasi, tampilan pribadi tersimpan, pilihan massal dan unduhan CSV privat berizin. Baca [infrastruktur tabel](implementation/TABLES.md), termasuk pekerja antrean ekspor lokal dan pembersihan kedaluwarsa. Dua izin notifikasi dan 24 data demo tambahan tersedia secara idempoten; kata sandi/preferensi/data lama tidak direset oleh pengisi data.

Perkembangan 10 Desember 2026: VS-007 selesai melalui TASK-011. [Otorisasi UI dan perintah](implementation/UI_AUTHORIZATION.md) memakai Gate terkini, palet berikon, registri konteks dan pintasan bersama. Lihat [STATUS](implementation/STATUS.md) untuk keadaan terbaru; kandidat berikutnya TASK-012/VS-008. Tindak lanjut TASK-009 serta TASK-010/011 sudah dikirim melalui 10c8ae5 dan e69c8e9 pada 10 Desember 2026.

TASK-012/VS-008 (10 Desember 2026) selesai lokal: [panduan empat ruang kerja dan linimasa aktivitas](implementation/GUIDES_AND_ACTIVITY.md). Izin audit baru terdaftar, contoh lokal menggunakan kejadian yang telah tersimpan tanpa audit palsu. Belum dikomit/dikirim; kandidat berikutnya TASK-013/VS-009 Manajemen Pengguna.
