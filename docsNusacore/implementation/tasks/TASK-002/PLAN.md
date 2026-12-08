# PLAN — Pemasangan awal Laravel 13

Status: DISETUJUI_PENGGUNA
Task ID: TASK-002
Vertical Slice: VS-001
Versi rencana: 2, 9 Desember 2026 (Asia/Jakarta); melanjutkan pemasangan yang disetujui pada 8 Desember 2026.
ID kebutuhan: BR-001, BR-004, BR-005, BR-008, BR-011, NFR-003, NFR-017, NFR-018, NFR-019, NFR-028.
Kontrak perintah: CT-023/027 sebagai batas pemasangan dan kompatibilitas; perintah khusus NusaCore belum diimplementasikan pada langkah ini.
ADR dan kontrak UI: ADR-001/003/017/018/019/021/022/023/024; kontrak UI tetap acuan untuk tahap berikutnya.
Tujuan dan batas pekerjaan: memasang kerangka Laravel 13 PHP pada akar workspace yang sudah berisi dokumentasi. Gunakan PHP 8.4.16 dan Composer 2.9.7 yang telah tersedia; Laravel 13 mensyaratkan PHP minimal 8.3. Ini langkah awal VS-001 sesuai permintaan pengguna, bukan penyelesaian seluruh VS.
Modul/berkas yang direncanakan: artisan, composer.json/lock, app/**, bootstrap/**, config/**, database/**, public/**, resources/**, routes/**, tests/**, phpunit.xml, berkas konfigurasi bawaan kerangka; penyesuaian .gitignore, .env.example, README.md, COMPATIBILITY_MATRIX.md dan implementation/**. .env serta vendor/ bersifat lokal dan tidak dimasukkan ke Git. Dokumen/AGENTS.md/riwayat Git yang sudah ada tidak ditimpa paket kerangka.
Jalur Web/API yang diizinkan: halaman awal Web bernama home untuk membuktikan aplikasi berjalan; tidak membuat REST API, autentikasi/registrasi publik, atau API diagnostik. Halaman awal sementara berbahasa Indonesia dan tidak bergantung pada aset Node.
Migrasi dan prosedur pemulihan: tidak membuat basis data atau menjalankan migrasi. Pengaturan koneksi diarahkan ke PostgreSQL untuk tahap berikutnya; sesi/tembolok berkas dan antrean sinkron memungkinkan pemeriksaan awal tanpa basis data. Sumber migrasi/model bawaan ditinjau dan dicatat sebagai belum diterapkan; kontrak ULID wajib diselesaikan sebelum migrasi NusaCore. Pemulihan memakai commit dokumentasi 3c702c1 dan daftar berkas baru; jangan menghapus perubahan pengguna.
Otorisasi dan perlindungan data: persetujuan berasal dari pesan pengguna yang meminta pemasangan; catat kutipan dalam APPROVAL.md. Kunci aplikasi dibuat lokal dan tidak dicatat; jangan menampilkan isi .env/kredensial. Tidak membuat akun, token, atau data contoh.
Dependensi dan pemeriksaan paket terlarang: gunakan paket kerangka resmi laravel/laravel v13.11.0 dan Laravel Framework 13.x yang kompatibel, beserta dependensi PHP bawaannya. Periksa manifest sebelum pemasangan, larang laravel/wayfinder dan laravel/boost melalui konflik Composer, matikan skrip/pengaya saat pengambilan awal, lalu periksa rencana resolusi sebelum mengunduh dependensi. Tidak memasang Docker atau dependensi Node pada langkah PHP ini; jangan menjalankan skrip bawaan yang otomatis bermigrasi.
Pemeriksaan UI/UX dan SSR: periksa halaman awal lewat HTTP/peramban; antarmuka ini sementara menggunakan Blade. Inertia React SSR, Ziggy, dan pengujian hidrasi tetap belum dikerjakan; jangan menyatakan SSR Inertia lulus.
Pengujian dan bukti penerimaan terukur: check-plan lulus sebelum pemasangan; validasi Composer dan persyaratan platform; audit dependensi; artisan --version/about/route:list; pengujian bawaan yang sesuai tanpa migrasi; halaman Web memberi 200; paket terlarang tidak ada pada manifest/lock/paket terpasang; dokumentasi lama tetap tersedia; check-report dan pemeriksaan Git tanpa rahasia.
Risiko, hambatan, dan asumsi: installer bawaan dapat menjalankan migrasi atau menimpa dokumentasi jika langsung dipakai pada akar; unduh kerangka tanpa pemasangan ke direktori sementara, periksa benturan, lalu salin hanya berkas yang diizinkan. PostgreSQL tersedia sebagai paket lokal tetapi koneksi/basis data belum diasumsikan siap. Perubahan antarmuka sementara tidak menjadi kontrak desain modul final.
Hal yang secara tegas di luar cakupan: mengubah PHP sistem, migrasi, penciptaan basis data/admin, implementasi modul bisnis, Inertia/React/SSR, Ziggy/Sanctum, layanan setup/diagnostik NusaCore, penyelesaian VS-001, commit/push baru.
Referensi persetujuan manusia: pesan pengguna pada 8 Desember 2026 yang meminta pemasangan Laravel 13 PHP sebagai langkah awal; lihat APPROVAL.md. Persetujuan terdahulu untuk commit/push dokumentasi tidak diperluas ke pekerjaan aplikasi ini.

## Sumber resmi yang diperiksa

Penyesuaian lokal yang diperlukan setelah pemeriksaan: virtual host `C:/laragon/etc/apache2/sites-enabled/auto.nusacore.test.conf` masih melayani akar workspace. Simpan salinannya di direktori sementara pemasangan, ubah hanya akar situs NusaCore menjadi `C:/laragon/www/nusacore/public`, uji konfigurasi Apache, lalu muat ulang konfigurasi secara tertib. Ini bagian penyesuaian lokal untuk menjalankan Laravel dengan aman; tidak mengubah PHP atau situs lain. Jangan menampilkan isi `.env` saat memeriksa akses HTTP.

- https://laravel.com/php/docs/13.x/installation
- https://laravel.com/php/docs/13.x/releases — PHP minimal 8.3 dan dukungan 8.3–8.5.
- https://raw.githubusercontent.com/laravel/laravel/13.x/composer.json — kebutuhan kerangka dan skrip bawaan, termasuk migrasi otomatis yang tidak dijalankan pada tugas ini.
- https://repo.packagist.org/p2/laravel/laravel.json — paket rilis resmi v13.11.0, referensi 06d016a364a37430eec9cbc52209adce3d7667ce.

## Perluasan yang diminta pengguna pada 9 Desember 2026

Pengguna meminta penyelesaian pekerjaan yang terputus dan pemusatan seluruh dokumentasi di `docsNusacore`. Pindahkan isi `docs/blueprint`, `agent`, `implementation`, serta dokumen Markdown di akar ke direktori itu tanpa menimpa isinya. `AGENTS.md` dan `README.md` di akar hanya menjadi penunjuk singkat; aturan lengkap dan panduan utama berada di `docsNusacore`. Manifest mesin `nusacore.json` tetap di akar aplikasi. Perbarui rujukan aktif, perintah validator, dan pemeriksa dokumentasi; pertahankan nilai kontrak, ID, rekaman persetujuan, serta jalur historis di salinan pemulihan/metadata. Catat pemetaan perpindahan dan sidik berkas sebelum pemindahan.

Risiko perpindahan adalah tautan rusak atau acuan pengembangan ganda. Periksa tautan lokal dan pelestarian kontrak terhadap salinan TASK-001; pastikan direktori dokumentasi lama tidak tersisa. Acuan pengembangan berikutnya dimulai dari `docsNusacore/INDEX.md` dan `docsNusacore/AGENTS.md`. Ini tetap TASK-002 dalam VS-001; tidak mengubah kontrak atau menyelesaikan VS lain.
