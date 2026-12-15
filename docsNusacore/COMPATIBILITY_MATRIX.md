# Matriks Kompatibilitas

## Baseline konsolidasi TASK-021 — 12 Desember 2026

Pembaruan lanjutan yang disetujui memasang Spatie Activitylog 5.1.7 dan memperbarui Laravel ke 13.46.0. [Bukti pembaruan](implementation/tasks/TASK-021/LARAVEL_UPDATE_REPORT.md). about melaporkan fondasi 1.0.0 / cetak biru 1.0.2 / baseline skema 15 setelah dua migrasi TASK-034. Empat pemeriksaan kompatibilitas doctor memeriksa lingkungan terpasang, bukan menjanjikan seluruh lingkungan produksi. [Bukti TASK-021](implementation/tasks/TASK-021/REPORT.md), [panduan](implementation/OPERATIONS.md), [keterlacakan](implementation/IMPLEMENTATION_TRACEABILITY.md).

Web Role & permission, avatar Spatie Media Library, Pengaturan, Log Masuk/Audit, Impersonasi, Registri/Kesehatan sudah tersedia dan memiliki bukti pada TASK-013–020. Pernyataan modul tersebut belum dibuat pada tabel historis di bawah sudah digantikan hasil tugas terkait. Spatie Activitylog sudah terintegrasi melalui adaptor pada audit_logs yang mempertahankan ULID, dua aktor dan retensi; temuan pilihan pustaka tidak lagi menunggu keputusan. API VS-010/011/012/013/015 ditutup TASK-022–026, dikirim 5d94c8a; penerimaan terpadu VS-016 selesai lokal pada [TASK-027](implementation/tasks/TASK-027/REPORT.md). Versi paket/lock tetap; penerimaan TASK-034 mencatat doctor 12 sehat/1 peringatan lokal/0 kritis. [Panduan integrasi turunan](implementation/PROJECT_INTEGRATION.md) menjelaskan skema total setelah migrasi bisnis.

PostgreSQL 14.5 adalah lingkungan lokal yang diuji; [dokumentasi resmi versi 14](https://www.postgresql.org/docs/14/app-pgdump.html) kini menandainya tidak didukung. Kesesuaian aplikasi lokal tidak sama dengan dukungan keamanan vendor; peningkatan database/server produksi memerlukan pekerjaan terpisah. Latihan TASK-021 memulihkan 23 tabel dan media privat pada lingkungan lokal, tanpa mengklaim pemulihan produksi.

## Riwayat pemeriksaan sebelumnya

Bukti lokal TASK-003/004/005/006/007 diperiksa pada 9 Desember 2026. Versi di bawah merupakan hasil lock/paket terpasang, bukan jaminan seluruh integrasi modul masa depan atau penerapan produksi. TASK-004 tidak mengubah dependensi/lock. TASK-005 menambah paket UI Node terkunci tanpa dependensi PHP baru. TASK-006 menambah Media Library dan lima transitif PHP; versi paket lama tetap.

| Teknologi | Versi/ketentuan | Bukti aktual |
|---|---|---|
| Laravel / PHP / Composer | 13.45.0 / 8.4.16 / 2.9.7 | Manifest/platform TASK-003 lulus; TASK-005 lulus 50 pengujian PHP / 439 asersi; revisi label 9/135, revisi kinerja 10/145; TASK-006 seluruh PHP 60/500 dan revisi media 9/51; TASK-007 64/599 |
| PostgreSQL | 14.5 | Koneksi dan migrasi lokal; migrasi/rollback/migrasi ulang pada target pengujian baru lulus |
| Inertia Laravel / React | 3.8.0 / 3.11.0 | Protokol halaman, HTML SSR, hidrasi, interaksi dan cadangan perenderan klien lulus |
| React / React DOM | 19.3.1 | Build klien/server serta Chrome desktop/seluler/gelap lulus |
| TypeScript / Vite | 7.0.2 / 8.4.2 | typecheck dan build lulus |
| Node.js / npm | 24.12.0 / 11.6.4 | Pemasangan Node, bundel SSR dan layanan lokal lulus |
| Tailwind / laravel-vite-plugin | 4.3.5 / 3.2.1 | Build lulus, CSS terang/gelap diperiksa |
| Ziggy | 2.7.0 | Rute Web home/identitas dipakai melalui useRoute pada SSR dan klien |
| Spatie Permission | 8.6.0 | Model/pivot ULID, izin langsung/peran dan penolakan akun nonaktif/terhapus lulus; UI VS-010 belum dibuat |
| Sanctum | 4.5.0 | Siklus token Web/API VS-002, kemampuan DAN izin, masa berlaku, hash/pemilik ULID dan pencabutan diuji |
| Radix / Lucide / Sonner / get-nonce | 1.8.4 / 1.89.0 / 2.0.8 / 1.0.1 | Dialog/popover/menu/tooltip/RadioGroup, SSR, nonce dan CSS eksternal Sonner diuji |
| Laravel Fortify | 1.45.0 | Controller/pipeline sesi Web, login/logout/remember/akun aktif/throttle/log dan regresi Sanctum lulus; 2FA/passkeys belum aktif |
| Spatie Activitylog | Belum dipasang | Integrasi audit tetap VS-013 |
| Spatie Media Library | 11.23.16 | Kontrak internal VS-004, privat/Policy/validasi/transaksi, relasi pemilik ULID dan pembersihan diuji; integrasi avatar pengguna tetap VS-009 |
| Wayfinder/Boost | Dilarang | Tidak ada pada paket PHP/Node; konflik Composer tetap aktif |
| Docker | Tidak wajib | Pengembangan langsung pada Windows/Laragon |

Audit Composer/npm TASK-003 tidak menemukan advisori/kerentanan saat pemeriksaan tersebut; tidak diulang pada TASK-004 karena lock/dependensi tidak berubah. Lihat [laporan fondasi](implementation/tasks/TASK-003/REPORT.md) dan [laporan identitas](implementation/tasks/TASK-004/REPORT.md). Proses SSR/penjadwal sistem operasi dan pemulihan cadangan produksi belum dinyatakan siap.

Audit npm TASK-005 menemukan nol kerentanan pada lock UI baru. Enam tes Node antrean preferensi lulus tanpa paket tambahan. Build klien/SSR, preferensi langsung dengan antrean per akun tanpa progress/toast/penguncian, palet/panduan, desktop/seluler dan hidrasi diverifikasi. Adaptor Sonner versi terkunci harus ditinjau bila paket berubah. Lihat [laporan kerangka](implementation/tasks/TASK-005/REPORT.md).

TASK-006: Composer validate --strict/check-platform-reqs/audit lulus, nol advisori/paket ditinggalkan. Node tidak berubah. Empat tes SSR komponen lulus; dialog/fokus/kontras/320–1440 serta SSR/hidrasi diperiksa melalui Chrome DevTools. S3/MinIO, konversi gambar dan antivirus belum dipasang/diuji. Lihat [laporan komponen/media](implementation/tasks/TASK-006/REPORT.md).

TASK-007 menambah Fortify dan 21 transitif tanpa perubahan versi paket lama; Composer audit/validate/platform lulus pada PHP 8.4.16/Laravel 13.45. Tanpa perubahan Node/frontend/migrasi. Delapan pemeriksaan browser login/keluar/SSR lulus; 2FA/passkeys dan lingkungan lain belum dinyatakan teruji. [Laporan revisi autentikasi](implementation/tasks/TASK-007/REPORT.md).

TASK-008 tidak mengubah paket/skema: tiga tes Node formulir, dua PHP/19 asersi, TypeScript/build/SSR dan 34 pemeriksaan browser yang mencakup bukti awal serta penutup lulus. NusaFormField/NusaFormSheet memakai Radix/Inertia yang sudah terpasang. Pada Windows + apache2handler, Env::disablePutenv menghindari adaptor lingkungan proses bersama; CLI/FPM tidak berubah. Uji bersamaan 18/18 sesudah perbaikan dan sesi penutup lulus; gejala 500 sesekali tidak terulang deterministik sehingga tidak menjadi bukti semua kondisi balapan telah hilang. [Laporan formulir](implementation/tasks/TASK-008/REPORT.md).

TASK-009 mempertahankan seluruh versi paket. Tiga tes PHP riwayat/37 asersi, dua regresi/17 asersi, empat kasus Node vault serta TypeScript/build/Pint/SSR lulus. Browser HTTP lokal membuktikan logout/Back/tab kedua/draf dan ikon bersama; flag enkripsi HTTPS diuji pada server, sertifikat produksi belum diuji. Adaptor HTTP bergantung pada bentuk state/remember/prefetch Inertia 3.11 dan perlu ditinjau saat upgrade. [Privasi riwayat](implementation/SESSION_PRIVACY.md), [laporan revisi](implementation/tasks/TASK-009/REPORT.md).

## Penambahan VS-006 / TASK-010

Tanpa perubahan versi dependensi/lockfile. Migrasi skema tambahan kesembilan saved_table_views (ULID/FK/JSONB, private, nama unik/satu bawaan), dua izin notifikasi dalam kode dan konfigurasi ui.table.* bertipe. CSV privat adalah format yang didukung konsumen notifikasi; ekspor besar memakai koneksi database/table-exports walaupun antrean bawaan lokal sync. DevCommands/pekerja lokal disesuaikan; penjadwal/pekerja produksi masih perlu pengelolaan penerapan. API Identity tetap empat operasi. Ringkasan props halaman notifikasi kini table/tableResult/tableExport; header notifikasi bersama tetap sama. NusaFormSheet mempertahankan trigger lama dan menambah pembukaan eksternal dengan fallbackFocusRef. Adaptor riwayat HTTP/HTTPS TASK-009 tetap dipertahankan.

TASK-011 (10 Desember 2026): tidak mengubah dependensi/lock/skema. Spatie Permission/Gate dan Inertia always menghasilkan izin terbaru pada respons parsial; React/Radix/Ziggy lulus pemeriksaan otorisasi UI, palet/pintasan dan SSR. Empat PHP/32 asersi, empat Node, TypeScript/build/Pint dan browser terarah; rincian/batas pada [laporan](implementation/tasks/TASK-011/REPORT.md).

TASK-012 (10 Desember 2026): dependensi/lock/skema tetap. Laravel Gate/Spatie, Inertia partial reload dan React/Radix lulus pengujian panduan serta linimasa akun. Empat tes awal aktivitas ditambah satu kasus penyaringan/penolakan, tiga Node, lima regresi terdampak, TypeScript/build/SSR/Pint serta browser terarah; [laporan](implementation/tasks/TASK-012/REPORT.md) mencatat batasnya.
