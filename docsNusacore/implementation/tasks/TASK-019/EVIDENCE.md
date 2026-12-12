# Bukti TASK-019

12 Desember 2026. Sumber akhir diikat SOURCE_FINAL.json. Cakupan hanya VS-014; tidak ada API baru atau VS berikutnya.

| Pemeriksaan | Bukti dan hasil |
|---|---|
| Rencana/persetujuan | PLAN.md, APPROVAL.md, CHECK_PLAN.txt lulus |
| Merah lalu hijau izin | RED.txt: 404 sebelum implementasi, FIRST_GREEN.txt: 1 kasus lulus |
| Migrasi | MIGRATION_TEST.txt up/down/up pada nusacore_testing; MIGRATION_RUNTIME.txt hanya migrasi baru |
| Fitur utama | TEST_INITIAL/COOKIE_RETRY mencatat kegagalan fixture cookie; TEST_TIMEZONE_RETRY mencatat 9 dari 10 lulus setelah offset model diperbaiki; TEST_API_PATH_RETRY menutup kasus terakhir dengan /api/v 1/me yang benar |
| Keamanan tambahan | TEST_ADDITIONAL.txt 3/26 asersi, TEST_TOKEN_PRIVACY.txt 1/16; seluruh 15 kasus unik TASK 019 lulus bersama bukti sebelumnya |
| Kueri akhir | TEST_QUERY_REVIEW.txt 1/26 sesudah eager loading roles.permissions/permissions, PINT_QUERY_REVIEW.txt 1 berkas lulus |
| Regresi | REGRESSION_AUTH.txt: 4/42, REGRESSION_UI.txt: 4/32, REGRESSION_EXPORT.txt: 2/18, REGRESSION_NOTIFICATIONS.txt: 1/10; total 11 kasus unik |
| Panduan | GUIDE_TEST.txt 1 kasus lulus |
| Tipe/gaya/build | TYPECHECK_FINAL.txt/PINT.txt (31 berkas); NARRATIVE menyimpan build setelah narasi, FINAL menyimpan build terakhir setelah POST formulir. Pemeriksaan awal gagal tetap disimpan |
| SSR | SSR_RENDER_FINAL.txt dihasilkan sesudah bundle terakhir dimuat ulang; memeriksa HTML tabel/Impersonasi/POST, bukan pengganti penerimaan browser |
| Browser | BROWSER.json, BROWSER_FINAL.txt, CONSOLE_FINAL.txt; gambar asli public/guides/impersonasi.png dimuat |
| Data | DATA_BEFORE/AFTER.json, semua enam digest preservasi sama; testing kosong |
| Tinjauan | REVIEW.md, pemeriksaan struktur CHECK_REPORT.txt dan DIFF_CHECK.txt |

Perintah utama: php vendor/phpunit/phpunit/phpunit tests/Feature/ImpersonationTest.php dengan --filter untuk kasus gagal/baru/terdampak; file REGRESSION menyimpan filter khusus IdentityTest, UiAuthorizationTest, LoginLogTest dan TableInfrastructureTest. Node --test --test-name-pattern untuk satu tes panduan. php vendor/bin/pint pada PHP terdampak; node node_modules/typescript/bin/tsc --noEmit; node node_modules/vite/bin/vite.js build dan build --ssr. Skrip verify_migration.php, verify_ssr.php dan runtime_snapshot.php hanya digunakan sesuai cakupan masing-masing. check-plan/check-report menggunakan C:/Program Files/Git/bin/bash.exe dari akar proyek.

Koreksi yang diperlukan: fixture tes semula tidak membawa cookie sesudah session regenerate; fixture diselaraskan dengan perilaku browser. Masalah aktual berikutnya adalah format tanggal model tanpa offset yang dibaca PostgreSQL Asia/Jakarta sebagai tujuh jam lebih awal; dateFormat kini menyertakan offset dan tes zona waktu/durasi lulus. Satu tes memakai endpoint /api/v 1/profile yang tidak tersedia, diganti endpoint kontrak /api/v 1/me, tanpa menambah API. Sintaks textarea awal diperbaiki sebelum build. Gaya Pint tidak mengubah perilaku. Tinjauan akhir menutup narasi preferensi, pemuatan izin dan metode POST sebelum hidrasi. Hanya cakupan tersebut diperiksa ulang.

Satu sesi runtime dibuat melalui UI dan dihentikan, bukan data riwayat palsu. Tulis terkontrol/TTL/rollback dan pencabutan akses dibuktikan pada basis data pengujian; tidak mengubah notifikasi runtime atau sengaja menunggu 15 menit. Tidak mengklaim pengujian beban/penjadwal OS/HTTPS produksi.

Pemeriksaan POST SSR semula mengasumsikan urutan atribut method sebelum action. React merender action lebih dahulu; SSR_POST_REVIEW_INITIAL.txt mempertahankan kegagalan alat tersebut. Pemeriksaan diganti dengan pencocokan kedua atribut tanpa mengandalkan urutan, kemudian hanya render SSR diulang dan lulus; tidak mengubah kode produk atau mengulang build.

CHECK_REPORT_INITIAL.txt mencatat penolakan kode gerbang yang sempat diberi spasi saat perapian narasi. Pengenal G01–G09 dikembalikan sesuai templat dan CHECK_REPORT.txt lulus. Diff akhir lulus; pemeriksaan ini hanya mengenai format dokumentasi.
