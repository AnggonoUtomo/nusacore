# Registri Modul dan Kesehatan Sistem

Web dan API selesai untuk cakupan ini. API TASK-026 ditutup 13 Desember 2026 sesuai A08; [laporan](tasks/TASK-026/REPORT.md), [kontrak](../blueprint/contracts/API-SYSTEM-001.md). GET /modules dengan modules:read/system.modules.view dan GET /health dengan health:read/system.health.view. Modul hanya key/name/version yang diizinkan; kesehatan hanya status minimum. Seluruh API memerlukan Bearer nyata, kemampuan DAN izin terkini serta modul aktif. Token lama tidak diperluas. Tidak ada API mutasi/ekspor baru.

## Registri dari kode

ModuleCatalog menemukan app/Modules/*/*/module.php serta app/Core/*/module.php, mengurutkan dependensi secara deterministik, memvalidasi identitas/versi/provider/kunci izin unik/graf/navigasi/berkas rute dan menolak manifest di luar kode aplikasi. Manifest adalah kode tepercaya, bukan unggahan atau pemasang plugin dinamis. Ada sembilan modul System dan dua komponen Core yang dideskripsikan, bukan modul bisnis baru.

Snapshot manifest hanya hidup pada siklus aplikasi/permintaan. Tidak ada cache manifest persisten. Perubahan kode membutuhkan penerapan dan muat ulang layanan/pekerja sesuai panduan. Provider hanya didaftarkan bila modul dan dependensinya aktif. Validasi nama rute dilakukan sebelum handler permintaan/perintah setelah koleksi rute lengkap, termasuk cache rute Laravel.

ModuleAvailability, PermissionRegistry, FeatureRegistry, UiAuthorization dan ModuleNavigation memakai sumber yang sama. Sinkronisasi izin tetap aditif/idempoten melalui perintah yang sudah ada; izin lama dan penugasannya tidak dihapus. Middleware grup Web dan API yang sudah tersedia menolak URL modul nonaktif berdasarkan namespace pengendali; pendukung tabel dimiliki Kerangka Aplikasi. Jalur stop impersonasi dan logout tetap tersedia untuk pemulihan identitas. Ini tidak memperluas eksposur API.

/system/modules memerlukan system.modules.view dan Policy akun/modul aktif. Halaman mengikuti mockup: tiga ringkasan dan tabel dengan pencarian, status/ruang nama, kolom, pengurutan, paginasi dan tampilan pribadi. Metadata hanya nama/kunci/ruang nama ringkas/versi/status/jumlah izin/dependensi. Path, kelas provider, berkas rute dan isi manifest mentah tidak diserialisasi. Baris metadata memakai pengenal ULID deterministik dari kunci manifest, tanpa membuat entitas basis data. Ekspor registri tidak tersedia karena kontrak/izin ekspor sumber daya ini belum ditetapkan.

## Diagnostik hanya baca

/system/health memerlukan system.health.view dan tidak tersedia selama impersonasi. Kueri bersama SystemDiagnostics melayani Web dan php artisan nusacore:doctor atau opsi --json. Status healthy/warning/critical ditampilkan Sehat/Peringatan/Kritis, disertai waktu dan tindak lanjut aman. Tidak ada perbaikan, mulai ulang, migrasi, penghapusan atau pembuatan cadangan melalui diagnostik.

Sembilan pemeriksaan meliputi PHP/Laravel/Node, PostgreSQL, SSR, pekerja ekspor, penjadwal, penyimpanan/cakram, cache, cadangan terverifikasi dan konfigurasi keamanan dasar. HTTP SSR terikat konfigurasi, batas koneksi satu detik dan total dua detik; tidak menerima URL dari pengguna. Proses Node dengan argumen tetap dan batas dua detik hanya pada CLI, memakai opsi Symfony yang didukung tanpa konsol baru. Web sengaja menampilkan versi Node belum terverifikasi; konektivitas SSR diperiksa terpisah.

Web memakai cache laporan 15 detik tanpa opsi bypass dari klien. Jika cache gagal, laporan tidak ditembolok dan menyatakan masa pakai nol. Pembacaan cache dan pemeriksaan izin direktori bukan bukti uji tulis; labelnya menyatakan batas ini. Kesalahan mentah, konfigurasi, koneksi, kredensial dan jalur privat tidak ditampilkan. CLI mengembalikan kode gagal bila ada status kritis; peringatan tetap terlihat pada hasil/keterangan.

Event loop pekerja menulis storage/app/private/queue-heartbeat.json berisi connection, queue dan observed_at (detik Unix). Diagnostik mengharapkan koneksi database dan antrean table-exports yang memang dipakai ekspor, bukan koneksi antrean bawaan. Penjadwal memakai scheduler-heartbeat yang sudah ada. Sinyal harus bertipe benar, tidak dari masa depan dan berumur paling lama 180 detik. Antrean kosong tidak dianggap bukti pekerja hidup. Diagnostik hanya membaca sinyal; tidak menulis bukti palsu.

Cadangan baru dianggap memiliki bukti bila backup-verification.json privat menyatakan restore_tested=true, backup_sha256 64 karakter heksadesimal, database_fingerprint SHA-256 nama basis data terkonfigurasi, dan verified_at detik Unix tidak di masa depan/berumur lebih dari tujuh hari. Catatan itu adalah bukti yang disediakan operator setelah uji pemulihan nyata; probe tidak membuktikan integritas arsip atau melakukan pemulihan ulang. Tanpa catatan sah, status Peringatan. Pembentukan bukti/uji pemulihan tetap prosedur operasional terpisah. Jangan membuat catatan agar kartu menjadi hijau.

## Hasil lokal dan penggunaan

Pada penerimaan: Web lima sehat/empat peringatan/nol kritis; CLI enam sehat/tiga peringatan/nol kritis dengan Node 24.12.0. Perbedaan berasal dari pemeriksaan Node yang hanya pada CLI. Pekerja ekspor dan SSR benar-benar merespons. Sinyal penjadwal, bukti pemulihan cadangan, serta pengamanan produksi belum memenuhi pemeriksaan lokal. HTTP/debug lokal tidak diubah menjadi konfigurasi produksi secara diam-diam.

Alt+R menyegarkan diagnostik, Ctrl+K membuka palet, / mencari modul di luar masukan. Panduan mengambang memakai public/guides/registri-modul.png dan kesehatan-sistem.png dari aplikasi nyata. Header bersama menyusutkan judul panjang agar kendali akun tetap terlihat pada 320 piksel.

Tidak ada migrasi/dependensi baru. Seeder ModuleHealthPermissionSeeder menambah dua izin dan hak super-admin; ModuleHealthDemoSeeder memberi akses contoh lokal/testing tanpa akun atau bukti kesehatan palsu. Data lama dipertahankan. Rincian pada [laporan](tasks/TASK-020/REPORT.md), [bukti](tasks/TASK-020/EVIDENCE.md) dan [tinjauan](tasks/TASK-020/REVIEW.md).
