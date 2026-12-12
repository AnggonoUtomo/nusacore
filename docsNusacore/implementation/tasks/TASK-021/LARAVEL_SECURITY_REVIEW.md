# Tinjauan Advisori Dependensi — belum ada pembaruan Laravel

**Rekaman penilaian awal.** Pengguna kemudian menyetujui pembaruan dan Laravel 13.46.0 kini terpasang; audit Composer tidak lagi menemukan advisori. Lihat [laporan pembaruan](LARAVEL_UPDATE_REPORT.md). Pernyataan belum ada izin/pembaruan pada rekaman berikut sudah digantikan hasil tersebut.

Audit lockfile setelah penambahan Spatie menemukan enam advisori pada dependensi langsung laravel/framework 13.45.0. Ini temuan baru pada pemeriksaan 12 Desember 2026; bukan enam advisori Activitylog dan bukan bukti aplikasi telah dieksploitasi. Versi Laravel ini sudah terdapat pada baseline HEAD 511b92d. composer.lock sekarang berubah untuk Activitylog; versi paket lama tidak berubah.

Asal Laravel: https://github.com/laravel/framework.git. SHA-256 lockfile saat penilaian: a2d604b68cc9a7648c90d92d133eb7af8eff1abe5844c644dd5bfeb9e466a493. Ruang lingkup dependensi produksi. Bukti audit mentah COMPOSER_AUDIT.json dan perbandingan ACTIVITYLOG_DEPENDENCY_DIFF.json.

| ID sumber | Peringatan | Batas perbaikan resmi |
|---|---|---|
| [GHSA-4829-mfp9-g3rr](https://github.com/laravel/framework/security/advisories/GHSA-4829-mfp9-g3rr) | Operator injection in the two-argument form of whereRelation(), wherePivot() and whereNot() | Laravel >=13.46.0 |
| [GHSA-mgcq-m6gm-6rf9](https://github.com/laravel/framework/security/advisories/GHSA-mgcq-m6gm-6rf9) | TrustProxies accepts non-path X-Forwarded-Prefix values, allowing generated URLs and password reset links to point to another host | Laravel >=13.46.0 |
| [GHSA-95r9-r7qm-3h5q](https://github.com/laravel/framework/security/advisories/GHSA-95r9-r7qm-3h5q) | Memory exhaustion in validation message formatting via placeholders in wildcard array keys | Laravel >=13.46.0 |
| [GHSA-584h-q53v-xhgf](https://github.com/laravel/framework/security/advisories/GHSA-584h-q53v-xhgf) | Unvalidated X-Forwarded-Prefix from trusted proxies allows URL injection into generated URLs and password-reset mail | Laravel >=13.46.0 |
| [GHSA-ghf7-h74p-xxrm](https://github.com/laravel/framework/security/advisories/GHSA-ghf7-h74p-xxrm) | Unescaped Vite asset tag attributes with trusted X-Forwarded-Prefix allow HTML injection in framework | Laravel >=13.46.0 |
| [GHSA-fm9p-5jp3-v552](https://github.com/laravel/framework/security/advisories/GHSA-fm9p-5jp3-v552) | Open redirect bypass in RedirectResponse::enforceSameOrigin() via backslash URL parser mismatch | Laravel >=13.46.0 |

Keenam sumber resmi dicocokkan: versi13.45.0 berada pada rentang terdampak >=13.0.0,<13.46.0. Sebagian advisori proxy merujuk perbaikan yang sama; jumlah advisori tidak diklaim sebagai enam jalur eksploitasi aplikasi yang berbeda. Rentang ^13.17 pada manifest mengizinkan kandidat13.46.0 tanpa perubahan mayor. Kecocokan resolver dan platform calon versi belum dijalankan karena pembaruan Laravel belum diminta/disetujui.

Penelusuran statis bootstrap/app.php tidak menemukan konfigurasi proxy khusus/header prefix tepercaya; tidak ditemukan penggunaan whereRelation/wherePivot/whereNot dua argumen atau enforceSameOrigin pada kode aplikasi. Ini tidak membuktikan seluruh framework/vendor atau penerapan proxy aman. Validasi wildcard terdapat pada tabel, notifikasi, peran/izin dan kemampuan token; perluasan pesan validasi dinamis merupakan area yang relevan. Tidak menjalankan payload yang menghabiskan memori pada layanan aktif.

Usulan konkret: ubah hanya laravel/framework13.45.0→13.46.0 melalui pembaruan terbatas, tanpa migrasi, perubahan endpoint atau token. Pertahankan paket lain; tinjau rencana resolver sebelum pemasangan. Verifikasi native audit baru, validasi/platform, kasus keamanan yang diperbaiki, login/sesi, validasi tabel/peran/token, redirect/rute/aset dan integrasi audit yang benar-benar terpengaruh oleh diff framework. Bukti Web/build/media/pemulihan yang tidak terdampak dipertahankan.

Persetujuan cakupan sudah ditanyakan secara asinkron. Sampai ada jawaban, Laravel tidak diperbarui, advisori tidak ditutup atau dianggap diterima risikonya. Integrasi Spatie yang sudah disetujui tetap diselesaikan; penerimaan keamanan dependensi keseluruhan belum hijau. Tidak ada klaim perbaikan pada server yang diterapkan.
