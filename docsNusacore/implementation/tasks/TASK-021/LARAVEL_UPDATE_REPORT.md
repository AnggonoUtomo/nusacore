# Pembaruan Laravel yang dilanjutkan setelah interupsi Codex

Tanggal: 12 Desember 2026 (Asia/Jakarta). Cakupan pembaruan terbatas pada persetujuan yang sudah tercatat dalam [APPROVAL](APPROVAL.md) dan [PLAN](PLAN.md). Pembaruan Laravel selesai lokal; laporan ini tidak menyatakan seluruh VS-016 atau kesiapan produksi selesai.

Laravel yang terpasang dan terkunci berubah dari 13.45.0 menjadi **13.46.0**. Perbandingan seluruh paket produksi/pengembangan menunjukkan hanya `laravel/framework` berubah versi. Rentang akar `^13.17` tetap, Spatie Activitylog 5.1.7 tetap terpasang, dan dependensi terlarang tetap ditolak melalui `conflict`. Tidak ada migrasi, pengisi data awal, perubahan API atau sumber frontend. Hasil lokal belum dikomit/dikirim.

## Bukti aktual

| Pemeriksaan | Hasil dan berkas |
|---|---|
| Rencana disetujui | `check-plan` lulus melalui Git Bash. Pemanggilan `bash` bawaan Windows sebelumnya gagal karena menunjuk WSL tanpa distribusi; tidak melanjutkan pemasangan sebelum pemeriksaan Git Bash lulus. |
| Pembaruan Composer | `update laravel/framework:13.46.0 --no-scripts --no-plugins --no-interaction` keluar 0; satu paket diperbarui, tanpa pemasangan/penghapusan paket. [Keluaran](LARAVEL_UPDATE.txt), [perbedaan paket](LARAVEL_PACKAGE_CHANGES.json). |
| Audit dependensi | Audit bawaan perintah pembaruan menyatakan tidak ada advisori keamanan. Tidak menjalankan audit kedua sebagai pengulangan. |
| Manifest dan platform | `validate --strict --no-plugins` dan `check-platform-reqs --no-plugins` keluar 0. [Manifest](LARAVEL_VALIDATE.txt), [platform](LARAVEL_PLATFORM.txt). |
| Penemuan paket | `php artisan package:discover --ansi` keluar 0. [Keluaran](LARAVEL_PACKAGE_DISCOVERY.txt). |
| Pemeriksaan perbaikan framework | Enam kasus lulus pada eksekusi pertama setelah pembaruan. Satu kasus Vite memerlukan koreksi pengujian; kasus tersebut kemudian lulus dengan empat asersi. Tujuh kasus unik seluruhnya mempunyai bukti lulus kumulatif. [Eksekusi awal](LARAVEL_PATCH_INITIAL.txt), [Vite akhir](LARAVEL_VITE_GREEN.txt). |
| Regresi aplikasi terdampak | Enam kasus/43 asersi lulus: login/logout, audit dua aktor, transaksi dibatalkan bila audit gagal, kompatibilitas paket/skema, validasi tabel Indonesia, dan penolakan masukan peran/izin. [Keluaran](LARAVEL_REGRESSIONS.txt). |
| Pemformatan | Pint pada `FrameworkSecurityPatchTest.php` lulus. [Keluaran](LARAVEL_PINT.txt). |
| Data | [Pelestarian](LARAVEL_PRESERVATION.json): seluruh hitungan tetap, enam sidik pelestarian benar, sembilan tabel yang diperiksa pada basis data pengujian kosong. `DATA_SECURITY_BEFORE.json`/`DATA_SECURITY_AFTER.json` menyimpan pembanding. Pengujian memakai `nusacore_testing` dengan transaksi. |
| Penggunaan bukti frontend | Sembilan berkas pada manifest sumber TASK-020 tetap cocok; tanpa pengulangan build/browser. [Sidik 234 berkas sumber akhir](LARAVEL_SOURCE_FINAL.json). |

Perintah pengujian menggunakan PHP 8.4.16 absolut, `vendor/phpunit/phpunit/phpunit`, berkas `tests/Feature/FrameworkSecurityPatchTest.php`, lalu enam nama metode regresi yang tercantum dalam keluaran. Enam pemeriksaan awal yang sudah lulus tidak diulang setelah koreksi satu kasus Vite. Keluaran awal yang gagal tetap disimpan. Enam kegagalan pada Laravel lama dalam `SECURITY_BASELINE.txt` juga dipertahankan; pengujian Vite yang telah dikoreksi tidak diklaim pernah dijalankan pada versi lama.

## Koreksi pengujian Vite dan batas tinjauan

Pengujian awal memanggil pembuat tag internal dengan URL sembarang dan mengharuskan pengodean HTML langsung. Implementasi Laravel 13.46.0 menormalkan `X-Forwarded-Prefix` melalui `TrustProxies`; pengujian awal melewati lapisan tersebut. Pengujian akhir melewatkan permintaan melalui middleware, membuat URL aset dengan `UrlGenerator`, dan merender aset Vite dari manifest nyata. Ia membuktikan prefiks dengan karakter HTML dibuang dan prefiks jalur `/aplikasi` tetap berfungsi. Tidak mengubah vendor atau melonggarkan pemeriksaan menjadi sekadar pemeriksaan nomor versi.

Rujukan: [advisori Vite resmi](https://github.com/laravel/framework/security/advisories/GHSA-ghf7-h74p-xxrm), [rilis Laravel 13.46.0](https://github.com/laravel/framework/releases/tag/v13.46.0). Daftar diff API GitHub pada `LARAVEL_VENDOR_DIFF.json` dibatasi 300 berkas pertama dan tidak diklaim sebagai tinjauan seluruh diff. Pemeriksaan juga membaca kode terpasang pada jalur proxy, Vite, kueri, validasi dan pengalihan yang diuji.

Paket Spatie telah diintegrasikan sebelum pemulihan ini. Bukti adapter lima kasus pada `ACTIVITYLOG_GREEN.txt`/`ACTIVITYLOG_TEST.txt`, kompatibilitas satu kasus dan 21 regresi/278 asersi dipertahankan. Dua kasus integrasi paling relevan diulang sebagai bagian enam regresi setelah Laravel berubah. Tidak mengulang keseluruhan suite, build, browser, latihan pemulihan basis data atau pengujian frontend yang sumbernya tetap.

Peringatan deprekasi berasal dari pustaka di Composer PHAR yang digunakan dan tidak menggagalkan pembaruan. Tidak memperbarui Composer atau paket lain untuk menghilangkan peringatan tersebut.

## Batas pemulihan

Tidak ada pekerja antrean NusaCore aktif saat pemeriksaan proses; tidak ada proses lama yang masih memuat Laravel 13.45.0 yang perlu dihentikan. Sesi ini tidak memulai/menghentikan layanan SSR atau pekerja, dan tidak mengklaim kesiapan layanan langsung atau penjadwal produksi.

API tetap ditunda A07; status VS-016 tetap PARTIAL. `check-report` dijalankan dan keluar 1 karena laporan keseluruhan belum berstatus COMPLETE; [keluaran](LARAVEL_CHECK_REPORT.txt). Ini tidak diklaim sebagai gerbang tugas yang lulus. Validator tidak diubah dan persetujuan pengguna tidak diminta ulang. `git diff --check` lulus. Penyelesaian pembaruan ini tidak mencabut pembatasan konten Codex. [Diagnosis dan draf laporan Codex](CODEX_RECOVERY.md) menjelaskan jalur umpan balik resmi; tidak ada laporan yang dikirim kepada pihak lain.
