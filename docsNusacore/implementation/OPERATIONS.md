# Panduan Pengoperasian NusaCore

Acuan operasi TASK-032,15 Desember 2026; riwayat TASK-021 dan penerimaan lokal TASK-027 / VS-016 tetap dipertahankan. Pengembangan lokal sudah berjalan langsung pada Windows/Laragon. Petunjuk Linux adalah prosedur penerapan yang harus disesuaikan dan diuji pada server tujuan; bukan bukti penerapan produksi.

## Pemeriksaan dan diagnosis

Jalankan dari akar proyek dengan PHP yang sesuai. Diagnostik tidak memasang paket, memigrasikan data, memperbaiki layanan, atau menghapus log.

```bash
php artisan nusacore:about
php artisan nusacore:about --json
php artisan nusacore:doctor
php artisan nusacore:doctor --json
php artisan migrate:status
php artisan inertia:check-ssr
```

about menampilkan produk, versi fondasi/cetak biru/skema. doctor menggabungkan sembilan pemeriksaan kesehatan dengan empat pemeriksaan kompatibilitas. Status kritis menghasilkan kode keluar 1; peringatan tetap 0 sehingga kode 0 saja tidak berarti siap produksi. Periksa seluruh status dan anjurannya.

Kompatibilitas membandingkan manifest dengan baseline kode, paket PHP wajib/transitif terpasang dengan composer.lock dan platform PHP/ekstensi, paket Node langsung dengan package-lock.json serta engine Vite, dan 15 migrasi fondasi terbaru yang harus tercatat pada PostgreSQL. Pada turunan, total skema mengikuti migrasi bisnis yang dirilis sesuai [panduan integrasi](PROJECT_INTEGRATION.md). Pemeriksaan Node ini mengharuskan dependensi build/SSR lengkap. Ini bukan audit advisori keamanan terkini, pemecah seluruh graf dependensi npm, atau pembuktian kompatibilitas semua sistem operasi.

Halaman /system/health tetap memakai sembilan pemeriksaan Web. Web tidak menjalankan proses OS untuk mencari versi Node. Pemeriksaan CLI tidak menyediakan API baru atau memberi hak tambahan pada pengguna.

## Pengawas dan autostart setiap instalasi

`php artisan nusacore:runtime` mengawasi worker table-exports, menjalankan schedule:run tiap menit dan memulai SSR ketika belum sehat. Kunci OS per direktori mencegah dua pengawas identik. Proses menggunakan executable/akar absolut; tidak mengubah server, domain atau PostgreSQL. Jangan memasang cron/pengelola worker kedua untuk antrean/jadwal yang sama.

Pada Windows jalankan dari akar proyek:

```powershell
& ./tools/runtime/install-windows.ps1
```

Installer menyimpan entri HKCU Run beridentitas hash direktori dan memulai pengawas tersembunyi. Sesudah komputer restart, layanan diluncurkan ketika pengguna Windows tersebut login; ini bukan layanan boot sebelum login. Executable dapat diberikan lewat -PhpPath/-NodePath. Periksa registri aktual, heartbeat, proses dan kesehatan sesudah login. TASK-032 tidak me-reboot komputer pengguna. Melepas autostart: installer dengan -Uninstall, kemudian `php artisan nusacore:runtime --stop` bila hendak menghentikan proses aktif. Uninstall hanya menghapus entri aplikasi itu.

Pada OS dengan systemd, salin dan sesuaikan tools/runtime/nusacore-runtime.service.example dengan APP_USER, APP_ROOT, PHP_EXECUTABLE serta NODE_EXECUTABLE instalasi. Pasang unit dengan nama unik per aplikasi, aktifkan dan uji pada akun layanan tujuan; atur RUNTIME_SERVICE_UNIT sesuai nama unit agar readiness dapat membaca status is-enabled aktual. Pengelola lain dapat menjalankan perintah pengawas yang sama dengan restart saat gagal. Konfigurasi ini portabel sebagai prosedur; belum membuktikan Linux/server pengguna.

Berkas runtime.json dan runtime-autostart.json privat hanya petunjuk. Pemilik proses/port dan mekanisme autostart aktual harus tetap diverifikasi. Hentikan dengan perintah --stop agar proses terjadwal/restore selesai. Setelah build atau perubahan kode layanan, muat ulang hanya proses milik instalasi itu. Pengawas tidak menghentikan listener SSR yang sudah sehat dan tidak diambil alih olehnya.

`php artisan nusacore:readiness --json` memeriksa instalasi saat ini: kompatibilitas, konfigurasi keamanan, heartbeat layanan, jadwal backup dan bukti restore. Kode keluar1 berarti masih ada status selain sehat; HTTP lokal/debug tetap menjadi peringatan produksi yang jujur. Perintah ini tidak memilih OS/server/domain atau mengatur HTTPS secara otomatis.

## Proses lokal Windows

SSR khusus NusaCore memakai 127.0.0.1:13715 dan bootstrap/ssr/app.js. Port 13714 milik proyek lain. Catatan PID pada storage/app/private hanya petunjuk; selalu periksa pemilik proses aktual, command line absolut dan pemilik port sebelum menghentikan proses.

```powershell
Get-NetTCPConnection -LocalPort 13715 -State Listen | Select-Object OwningProcess
Get-CimInstance Win32_Process -Filter "ProcessId = PID_YANG_DIPERIKSA" | Select-Object ProcessId,ExecutablePath,CommandLine
```

Ganti PID_YANG_DIPERIKSA dengan angka aktual. Jika argumen tidak menunjuk NusaCore atau kepemilikan belum jelas, hentikan prosedur. Sesudah pemilik cocok dan restart disetujui, hentikan hanya PID tersebut, lalu mulai satu proses baru secara tersembunyi:

```powershell
Start-Process -FilePath "C:\Program Files\nodejs\node.exe" -ArgumentList @("C:\laragon\www\nusacore\bootstrap\ssr\app.js") -WorkingDirectory "C:\laragon\www\nusacore" -WindowStyle Hidden -PassThru
Start-Process -FilePath "C:\laragon\bin\php\php-8.4.16-Win32-vs17-x64\php.exe" -ArgumentList @("C:\laragon\www\nusacore\artisan","queue:work","database","--queue=table-exports","--sleep=2","--tries=1","--timeout=60") -WorkingDirectory "C:\laragon\www\nusacore" -WindowStyle Hidden -PassThru
```

Contoh ini memakai lokasi workspace saat verifikasi; sesuaikan executable yang benar. Jangan jalankan bila proses yang sama masih hidup. Gunakan queue:work; queue:listen dapat membuka jendela CMD berulang pada Windows. Tulis kembali metadata PID privat hanya setelah proses baru diverifikasi.

Perubahan sumber frontend membutuhkan build klien/SSR sebelum restart SSR. Perubahan dokumentasi/CLI saja tidak membutuhkan build ulang. Sesudah restart, periksa inertia:check-ssr, HTML awal dan hidrasi halaman terdampak, serta konsol. Saat SSR terganggu, aplikasi dengan throw_on_error=false dapat memakai perenderan klien; bukti gangguan/pemulihan asli berada pada TASK-003, dan SSR/hidrasi halaman terbaru pada TASK-020. Jangan mengartikan HTTP 200 sebagai bukti SSR.

## Pengelolaan pada Linux/server

Paragraf berikut menjelaskan alternatif pengelolaan proses terpisah bila tidak memakai nusacore:runtime. Gunakan satu pola pelaksana per instalasi.

Gunakan akun layanan terbatas, direktori public sebagai document root, HTTPS dan pengelola proses systemd/Supervisor. Jalankan SSR dengan argumen absolut node /lokasi/nusacore/bootstrap/ssr/app.js, direktori kerja proyek, Restart=on-failure dan log privat. Jalankan pekerja dengan php /lokasi/nusacore/artisan queue:work database --queue=table-exports --sleep=2 --tries=1 --timeout=60. Sesuaikan waktu henti pengelola proses agar pekerjaan dapat selesai.

Jika tidak memakai nusacore:runtime, jadwalkan php /lokasi/nusacore/artisan schedule:run tiap menit pada akun layanan; jangan gunakan kedua pelaksana sekaligus. Satu pemanggilan manual bukan bukti penjadwal OS sudah terpasang. Daftar jadwal dapat diperiksa melalui schedule:list. Kebijakan retensi log dan pembersihan media tetap mengikuti simulasi/persetujuan masing-masing; jangan menjadwalkan opsi apply tanpa izin.

Heartbeat worker berasal dari peristiwa Looping pada koneksi database dan antrean table-exports; antrean kosong tidak membuktikan proses sehat. Heartbeat penjadwal harus baru dan tidak boleh dibuat manual agar kartu terlihat sehat. Setelah pengiriman kode, muat ulang hanya proses milik aplikasi dengan mekanisme layanan yang ditinjau.

## Cadangan dan pemulihan

Fitur terbaru tersedia melalui [Backup & Restore](BACKUP_RESTORE.md). Bagian di bawah mempertahankan prosedur/latihan historis TASK-021; arsip produk TASK-032 memakai .ncb dan bukan Laravel Crypt.

Tetapkan operator, frekuensi, retensi, enkripsi, lokasi di luar server, pengujian pemulihan dan target kehilangan/waktu pulih per penerapan. Penetapan ini masih keputusan penerapan. Arsip database saja tidak menyertakan berkas media atau kunci aplikasi; cadangkan media privat dan simpan konfigurasi/kunci secara aman dengan akses terpisah.

Gunakan pg_dump dari versi yang sesuai dengan server. Format custom menghasilkan arsip untuk pg_restore. Simpan arsip di luar public; gunakan kredensial melalui berkas .pgpass berizin terbatas atau lingkungan proses privat, bukan argumen perintah atau dokumentasi.

```bash
pg_dump --format=custom --no-owner --no-acl --file=/lokasi/privat/database.dump NAMA_DB_SUMBER
createdb NAMA_DB_UJI_KOSONG
pg_restore --exit-on-error --single-transaction --no-owner --no-acl --dbname=NAMA_DB_UJI_KOSONG /lokasi/privat/database.dump
```

Contoh adalah prosedur manual, bukan perintah yang boleh diarahkan langsung ke database aktif. Verifikasi nama/host/port/identitas tujuan dan pastikan tujuan terpisah sebelum pemulihan. Pulihkan media ke direktori terpisah. Cocokkan tabel, jumlah dan sidik isi baris, referensi media serta SHA-256 berkas; lanjutkan pemeriksaan aplikasi pada lingkungan uji. Jangan menjalankan migrate:fresh, menimpa DB sumber, atau merotasi APP_KEY sebagai bagian latihan.

Latihan TASK-021 benar-benar membuat dump snapshot PostgreSQL lokal dan memulihkannya ke DB baru berawalan nusacore_task021_restore_. Semua 23 tabel memiliki jumlah dan SHA-256 isi sama; dua berkas media privat dipulihkan dan satu referensi media ditemukan. DB uji milik tugas dibersihkan setelah pemeriksaan. DB sumber/nusacore_testing tidak dipulihkan atau dihapus. Ringkasan aman: [BACKUP_RESTORE.json](tasks/TASK-021/BACKUP_RESTORE.json).

Arsip DB lokal dipertahankan terenkripsi dengan Laravel Crypt di storage/app/private/task021-recovery-*/database.dump.enc; putaran enkripsi/dekripsi diverifikasi dan dump plaintext buatan tugas dihapus. Arsip memerlukan APP_KEY asli yang harus dijaga di luar arsip. Salinan media dan daftar sidik tetap privat; cadangan ini belum merupakan penyimpanan terenkripsi di luar server atau rencana pemulihan bencana produksi. Helper verify_backup_restore.php/attest_backup.php adalah bukti latihan terikat workspace ini; jangan menjalankannya sebagai perintah pemeliharaan umum.

Bukti storage/app/private/backup-verification.json ditulis hanya setelah latihan berhasil, berisi restore_tested=true, backup_sha256, database_fingerprint=SHA-256 nama database sumber dan verified_at Unix. Kartu kesehatan menganggap bukti operator valid selama tujuh hari; keberadaan JSON saja tidak memverifikasi ulang arsip. Periksa artefak dan hasil latihan saat memperbaruinya.

## Syarat sebelum produksi

API fondasi dan penerimaan terpadu VS-016 sudah selesai pada TASK-022–027. Penerimaan produksi per aplikasi memerlukan HTTPS/kuki aman/debug nonaktif, penjadwal dan pengelola proses terpasang, uji di server sasaran serta cadangan di luar server. PHP/Node/DB/ekstensi harus sesuai versi yang ditinjau. PostgreSQL 14.5 hanya baseline lokal lama yang terbukti; dokumentasi resmi PostgreSQL 14 kini menyatakannya tidak didukung. Rencanakan peningkatan ke versi yang didukung pada tugas terpisah dengan uji pemulihan dan kompatibilitas; TASK-021 tidak mengubah server database.

## Sumber primer

- [PostgreSQL 14: pg_dump](https://www.postgresql.org/docs/14/app-pgdump.html) dan [pg_restore](https://www.postgresql.org/docs/14/app-pgrestore.html): format arsip dan pemulihan.
- [Laravel 13: penerapan](https://laravel.com/php/docs/13.x/deployment): konfigurasi server dan layanan.
- [Inertia 3: SSR](https://laravel.com/inertia/docs/server-side-rendering): proses perenderan dan penanganan gangguan.
- Detail penerapan mengikuti kode/konfigurasi yang terpasang di workspace; dokumen resmi daring tidak mengubah lockfile proyek.
