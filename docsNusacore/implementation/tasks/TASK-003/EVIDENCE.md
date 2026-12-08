# Bukti TASK-003 / VS-001

Catatan pengiriman setelah penyelesaian lokal: pengguna mengizinkan commit/push sebelum TASK-004. TASK-003 dikirim melalui f49188473384e9efd729d11df4183c089d5c9538; origin/main diverifikasi sama pada 9 Desember 2026. Hitungan/pengujian di bawah adalah bukti historis fondasi, bukan keadaan setelah TASK-004.

Tanggal: 9 Desember 2026 (Asia/Jakarta). Perintah dari akar workspace NusaCore.

| Pemeriksaan | Hasil |
|---|---|
| check-plan TASK-003 | Lulus sebelum dependensi/kode; larangan paket ditinjau manual |
| composer update paket yang disetujui --no-scripts --no-plugins | Lima paket tambahan, kerangka Laravel tidak diperbarui |
| npm ci --ignore-scripts | Lulus; paket mengikuti package-lock.json |
| composer validate --strict; composer check-platform-reqs | Keduanya lulus pada PHP 8.4.16 |
| composer audit --format=json | advisories=[] dan abandoned=[] |
| npm audit --json | 0 kerentanan |
| npm run typecheck | Lulus, TypeScript 7.0.2 |
| npm run build | Lulus, bundel klien dan SSR; SSR dibangun ulang setelah porta disesuaikan |
| php artisan test --compact | Terakhir 14/14 lulus, 62 asersi, 3929 ms; sesudah pemeriksaan versi Node.js ditambahkan |
| php vendor/bin/pint --test --dirty | Lulus setelah perapian gaya; perubahan terakhir hanya call menjadi callSilently |
| git diff --check | Lulus |
| node docsNusacore/implementation/tasks/TASK-003/browser_verification.mjs | Desktop/seluler/gelap, hidrasi/interaksi dan jaringan lulus; tangkapan disimpan |
| Perintah pemeriksa browser dengan --fallback | Perenderan klien ketika SSR mati tetap interaktif, tanpa kesalahan konsol |

DATABASE_CREATION.json merekam kedua target tidak ada sebelum dibuat. Migrasi, rollback dan migrasi ulang pada nusacore_testing keluar 0; migrasi lokal nusacore keluar 0. Pengujian memakai transaksi, bukan migrate:fresh. Keadaan lokal akhir: 0 pengguna, 1 peran awal, 5 catatan migrasi. Tidak ada kredensial admin nyata yang dibuat.

SSR_INITIAL.json, SSR_FALLBACK.json, SSR_RECOVERY.json dan VERIFICATION.json membuktikan urutan HTML SSR → perenderan klien ketika layanan mati → HTML SSR setelah layanan kembali. BROWSER_VERIFICATION.json serta BROWSER_FALLBACK.json memuat keadaan DOM, ukuran layar, interaksi, konsol, dan jalur/status jaringan tanpa header/kuki/rahasia. Layanan terikat 127.0.0.1:13715; porta 13714 milik proyek lain dibiarkan.

Satu schedule:run menguji heartbeat. Tidak ada klaim tugas penjadwal rutin/layanan sistem operasi telah dipasang. --check menampilkan peringatan bila bukti kedaluwarsa. Snapshot pengecekan CLI akhir ada pada SETUP_CHECK.txt.

Pemeriksaan dokumen akhir dengan verify_documentation.py --baseline ZIP_TASK_001 --expect-clean dibandingkan dengan acuan historis. Hasil ada pada DOCUMENTATION_VERIFICATION.json. Validator check-report dijalankan setelah laporan dan serah terima tersedia. Kebenaran cakupan tetap ditinjau; kelulusan skrip bukan bukti otomatis semua fitur NusaCore selesai.

Sumber pola implementasi: dokumentasi resmi Inertia 3 untuk komponen Blade, Vite dan SSR; dokumentasi Ziggy untuk useRoute; dokumentasi Laravel Sanctum/ULID; sumber paket Spatie 8.6.0 dan migrasinya sebagai dasar pivot. Versi dan perilaku kemudian diverifikasi pada lingkungan lokal, bukan diasumsikan dari dokumentasi saja.

- https://laravel.com/inertia/docs/server-side-setup
- https://laravel.com/inertia/docs/client-side-setup
- https://laravel.com/inertia/docs/server-side-rendering
- https://github.com/tighten/ziggy
- https://laravel.com/php/docs/13.x/sanctum
- https://laravel.com/php/docs/13.x/eloquent#uuid-and-ulid-keys
- https://github.com/spatie/laravel-permission/tree/8.6.0
