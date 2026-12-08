# Matriks Kompatibilitas

Bukti pemasangan awal diperiksa pada TASK-002, 9 Desember 2026. Hasil ini tidak mengesahkan seluruh kombinasi teknologi akhir.

| Teknologi | Ketentuan | Hasil aktual |
|---|---|---|
| Laravel | Versi 13 | Framework 13.45.0 terpasang; kerangka proyek laravel/laravel v13.11.0; tiga pengujian PHP lulus |
| PHP | Minimal 8.3 untuk Laravel 13 | PHP CLI 8.4.16; pemeriksaan persyaratan Composer lulus |
| Composer | Resolusi yang terkunci | 2.9.7; composer.lock tersedia; 110 dependensi PHP terpasang; audit tanpa advisori |
| PostgreSQL | Wajib | Layanan lokal pada porta 5432; ekstensi pgsql/pdo_pgsql tersedia; versi server dan koneksi aplikasi belum diverifikasi, basis data/migrasi belum dikerjakan |
| Node.js | Wajib untuk SSR | CLI 24.12.0 dan npm 11.6.4 tersedia; belum memasang dependensi Node atau menguji SSR |
| Inertia/React/TypeScript | Wajib | Belum dipasang atau diuji; halaman awal sementara memakai Blade |
| Ziggy | Wajib untuk rute Inertia | Belum dipasang; rute Web awal bernama home |
| Spatie Permission | Wajib | Belum dipasang; pivot ULID diuji saat VS-010 |
| Spatie Activitylog | Wajib | Belum dipasang; integrasi audit diuji saat VS-013 |
| Spatie Media Library | Wajib | Belum dipasang; relasi/media diuji saat VS-004/009 |
| Sanctum | Wajib untuk REST API | Belum dipasang; token dan ULID diuji saat VS-002 |
| Wayfinder/Boost | Dilarang | Konflik Composer menolak kedua paket; tidak terpasang |
| Docker | Tidak wajib | Pemasangan berjalan langsung melalui Laragon pada Windows |

Lihat [laporan TASK-002](implementation/tasks/TASK-002/REPORT.md) untuk perintah dan batas pembuktian. Migrasi/model bawaan Laravel belum memenuhi kontrak ULID dan tidak boleh diterapkan sebelum penyesuaian yang disetujui.
