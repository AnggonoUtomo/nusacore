# Bukti TASK-020

Sumber akhir diikat SOURCE_FINAL.json. Bukti yang tidak terdampak dipertahankan, tanpa ritual pengulangan tes/build.

| Lingkup | Hasil aktual |
|---|---|
| Persetujuan/rencana | APPROVAL.md, PLAN.md dan CHECK_PLAN.txt |
| Merah/izin awal | RED.txt: 404 sebelum implementasi; FIRST_GREEN awal gagal indeks nama rute; FIRST_GREEN_RETRY: 1/4 asersi lulus |
| Fitur utama | TEST_INITIAL: 10 kasus, tujuh lulus/tiga gagal; TEST_FAILED_RETRY menutup dua kasus, TEST_MODULE_GUARD_RETRY menutup kasus terakhir. Total awal bersama izin:11 kasus unik |
| Pemeriksaan tambahan | TEST_REVIEW_ADDITIONAL: 2/13 asersi; TEST_RUNTIME_FINDINGS: 2/15 (satu kasus baru dan satu terdampak); TEST_STOP_MODULE_GREEN: 1/6. Total15 kasus unik |
| Regresi | REGRESSION_UI 4/32, ACCESSCONTROL: 1/7, GLOBALSETTINGS: 1/6, IMPERSONATION: 2/39, IDENTITY: 1/12, BEARER: 1/4. Total10 kasus |
| Node dan tipe | SHORTCUT_TEST: 1, GUIDE_TEST: 1, TYPECHECK lulus |
| Gaya/build | PINT: 39 berkas/14 perapian gaya; PINT_RUNTIME_FIX/STOP_FIX/ROUTE_FIX. BUILD_CLIENT/SSR lulus; BUILD_CLIENT_MOBILE hanya setelah CSS berubah |
| SSR/cache rute | SSR_RENDER dua halaman, SSR_HEALTH_FINAL hanya sumber kesehatan berubah; ROUTE_CACHE cache pengujian terpisah lulus/tidak tersisa |
| Operasional nyata | DOCTOR_RUNTIME.json: 6 sehat/3 peringatan/0 kritis, RUNTIME.json, bukti sinyal pekerja aktual |
| Browser | BROWSER.json, BROWSER_FINAL.txt, CONSOLE_FINAL.txt dan BROWSER_HEALTH_320_DARK.png; dua gambar panduan asli dimuat |
| Preservasi | DATA_BEFORE/AFTER.json, testing kosong, digest lama terjaga kecuali metadata waktu preferensi akibat uji tema |

Perintah: php vendor/phpunit/phpunit/phpunit tests/Feature/ModuleHealthTest.php dan ModuleCatalogTest.php memakai filter untuk kegagalan/baru/terdampak. Regresi memakai filter nama kasus dalam file bukti. Node --test --test-name-pattern pada UiAuthorization.test.mjs dan GuidesAndTimeline.test.mjs; node node_modules/typescript/bin/tsc --noEmit; php vendor/bin/pint hanya PHP terdampak; node node_modules/vite/bin/vite.js build dan build --ssr. CLI runtime hanya db:seed --class=ModuleHealthDemoSeeder, nusacore:doctor --json dan helper pembacaan data. Tidak migrasi/reset atau retensi apply.

Kegagalan dipertahankan: validasi rute semula mendahului pembaruan indeks nama; cache rute memerlukan validasi setelah koleksi lengkap sebelum handler/perintah. Definisi izin singleton masih memakai hasil lama saat modul berubah, sehingga cache instans dihapus. Penambahan middleware melalui RouteMatched terlambat karena daftar middleware sudah dihitung listener lain; diganti middleware langsung pada grup Web/API yang tersedia. Dua kegagalan fixture berasal dari fake HTTP wildcard lama dan X-Inertia-Version yang tidak diisi; hanya kasus itu diperbaiki/diulang.

Temuan runtime: Symfony menolak opsi bypass_shell yang sudah menjadi bawaan tetap; CLI memakai create_new_console=false dengan array argumen tetap. Koneksi pekerja mengikuti ekspor database/table-exports, bukan queue.default=sync. Bukti awal DOCTOR_RUNTIME_INITIAL tetap disimpan. Tinjauan kemudian menambahkan pengecualian pemulihan stop/logout; TEST_STOP_MODULE_RED: 403, AFTER_FIX mencatat impor fixture yang hilang, GREEN lulus. Cache terisolasi semula memakai path drive Windows yang dianggap relatif oleh Laravel; helper memakai path relatif workspace, ROUTE_CACHE_INITIAL/DEBUG dipertahankan. Cache runtime tidak disentuh.

Tidak ada klaim sehat untuk cadangan/penjadwal tanpa bukti, atau klaim HTTPS/beban/seluruh konkurensi produksi. Status PARTIAL dipertahankan sesuai A07.
