# Bukti penutupan TASK-022–026

Tanggal selesai: 13 Desember 2026 (Asia/Jakarta). Baseline Git 5ee42a1. Instruksi pengguna mengizinkan lima cakupan API tertunda, dikerjakan berurutan; instruksi melanjutkan setelah interupsi tidak mengubah cakupan.

## Pengujian terarah

PHP 8.4.16; seluruh perintah PHPUnit diawali php vendor/phpunit/phpunit/phpunit, memakai nusacore_testing dan transaksi. Bukti lulus digunakan kembali selama sumber perilakunya tetap cocok; keluaran gagal tidak dihapus.

| Kelompok | Perintah/artefak | Hasil |
|---|---|---|
| Role/permission | AccessReadApiTest; TASK-022 INITIAL/FIXTURE_REVIEW/GREEN | 4 kasus unik akhirnya lulus secara kumulatif; dua kasus awal lulus, satu perbaikan mock parsial, satu perbaikan cache guard fixture. |
| Settings | SettingsReadApiTest; TASK-023 GREEN.txt | 3 kasus/18 asersi lulus. |
| LoginLog | LoginLogsReadApiTest; TASK-024 GREEN.txt | 3 kasus/39 asersi lulus. |
| AuditLog | AuditLogsReadApiTest; TASK-025 GREEN.txt | 3 kasus/36 asersi lulus. |
| Module/Health | ModuleHealthReadApiTest; GREEN.txt | 5 kasus/38 asersi lulus. |
| Kontrak/token bersama | SystemApiContractTest; CONTRACT_RED/GREEN dan TOKEN_FORM_* | 4 kasus unik akhirnya lulus; dua kasus token/kredensial pada run awal, kecocokan20 operasi diulang sendiri103 asersi, formulir15 kemampuan, 13 asersi. |
| Kompatibilitas lama | IdentityApiContractTest; IDENTITY_REGRESSION.txt | 1 kasus/30 asersi lulus. |
| Token lama/UI terbatas | UserManagementApiTest --filter='test_new_token_abilities_are_explicit_bounded_and_cannot_escalate\|test_new_ability_options_are_available_on_web_token_form'; TOKEN_REGRESSION.txt | 2 kasus/21 asersi lulus. |
| Rute sesi Fortify | FortifyAuthenticationTest --filter=test_fortify_really_handles_all_three_session_routes_without_other_features; FORTIFY_REGRESSION.txt | 1 kasus/12 asersi lulus. |
| Registrasi manifest | ModuleCatalogTest --filter=test_discovery_covers_core_and_modules_in_deterministic_dependency_order; MANIFEST_REGRESSION.txt | 1 kasus/5 asersi lulus. |

Total22 kasus baru dan 5 regresi berbeda mempunyai bukti lulus kumulatif. Tidak menjumlahkan asersi dari run yang bertumpang tindih; tidak menjalankan seluruh suite.

## Kegagalan dan koreksi

RED.txt tiap cakupan membuktikan endpoint belum tersedia sebelum implementasi. Mock penuh ModuleCatalog pada fixture awal menghasilkan500 karena listener juga membutuhkan validateNavigation; diganti partialMock. Guard yang tersimpan dari permintaan Bearer sebelumnya menghasilkan403 pada simulasi cookie-only; fixture sekarang melupakan guard sebelum actingAs dan hasil401 lulus.

CONTRACT_RED menyisakan satu kegagalan dokumentasi kemampuan; OpenAPI dilengkapi, hanya kasus itu diulang. Redocly menemukan koma tak dikutip pada deskripsi respons204 lama; dikoreksi, validasi spec lulus tanpa menambah dependensi proyek.

TOKEN_FORM_RED mencatat500 saat build mengganti aset dan proses SSR lama masih mengimpor chunk lama. Log SSR mengonfirmasi ERR_MODULE_NOT_FOUND untuk chunk Tokens. Percobaan respons Inertia tanpa header versi menghasilkan409 (TOKEN_FORM_VERSION_MISMATCH), sehingga fixture dikembalikan ke permintaan HTML biasa. Setelah build selesai dan SSR proyek dimulai ulang, hanya kasus formulir diulang: PASS. Tidak ada perubahan kode aplikasi untuk mengatasi dua keadaan fixture/lingkungan ini.

## Pemeriksaan pendukung

- npm run typecheck: keluar0 (TYPECHECK.txt).
- npm run build: klien dan SSR keluar0 (BUILD.txt); frontend hanya label token yang berubah.
- Pint 45 berkas/17 koreksi format (PINT.txt); helper cache terpisah PINT_HELPER.txt.
- npx --yes @redocly/cli lint --extends=spec docsNusacore/blueprint/api/openapi.yaml: keluar0, OPENAPI_LINT_GREEN.txt. Redocly dipakai lewat cache alat, manifest/lock aplikasi tidak diubah.
- php docsNusacore/implementation/tasks/TASK-026/verify_route_cache.php: cache terisolasi dan aplikasi baru tetap20 operasi, ROUTE_CACHE.txt. Artefak cache pengujian dibersihkan; cache runtime tidak disentuh.
- inertia:check-ssr dan HTML login tanpa JavaScript: lulus, RUNTIME.json.
- Browser token desktop/320: BROWSER.md; tidak menerbitkan token runtime.
- Tinjauan sumber: REVIEW.md.
- Pemeriksaan struktur REPORT kelima tugas: CHECK_REPORT.txt masing-masing; bukan pengganti tinjauan manusia.
- Pemeriksaan tautan, rahasia privat yang diketahui, paket/manifes tak berubah dan sidik sumber: CLOSEOUT_CHECKS.json/SOURCE_FINAL.json.

## Pelestarian data

TASK-022 DATA_BEFORE.json dan DATA_AFTER.json:13 migrasi,15 pengguna,4 peran,29 izin,15 pengaturan,73 audit,26 notifikasi,1 media,1 preferensi,1 sesi impersonasi lama selesai. Token/tampilan/jobs/failed tetap0. Log Masuk 133→134 karena satu login browser yang sah. Enam sidik pelestarian bernilai true; sembilan tabel pengujian 0. Konfigurasi, kredensial akun, preferensi/notifikasi dan seluruh log sebelum tugas tetap cocok. Tidak reset, rotasi, seed penuh, retensi apply atau penghapusan data/media.

SSR 13715 dimulai ulang setelah memastikan command line absolut milik NusaCore; PID baru8812. Worker 12560 tetap berjalan. Port 13714 tidak disentuh. Periksa pemilik absolut lagi pada sesi berikutnya karena PID dapat berubah.

## Batas hasil

Lima cakupan API selesai lokal dan G09 tertunda pada VS-010/011/012/013/015 ditutup. Bukti Web sebelumnya tetap berlaku untuk sumber yang tidak berubah. Penerimaan terpadu akhir VS-016, target beban dan operasional produksi merupakan cakupan berikutnya; tidak diklaim selesai. Pengguna memberi izin pengiriman tersendiri pada13 Desember 2026 untuk TASK-022–026 dan penerimaan terpadu sesudah push. Instruksi dicatat pada APPROVAL setiap tugas; bukti lulus digunakan kembali karena134 sidik sumber cocok sebelum perubahan catatan pengiriman.
