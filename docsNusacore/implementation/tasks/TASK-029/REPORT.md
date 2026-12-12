# TASK-029 — Halaman System dan database per modul

Task ID: TASK-029
Vertical Slice: VS-016
Status: COMPLETE
Tanggal: 13 Desember 2026 (Asia/Jakarta).

Pemetaan: BR-001/005/105/106/107/108/109/110/126/127/129/130, NFR-017/018/019/021/022/027/028, CT-023/027, ADR-019/021/028 dan A09. Instruksi langsung pengguna mengizinkan pengelompokan halaman dan migrasi/seeder per modul; [PLAN](PLAN.md) serta [APPROVAL](APPROVAL.md) tersedia sebelum pelaksanaan.

## Hasil

29 berkas halaman dipindah ke resources/js/Pages/System dengan subfolder yang ada tetap. Controller, error handler, impor relatif, nama komponen/permintaan parsial Inertia, registri panduan dan pengujian mengikuti System/. URL/desain/layout/otorisasi tidak berubah. Resolver klien/SSR tetap berakar pada Pages. Komponen/hook bersama tetap pada lapisan bersama.

13 migrasi dipindah utuh ke database/migrations modul atau Core pemilik; nama/timestamp/hash isi tetap. 22 seeder dipindah ke database/seeders pemilik dengan namespace modul dan pemetaan PSR-4 eksplisit yang peka kapital. Tidak ada berkas migrasi/seeder pada database global; factory tetap. DatabaseSeeder standar menjadi koordinator di app/Core/database/seeders dengan namespace Database\Seeders agar setup/db:seed Laravel tetap bekerja.

MigrationPaths mendaftarkan folder Core/modul secara terpusat melalui FoundationServiceProvider, tanpa bergantung pada status fitur aktif. CheckCompatibility dan fixture memakai discovery sama. Migrasi lama gabungan users/sessions/reset-token serta login_logs/audit_logs tidak dipecah; pemilik dan pengecualian dijelaskan. Composer hanya dump-autoload, tidak memperbarui paket/lock. [Peta](RELOCATION_MAP.json), [pemeriksaan struktur](STRUCTURE_CHECK.json), [panduan](../../MODULE_STRUCTURE.md), [A09](../../../blueprint/amendments/AMENDMENT-A09.md).

## Verifikasi

Perintah pengujian dan hasil aktual: regresi struktur/discovery/seeder dimulai merah, lalu 2 kasus/11 asersi lulus. Tujuh kasus CompatibilityTest lulus pada pemeriksaan awal campuran; hasilnya tetap berlaku karena koreksi berikutnya hanya namespace koordinator/pengujian serta rujukan halaman. Tiga belas kasus halaman terkait lulus melalui pemeriksaan awal dan pengulangan hanya dua kegagalan. Secara keseluruhan 22 kasus PHP terkait telah lulus; bukan klaim menjalankan seluruh suite. [Awal](DATABASE_RED.txt), [kompatibilitas dan temuan awal](DATABASE_INITIAL.txt), [struktur hijau](DATABASE_STRUCTURE_GREEN.txt), [halaman awal](PAGE_REGRESSION.txt), [koreksi profil](PAGE_RECHECK.txt), [koreksi audit](AUDIT_PAGE_RECHECK.txt).

Dua asersi lama tidak lagi sesuai kontrak yang sudah ada: profil mengharapkan PATCH 405 padahal penyuntingan sudah tersedia dan masukan tanpa versi memang ditolak validasi; asersi kini memeriksa pengalihan/galat versi serta nama tetap. Tes AuditLog mengharapkan dasbor tetap terbuka saat modul audit mati, padahal dependensi Identity/Aplikasi sudah menutup akses; kini memeriksa 403. Tidak mengubah perilaku produk untuk memenuhi asersi tersebut. Pergantian namespace sempat menimbulkan rujukan rangkap pada koordinator/test serta pengujian sempat mendahului regenerasi autoload; diperbaiki sebelum klaim hijau.

TypeScript lulus setelah pemindahan/impor. Registri panduan menyusul diperbarui pada kunci/awalan komponen, termasuk kunci Dashboard yang tidak dikutip. Tiga kasus Node panduan/linimasa lulus melalui hasil dua kasus awal dan satu pengulangan terarah; pengujian riwayat privat dengan nama komponen baru juga lulus. Build klien+SSR lulus; build terakhir menggantikan build awal sebelum koreksi registri panduan. Pint menyelaraskan PHP terdampak tanpa memformat isi migrasi. Composer validate lulus. [TypeScript](TYPECHECK.txt), [Node awal](GUIDE_REGRESSION.txt), [Node terarah](GUIDE_RECHECK.txt), [riwayat privat](PRIVATE_HISTORY.txt), [Pint](PINT.txt).

Sumber migrate:status membaca seluruh 13 migrasi sebagai Ran dari lokasi baru, tanpa menjalankan migrasi/seed sumber. PostgreSQL baru nusacore_task029_20261213 dimulai tanpa tabel, memakai role/.env/storage/kuki/port sendiri pada C:/laragon/tmp/nusacore-task029-20261213. Dependensi TASK-028 dengan lock identik digunakan kembali sebagai salinan berkas terpisah; autoload target diregenerasikan dan klien/SSR target dibangun ulang untuk port 13729. Setup interaktif memasang 13 migrasi/admin, lalu db:seed standar berhasil. [Status sumber](SOURCE_MIGRATION_STATUS.txt), [instalasi](ISOLATED_INSTALLATION.json), [hasil akhir](ISOLATED_FINAL.json).

18 pemeriksaan HTTP pada salinan lulus: login/dasbor SSR, CSRF, delapan halaman sistem/token dengan komponen System/, API tamu 401, token Web/Bearer, API baca, pengguna dibuat API/dibaca ulang Web, pencabutan token dan logout. Akhir dua pengguna/nol token aktif. Browser terisolasi membuktikan login System/Auth/Login, React terhidrasi, enam permintaan aset/dokumen 200, tanpa luapan atau galat/peringatan konsol. Rujukan dashboard juga dibaca; tidak mendesain ulang UI. [HTTP](INSTALLATION_HTTP.json), [browser](BROWSER.json).

## Pelestarian dan layanan

Seluruh 23 tabel sumber dan .env identik sebelum/sesudah; tidak ada reset/rotasi/seed/migrasi sumber. Sidik seluruh 13 migrasi tetap. [Pelestarian](SOURCE_PRESERVATION.json). Doctor sumber sesudah pembaruan:12 sehat/2 peringatan/0 kritis; batas konfigurasi lokal/penjadwal bukan pekerjaan deployment baru. [Doctor](SOURCE_DOCTOR.json).

SSR sumber dimuat ulang setelah build dengan pemilik path absolut diperiksa:PID 8812 menjadi 2176 pada 13715. Metadata privat dibetulkan mengikuti listener aktual (metadata lama tidak cocok); worker sumber dan13714 tidak disentuh. HTTP/SSR uji 18729/13729 sudah dihentikan setelah pemeriksaan pemilik, tab uji ditutup. DB/role/direktori uji dipertahankan privat; tidak melakukan penghapusan rekursif/drop. [Runtime akhir](RUNTIME_FINAL.json).

Gerbang penerimaan G01–G09: G01 kepemilikan modular/autoload jelas dan larangan paket tetap; G02 nama/isi13 migrasi serta23 tabel sumber terjaga, DB baru diterima; G03 rute/CSRF/otorisasi/partial/Bearer/pencabutan diuji; G04 root seed/discovery/halaman dan persistensi API-Web lulus; G05 struktur halaman/registri panduan/hidrasi terbukti, desain tetap; G06 build klien/SSR dan listener baru lulus; G07 audit instalasi tersedia dan sumber identik; G08 instruksi nyata, A09/rencana/bukti/panduan/status lengkap dan pemeriksaan dokumen/REPORT pada penutupan; G09 kontrak 20 operasi/lock tetap, API salinan lulus terarah.

Pemulihan: gunakan RELOCATION_MAP dan diff Git secara selektif untuk mengembalikan lokasi/namespace/discovery bersama-sama; regenerasikan autoload/build setelah pemulihan. Jangan mengubah ledger atau rollback database sumber hanya karena perpindahan berkas. Jangan menimpa AGENTS.md proyek atau menghapus data.

Status akhir: TASK-029 COMPLETE lokal. Pengiriman TASK-029 disetujui pengguna 13 Desember 2026 dan disertakan dalam commit ini; hasil push diperiksa melalui Git. Tidak memulai perapian desain atau fitur lain. Gunakan [MODULE_STRUCTURE](../../MODULE_STRUCTURE.md) untuk penelusuran berikutnya. Hasil runtime Windows/Laragon bukan klaim uji semua OS.
