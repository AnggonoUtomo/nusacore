# Menggunakan ulang NusaCore sebagai templat aplikasi

NusaCore menyediakan fondasi satu organisasi per instalasi. Buat salinan kode dan lingkungan baru untuk setiap aplikasi. Server, OS dan domain mengikuti kebutuhan aplikasi itu; gunakan [baseline Laragon](TEMPLATE_BASELINE.md) serta [matriks kompatibilitas](../COMPATIBILITY_MATRIX.md) untuk menilai lingkungan. Panduan ini tidak mensyaratkan satu server produksi tertentu.

## 1. Siapkan salinan kode yang bersih

Gunakan Git dari revisi fondasi yang sudah diterima. Contoh PowerShell berikut membuat direktori baru; ganti nama dan lokasi sesuai proyek.

Gunakan revisi **2d69a87** atau revisi lebih baru yang sudah diterima; revisi ini memuat pemasangan TASK-028, struktur TASK-029, peran, backup dan akun/email TASK-034. Git clone hanya mengambil commit. Pemasangan baru terisolasi TASK-028 tetap bukti historis sebelum tambahan dua migrasi TASK-034; penerimaan aplikasi tujuan dilakukan pada revisi/skema yang benar-benar digunakan. Sesudah instalasi, lanjutkan [panduan integrasi proyek turunan](PROJECT_INTEGRATION.md) untuk modul bisnis, izin, UI dan pembaruan fondasi.

```powershell
git clone --no-local C:/laragon/www/nusacore C:/laragon/www/aplikasiku
Set-Location C:/laragon/www/aplikasiku
git rev-parse HEAD
```

Clone mengambil berkas terlacak, bukan data aplikasi lokal. Jangan menyalin direktori workspace secara keseluruhan. Jangan bawa `.env`, APP_KEY, akun/token, dump database, media privat, sesi/cache/log, `public/hot`, `public/build`, `bootstrap/cache/*.php`, `bootstrap/ssr`, `vendor` atau `node_modules` dari aplikasi sumber. Direktori kosong dan `.gitignore` penyimpanan dipertahankan. Pasang dependensi kembali dari lockfile.

Simpan revisi asal sebagai catatan proyek. Atur remote Git aplikasi turunan ke repositorinya sendiri sebelum mengirim perubahan. `nusacore.json` tetap mencatat versi fondasi/cetak biru/skema yang dipakai; jangan mengganti angka atau identitas produk fondasi untuk menyamarkan ketidakcocokan diagnostik.

`AGENTS_NusaCore.md` tetap menjadi referensi. Pengguna menulis `AGENTS.md` baru untuk aturan aplikasi turunan, termasuk cakupan, domain bisnis, persetujuan dan batas lingkungan. Salinan ini tidak membuat instruksi proyek tersebut secara otomatis.

## 2. Cocokkan alat dan pasang paket terkunci

Pastikan CLI memakai PHP yang sama dengan persyaratan Composer, beserta ekstensi yang diperlukan. Referensi penerimaan memakai PHP 8.4.16, Node 24.12.0/npm 11.6.4 dan PostgreSQL 14.5 pada Windows/Laragon. Ini bukti lingkungan lokal, bukan klaim bahwa semua versi/OS telah diuji. Cocokkan juga engine Node Vite pada lockfile; pemeriksaan minimal Node dalam setup tidak menggantikan batas engine paket. Pengolahan avatar memerlukan GD/WebP yang sesuai.

```powershell
php --version
node --version
npm --version
composer install --no-scripts --no-plugins --no-interaction
npm ci --ignore-scripts --no-audit --fund=false
```

Jangan menjalankan `composer update` atau `npm update` untuk membuat turunan. `composer.lock` dan `package-lock.json` harus tetap sama. Larangan paket fondasi tetap berlaku. Opsi tanpa skrip memisahkan pemasangan paket dari langkah aplikasi yang dijalankan secara sadar di bawah. Audit advisori dilakukan sesuai kebutuhan perubahan dependensi; bukti pemasangan ini bukan audit advisori baru.

## 3. Buat konfigurasi dan database milik aplikasi baru

Salin `.env.example` hanya bila `.env` belum ada. Periksa bahwa terminal berada di direktori turunan.

```powershell
if (Test-Path -LiteralPath .env) { throw '.env sudah ada; periksa sebelum melanjutkan.' }
Copy-Item -LiteralPath .env.example -Destination .env
$newDirectories = @('storage/app/private/media', 'storage/app/public', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'bootstrap/cache')
$newDirectories | ForEach-Object { New-Item -ItemType Directory -Path $_ -Force | Out-Null }
```

Dengan administrator PostgreSQL, buat role dan database kosong khusus aplikasi. Contoh pada sesi `psql` berikut memakai permintaan kata sandi tersembunyi; jangan menaruh kata sandi pada argumen perintah, Git atau dokumentasi.

```sql
CREATE ROLE aplikasiku LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE;
\password aplikasiku
CREATE DATABASE aplikasiku OWNER aplikasiku;
REVOKE CONNECT ON DATABASE aplikasiku FROM PUBLIC;
```

Gunakan role tersebut untuk koneksi aplikasi, bukan akun administrator PostgreSQL. Pastikan database tujuan kosong dan namanya berbeda dari sumber maupun database pengujian. Jangan memulihkan dump NusaCore untuk pemasangan awal. Setup aplikasi tidak membuat server, role atau database PostgreSQL.

Isi `.env` secara privat:

| Bagian | Penyesuaian per aplikasi |
|---|---|
| Identitas | `APP_NAME`, `APP_URL`, `VITE_APP_NAME`; hostname/domain dan document root menunjuk `public` proyek baru |
| Database | `DB_CONNECTION=pgsql`, host/port, `DB_DATABASE`, `DB_USERNAME`, kata sandi baru; hapus `DB_URL` warisan bila ada |
| Kunci | `APP_KEY` baru, dibuat sekali untuk instalasi baru; jangan menyalin atau merotasi kunci aplikasi lama |
| Sesi | `SESSION_DRIVER=file`, `SESSION_COOKIE` unik, `SESSION_DOMAIN=null` untuk host lokal, enkripsi tetap aktif |
| Cache | `CACHE_STORE=file` dan `CACHE_PREFIX` unik; file cache/sesi berada di storage turunan |
| Antrean | `QUEUE_CONNECTION=sync` boleh untuk alur bawaan; ekspor tetap membutuhkan worker koneksi `database`, antrean `table-exports` |
| Penyimpanan | Storage/media milik proyek baru; bila memakai S3/MinIO, gunakan kredensial dan bucket/prefix aplikasi itu |
| Redis opsional | Prefix/DB/koneksi sesuai alokasi aplikasi; layanan Redis tersedia tidak berarti backend itu sudah diuji |
| Integrasi | Email, objek penyimpanan, broadcast dan layanan lain memakai konfigurasi aplikasi baru; kosongkan rahasia/demo yang tidak diperlukan |

Contoh identitas lokal: `APP_NAME="Aplikasiku"`, `APP_URL=http://127.0.0.1:18728`, `SESSION_COOKIE=aplikasiku_session`, `CACHE_PREFIX=aplikasiku_`, `REDIS_PREFIX=aplikasiku_`. Pilih port kosong sendiri. Kuki tidak dibatasi oleh nomor port, sehingga nama kuki unik tetap diperlukan bila beberapa aplikasi memakai host yang sama. Label/logo NusaCore yang tertulis di komponen UI tidak semuanya berasal dari APP_NAME; penyesuaian merek merupakan perubahan UI proyek turunan yang ditinjau terpisah.

## 4. Atur SSR sebelum membangun

Port SSR mempunyai dua sisi yang harus sama:

1. `.env`: `INERTIA_SSR_URL=http://127.0.0.1:13728`.
2. `vite.config.js`: ubah konfigurasi `inertia({ ssr: { host: '127.0.0.1', port: 13715 } })` menjadi port aplikasi baru, misalnya `13728`.

Mengubah URL `.env` saja tidak mengubah port yang tertanam di bundel Node. Jangan memakai 13714/13715 jika keduanya milik aplikasi lain. Setelah perubahan konfigurasi port atau nama Vite, bangun bundel dari proyek turunan:

```powershell
php artisan package:discover
php artisan key:generate
npm run build
```

`key:generate` hanya untuk `.env` baru yang kuncinya masih kosong. `npm run build` membangun klien dan SSR. Jangan menyalin hasil build sumber atau menyisakan `public/hot` dari dev server lain. Bila memakai dev server Vite, tetapkan juga port/HMR khusus aplikasi dan sesuaikan APP_URL; pembuktian tugas ini memakai bundel build, bukan dev server.

## 5. Jalankan setup dan admin pertama

Jalankan proses SSR dari direktori proyek turunan, lalu pemeriksaan pemasangan. Pada terminal lain:

```powershell
php artisan inertia:start-ssr
```

```powershell
php artisan nusacore:setup --check
php artisan nusacore:setup
```

`--check` hanya membaca prasyarat. Perbaiki status kritis terlebih dahulu. Setup interaktif meminta konfirmasi migrasi database terkonfigurasi, lalu konfirmasi dan identitas admin pertama. Pastikan nama database benar sebelum menjawab ya. Buat kata sandi privat minimal 12 karakter dengan huruf besar/kecil, angka dan simbol. Tidak ada akun/kata sandi publik bawaan. Setup menanam peran/izin fondasi, tanpa menyalin akun/log/data demo sumber.

Pengulangan setup aman untuk melanjutkan pemasangan: migrasi yang selesai tidak diulang dan admin valid yang ada tidak diganti. Jangan memakai `migrate:fresh`, seed demo, pemulihan dump sumber atau rotasi kunci untuk menyelesaikan setup. Mode tanpa interaksi ditolak untuk mutasi; mode produksi memerlukan prosedur operasional tersendiri. Sebelum migrasi pertama, doctor boleh melaporkan skema belum tersedia; `setup --check` memeriksa prasyarat dan tidak mensyaratkan skema sudah terpasang.

## 6. Terima instalasi baru

Untuk pemeriksaan lokal, jalankan HTTP hanya pada port tujuan yang kosong:

```powershell
php artisan serve --host=127.0.0.1 --port=18728
```

Masuk dengan admin baru. Periksa dasbor, daftar pengguna, Role & permission, Pengaturan Global, Registri Modul, Log Masuk/Log Audit dan Kesehatan Sistem. Data turunan harus berasal dari setup atau tindakan pada instalasi baru. Buat token dari halaman Token API dengan kemampuan yang diperlukan dan masa berlaku terbatas, periksa API memakai Bearer melalui [kontrak API](../blueprint/contracts/API-AUTH-001.md), lalu cabut token uji. Rahasia token tidak disimpan sebagai bukti publik. Web tetap menggunakan jalur Inertia langsung.

Jalankan worker ekspor dan satu putaran penjadwal pada proyek yang sama:

```powershell
php artisan queue:work database --queue=table-exports --sleep=1 --tries=1
php artisan schedule:run
php artisan inertia:check-ssr
php artisan nusacore:about --json
php artisan nusacore:doctor --json
```

Gunakan terminal/proses terpisah untuk worker yang berjalan terus. `schedule:run` satu kali membuktikan pelaksanaan lokal saat itu, bukan pemasangan penjadwal OS. Doctor harus tanpa kritis; catat peringatan yang masih benar, misalnya HTTPS/kuki/debug lokal dan belum adanya uji pemulihan milik database baru. Jangan menyalin heartbeat/backup-verification dari sumber atau menulis bukti sehat buatan. Bukti cadangan database sumber tidak berlaku bagi turunan.

Pada Windows, helper latar belakang dijalankan dengan `Start-Process -WindowStyle Hidden`, working directory dan argumen path absolut milik aplikasi, serta log privat milik aplikasi itu. Saat menghentikan/memulai ulang, periksa pemilik executable, command line, PID dan port. Jangan menghentikan semua proses PHP/Node. Untuk layanan tetap/produksi, ikuti [panduan operasional](OPERATIONS.md) sesuai lingkungan tujuan; bukti lokal tidak memasang pengelola layanan atau penjadwal OS.

Simpan revisi sumber, hash lockfile, versi alat, hasil setup/doctor, fungsi yang benar-benar diuji dan batas bukti. Jangan mengulang seluruh pengujian fondasi yang masih berlaku. Perubahan bisnis/UI aplikasi turunan memerlukan verifikasi pada bagian yang terdampak.

## Bukti TASK-028

Pembuktian khusus tugas disimpan terpisah dari panduan ini pada [laporan TASK-028](tasks/TASK-028/REPORT.md). Target baru memakai direktori, DB/role, APP_KEY, storage, kuki dan port berbeda; data sumber diperiksa sebelum/sesudah. Catatan hasil nyata dan peringatan menjelaskan batas kompatibilitas yang terbukti. Salinan uji tidak menjadi aplikasi produksi atau templat berisi data pelanggan.

## Struktur modular setelah TASK-029

Gunakan revisi yang memuat penyelesaian TASK-029 untuk lokasi halaman/migrasi/seeder terbaru. Halaman memakai Pages/System dan migrasi/seeder berada pada database modul/Core. Pemetaan autoload serta discovery sudah tersedia; alur setup/db:seed standar tetap sama. Lihat [panduan struktur](MODULE_STRUCTURE.md) untuk penelusuran, namespace seeder dan penambahan modul. Jangan mereset instalasi lama karena perpindahan berkas.

## Peran administrasi pada aplikasi turunan

Menurut [A10](../blueprint/amendments/AMENDMENT-A10.md), pemasangan baru membuat developer pertama dengan super-system. Buat akun admin aplikasi melalui Pengguna dan tetapkan super-admin dari sesi developer. Kedua peran hanya terlihat oleh developer; admin aplikasi mengelola peran biasa sesuai izin. Instalasi lama tidak dipromosikan otomatis: pilih akun developer eksplisit melalui CLI di [panduan akses](ACCESS_CONTROL.md). Tidak ada akun atau kata sandi bawaan publik.


## Operasi dan penerimaan tiap aplikasi turunan — TASK-032

Setiap turunan memilih lingkungan/server/OS/domain sendiri dengan tetap memenuhi baseline [Laragon](TEMPLATE_BASELINE.md). Setelah setup dan build, pasang pengawas/autostart menurut [OPERATIONS](OPERATIONS.md); jangan menyalin metadata PID, heartbeat, katalog backup atau entri autostart NusaCore ke aplikasi baru. Setiap direktori memiliki identitas layanan tersendiri.

Aktifkan backup harian pada Pengaturan Global menggunakan akun super-system, buat backup manual dengan konfirmasi, unduh salinan ke luar mesin, lalu lakukan restore aktual pada database/direktori terisolasi milik aplikasi tersebut. Panduan [Backup & Restore](BACKUP_RESTORE.md) menjelaskan arsip/kunci asal, batas media dan prosedur saat gagal. Bukti backup atau instalasi NusaCore tidak otomatis berlaku bagi turunan.

Jalankan `php artisan nusacore:readiness --json` pada instalasi tujuan. Catat versi PHP/PostgreSQL/Node/ekstensi,15 migrasi/empat kompatibilitas, worker, penjadwal, SSR, jadwal backup, uji restore, izin direktori/kapasitas dan konfigurasi HTTPS/kuki/debug. Periksa autostart setelah restart/login OS secara nyata dan pastikan salinan luar mesin dapat diambil. Selesaikan peringatan produksi di lingkungan tujuan; tidak perlu menentukan satu server/OS/domain untuk seluruh aplikasi.

Contoh systemd disediakan untuk disesuaikan operator; penerimaan Windows/Laragon sumber tidak membuktikan sistem operasi lain. PostgreSQL14.5 tetap baseline lokal yang pernah dibuktikan; status dukungan vendor dan rencana peningkatan harus ditinjau terpisah sebelum produksi.

## Password dan email aplikasi turunan — TASK-034

[ACCOUNT_EMAIL](ACCOUNT_EMAIL.md) menjadi pegangan penggunaan/integrasi: password profil, konfigurasi email lokal/online, aktivasi dan batas sesi/token. Instalasi baru memiliki baseline 15 migrasi; dua migrasi baru tetap di modul pemilik. Akun lama tidak diwajibkan verifikasi secara massal. Konfigurasikan pengirim dan aktifkan kewajiban sesuai kebutuhan aplikasi, lalu buktikan email uji → buat akun latihan → verifikasi → akses, serta perubahan password lintas perangkat.

Jangan menyalin mail_settings/APP_KEY atau kredensial NusaCore. Gunakan ConfiguredMail untuk email transaksional modul agar konfigurasi tersimpan dibaca setiap kali mengirim. Saat online ganti profil MailHog ke SMTP dengan TLS dan APP_URL HTTPS. Buat backup skema 15 dan uji restore terisolasi di aplikasi tujuan; arsip skema 13 hanya untuk kode/skema asal. Tidak ada satu server/OS/domain wajib bagi semua proyek.
