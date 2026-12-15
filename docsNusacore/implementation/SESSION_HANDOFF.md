# TASK-035 — Panduan integrasi proyek turunan selesai

15 Desember 2026. **COMPLETE; pengiriman disetujui dan disertakan dalam commit penutupan ini.** TASK-034 sudah dikomit/push **2d69a8722cfbf5141bc781c3a7c19c9587cb5d66**; HEAD dan origin/main cocok sebelum pekerjaan dokumentasi ini. [Laporan TASK-035](tasks/TASK-035/REPORT.md).

Mulai dari [PROJECT_INTEGRATION](PROJECT_INTEGRATION.md): instalasi terpisah, identitas/remote, modul bisnis, manifest/provider/rute, izin admin, namespace halaman, migrasi/seeder, nomor skema total, layanan bersama/API, penerimaan dan pembaruan fondasi. Tersedia [lembar integrasi](templates/PROJECT_BRIEF.template.md) dan [templat instruksi proyek](templates/AGENTS_PROJECT.template.md). AGENTS.md aktif tidak dibuat pada NusaCore.

Panduan dicocokkan dengan kode baseline 2d69a87. Grup sidebar, pemuatan rute, izin super-admin dan kemampuan token tidak dianggap otomatis dari manifest; total migrasi bisnis harus mengikuti metadata skema. Tidak membuat modul/aplikasi/DB turunan, mengubah runtime/data atau mengklaim penerimaan lingkungan tujuan. Bukti aplikasi TASK-034 tetap sah karena kode tidak berubah.


---

## Riwayat sebelum TASK-035

# TASK-034 — Password profil dan email aktivasi selesai

15 Desember 2026. **COMPLETE; pengiriman disetujui dan disertakan dalam commit ini.** [Laporan](tasks/TASK-034/REPORT.md), [bukti](tasks/TASK-034/VERIFICATION.json), [pegangan akun/email](ACCOUNT_EMAIL.md). TASK-032/033 sudah dikirim melalui **4c5eda2**, HEAD/remote diperiksa sama sebelum implementasi ini.

Profil menyediakan Ubah password; sesi lain/remember/token dicabut, perangkat saat ini tetap masuk. Pengaturan Global → Email & Aktivasi menyediakan MailHog/SMTP terenkripsi untuk kedua peran admin berizin. MailHog lokal sudah diuji nyata dan aktivasi akun baru aktif; akun lama tetap dapat masuk. Tautan aktivasi terikat akun/email, bertanda tangan/kedaluwarsa, berlaku pada Web/Bearer. Tidak mengubah password admin, .env atau APP_KEY.

72 kasus regresi memiliki bukti lulus kumulatif (71 lulus pada run awal, satu fixture API lama diperbaiki dan lulus terarah); tambahan kompatibilitas/arsip 14/14 dan spasi password SMTP 1/1 lulus. Typecheck/build client+SSR/Pint dan 34 pemeriksaan browser lulus. Doctor 12 sehat/1 peringatan konfigurasi lokal/0 kritis. Dua migrasi aditif diterapkan pada sumber/testing; skema kini 15, izin tetap 29. Akun latihan dihapus dan audit dipertahankan.

Fondasi cukup; lanjutkan panduan [penggunaan ulang](TEMPLATE_REUSE.md) dan penerimaan lingkungan tiap aplikasi. SMTP online/HTTPS/kuki/debug, salinan luar mesin, reboot/login OS dan restore skema 15 di lingkungan tujuan tetap perlu bukti sendiri. Arsip skema 13 hanya untuk kode/skema asalnya. [Langkah berikutnya](NEXT_TASK.md).


Backup sumber baru skema 15 telah dibuat dengan konfirmasi manual; checksum dan seluruh digest manifest cocok. Arsip tetap privat pada instalasi sumber. Tidak memulihkan database sumber; uji restore skema 15 dan salinan di luar mesin tetap tanggung jawab penerimaan lingkungan tujuan.

---

## Riwayat sebelum TASK-034

# TASK-033 — Proporsi UI selesai

15 Desember 2026. **COMPLETE; pengiriman disetujui pengguna dan disertakan dalam commit ini.** Proporsi komponen dan huruf diselaraskan melalui token/komponen bersama; checkbox 18 px dengan jarak teks 12 px dan area klik label minimal 44 px. Formulir, dialog, matriks, tabel, menu dan seluruh UI modul telah ditelusuri. Kolom tabel tetap terbaca dan bergulir di dalam halaman pada layar kecil. [Laporan](tasks/TASK-033/REPORT.md), [bukti browser](tasks/TASK-033/BROWSER.json), [pegangan komponen](UI_COMPONENTS.md).

Typecheck dan build client+SSR lulus. Browser akhir: 53 pengukuran tampilan pada 1440/390/320 px, tanpa pelebaran halaman/error; 138 pemeriksaan interaksi/geometri lulus termasuk tema gelap, label dan keyboard. Tema pribadi dikembalikan setelah uji. Tidak menyimpan formulir bisnis atau menjalankan backup/restore. Hash 26 berkas backend/config/test/runtime TASK-032 tetap cocok, sehingga bukti terdahulu dipertahankan.

TASK-032 Backup & Restore serta operasi tetap selesai lokal dan belum dikomit/push; tidak ada perubahan backend pada TASK-033. Pengiriman berikutnya mengikuti instruksi pengguna. [Langkah berikutnya](NEXT_TASK.md).

---

# TASK-032 — Operasi dan Backup & Restore selesai

15 Desember 2026. **COMPLETE lokal; belum dikomit/push.** Menu Pengaturan Global → Backup & Restore khusus super-system selesai: backup harian otomatis02:00 Asia/Jakarta aktif; backup manual dan restore manual dengan konfirmasi, arsip terenkripsi, riwayat, unduh/unggah serta cadangan pengaman. [Laporan](tasks/TASK-032/REPORT.md), [panduan penggunaan](BACKUP_RESTORE.md), [A11](../blueprint/amendments/AMENDMENT-A11.md).

Worker/penjadwal/SSR aktif, autostart Windows pengguna ini terpasang dan launcher/restart worker aktual terbukti. Restore dan rollback hanya dilakukan pada database/direktori terisolasi milik tugas;14 tabel bisnis serta dua berkas media cocok snapshot. Pengunci permintaan/sesi dan reservasi antrean mencegah penulisan saat restore. Uji PHP terarah, tipe/build, Pint serta browser desktop/390/320 lulus. Doctor12 sehat/1 peringatan/0 kritis; readiness15 sehat/1 peringatan keamanan produksi. Tidak mereboot komputer atau membuktikan server/OS aplikasi lain.

TASK-030/031 sebelumnya sudah dikirim **ca3343b/ccd44e8**. Tidak mengubah .env/kunci/sandi, menambah paket/migrasi/REST API atau memulihkan DB sumber. Salinan luar mesin serta penerimaan HTTPS/kuki/debug, versi PostgreSQL dan restart/login di lingkungan tujuan tetap pekerjaan penerapan per aplikasi. [Langkah berikutnya](NEXT_TASK.md).

---

## Riwayat sebelumnya

# TASK-027 — VS-016 selesai, 13 Desember 2026

**Status: COMPLETE untuk penerimaan fondasi lokal Web+API.** Seluruh cakupan VS-001–016 yang disetujui sudah diterima sesuai bukti tugas pemilik; bagian akhir konsolidasi yang tertunda pada TASK-021 ditutup oleh [REPORT TASK-027](tasks/TASK-027/REPORT.md) dan [G01–G09](tasks/TASK-027/GATES.md). Ini bukan pernyataan siap produksi.

API TASK-022–026 sudah dikomit/dikirim **5d94c8a** ke origin/main; HEAD lokal/remote sama dan worktree bersih sebelum TASK-027. Penerimaan sesudah push menghasilkan 5 integrasi baru/188 asersi dan 2 regresi/41 asersi lulus. Dua kasus lama masih mengharapkan API belum tersedia; empat asersi dikoreksi ke 401/405 sesuai A08. Tidak ada perubahan kode produk, dependensi, UI, migrasi atau kontrak API pada penerimaan ini.

Bukti 307 berkas lama yang tetap,22 kasus baru/5 regresi API, 20 operasi OpenAPI,15 kemampuan token, tipe/build klien-SSR/browser dan pemulihan lokal digunakan kembali. [EVIDENCE](tasks/TASK-027/EVIDENCE.md), [tinjauan](tasks/TASK-027/REVIEW.md), [keterlacakan 130 BR/28 NFR](IMPLEMENTATION_TRACEABILITY.md).

Doctor mutakhir 12 sehat/2 peringatan/0 kritis; SSR dan worker sehat. Data tetap 13 migrasi/15 pengguna/4 peran/29 izin/15 pengaturan/73 audit/134 Log Masuk/26 notifikasi/1 media; token/view/jobs/failed 0. Enam sidik lama cocok; sembilan tabel testing kosong. Tidak membuat token/login runtime, reset/rotasi/seed penuh/retensi apply atau menghapus log/media. Port13714 tidak disentuh.

**Pengiriman TASK-027 sudah disetujui pengguna dan disertakan pada commit penutupan ini.** Keberhasilan push diperiksa melalui Git sesudah commit. Pekerjaan penerapan produksi tetap terpisah: penjadwal/pengelola layanan OS, HTTPS, cadangan luar server, pemulihan server tujuan, dukungan PostgreSQL dan target beban yang disetujui. [NEXT_TASK](NEXT_TASK.md), [SESSION_HANDOFF](SESSION_HANDOFF.md).

## Melanjutkan tanpa mengulang hasil lulus

Baseline terkirim5d94c8a. Perubahan baru hanya IntegratedAcceptanceTest, empat asersi pada dua tes lama, dokumentasi aktif dan artefak TASK-027. Periksa SOURCE_FINAL.json dan git diff; ulang hanya lingkup yang berubah atau bukti yang tidak lagi sesuai. Tidak ada alasan mengulang seluruh suite/build/browser/pemulihan.

Penerimaan kode/fitur lokal sudah ditutup. Laporan historis TASK-021 PARTIAL tetap dipertahankan; keputusan akhir VS-016 ada pada TASK-027. Dua kegagalan batas API lama beserta koreksi tersimpan. Seluruh 20 operasi serta15 kemampuan token tetap dari commit API; token lama tidak ditambah hak.

Layanan terakhir diketahui SSR 13715 PID 8812 dan worker 12560, doctor keduanya sehat. Verifikasi pemilik absolut dan port sebelum menghentikan proses karena PID dapat berubah. Tidak ada proses dimulai ulang pada TASK-027; 13714 milik proyek lain.

Instruksi pengguna “commit/push dulu bro dan selesaikan penerimaan terpadu vs-016” sudah dipenuhi sesuai urutan: API dikirim dahulu, kemudian penerimaan selesai lokal. Instruksi pengguna berikutnya “commit/push dulu bro” secara tegas mengizinkan pengiriman hasil penerimaan TASK-027 yang disertakan dalam commit ini. Izin produksi atau reset data tetap tidak diperluas.


## Penegasan arah templat — 13 Desember 2026

Pengguna menjelaskan NusaCore adalah basecore untuk banyak aplikasi turunan; ia tidak menentukan satu server/OS/domain produksi. Gunakan spesifikasi pengembangan Laragon sebagai lingkungan referensi, dokumentasikan batas kompatibilitas dan biarkan konfigurasi tujuan mengikuti setiap aplikasi. Acuan aktual ada pada [TEMPLATE_BASELINE](TEMPLATE_BASELINE.md); [NEXT_TASK](NEXT_TASK.md) kini mengarah ke kesiapan penggunaan ulang templat, bukan penerapan satu server.

Penerimaan TASK-027 sudah dikirim 68f4c67, Git bersih sebelum koreksi dokumentasi ini. Baseline inventaris terkini: Apache 2.4.62, PHP 8.4.16, PostgreSQL 14.5, Laravel 13.46.0, Node 24.12.0/npm 11.6.4, Redis 5.0.14.1 tersedia. Cache/sesi aplikasi file, antrean bawaan sync; jangan menganggap Redis sudah dipakai hanya karena layanannya tersedia. Tidak ada kode/paket/.env/data/layanan yang diubah dalam koreksi arah ini.


## TASK-028 ditetapkan dan referensi dipisahkan

13 Desember 2026: pengguna meminta TASK-028 diarahkan pada kesiapan penggunaan ulang templat dan AGENTS.md diganti menjadi AGENTS_NusaCore.md. Kedua berkas (penunjuk akar dan panduan docsNusacore) sudah diganti nama. AGENTS.md proyek tidak dibuat; pengguna akan menggantinya dengan aturan proyek. Referensi NusaCore tetap dapat dirujuk melalui indeks/panduan, sesuai cakupan pekerjaan.

Perencanaan/rename selesai. Pengguna mengizinkan commit/push 13 Desember 2026; perubahan tersebut disertakan dalam commit ini, dengan hasil pengiriman diperiksa melalui Git sesudah commit. Tujuan TASK-028 selanjutnya adalah panduan penggunaan ulang terperinci dan pembuktian instalasi baru pada target lokal terisolasi. Tahap tersebut belum dikerjakan; REPORT PARTIAL tidak membuka kembali penerimaan fondasi VS-016. Lihat [PLAN](tasks/TASK-028/PLAN.md), [kemajuan](tasks/TASK-028/REPORT.md) dan [checkpoint](tasks/TASK-028/CHECKPOINT.md).

Pemeriksa dokumentasi sekarang mengacu ke AGENTS_NusaCore.md. Bukti rename/tautan/perintah disimpan pada TASK-028. Tidak membuat DB/aplikasi baru atau mengubah produk, paket, .env, kredensial maupun proses server.


## Penyelesaian TASK-028 — 13 Desember 2026

TASK-028 COMPLETE lokal menggantikan catatan PARTIAL di atas. Panduan TEMPLATE_REUSE.md dan instalasi terisolasi pada C:/laragon/tmp/nusacore-task028-20261213, DB/role nusacore_task028_20261213 selesai. Revisi asal 9d8df03 ditambah koreksi boot IdentityServiceProvider/config auth; jangan mengklaim revisi asal tanpa patch sudah lolos pemasangan bersih.

APP_KEY/kredensial/storage/kuki/port berbeda; role tidak membaca pengguna sumber, lock tetap. PHPUnit 6 kasus/21 asersi dan Pint tiga berkas lulus; build, setup/admin/13 migrasi, pengulangan, 18 pemeriksaan HTTP, browser/hidrasi, worker/penjadwal/SSR dan doctor 12 sehat/2 peringatan/0 kritis dibuktikan. Semua proses tugas dihentikan; target/DB/role dan helper/kredensial tetap privat.

Sumber: .env dan 20 tabel tetap, 73 audit lama utuh. Perubahan Web bersamaan pada pengaturan halaman tabel/preferensi dipertahankan, audit kini 74; laporan tidak mengklaim seluruh DB identik. SSR sumber 13715 tetap PID8812. Lihat REPORT/SOURCE_PRESERVATION/INSTALLATION_CLEANUP tugas ini.

Pengguna mengizinkan commit/push penyelesaian 13 Desember 2026. Hasil disertakan dalam commit ini dan keberhasilan push diperiksa melalui Git. Tidak ada sisa TASK-028; rincian perapian UI/UX/panduan berikutnya mengikuti pengguna. Bukti lulus yang tidak terdampak tidak perlu diulang.


## TASK-029 — Penataan struktur selesai, 13 Desember 2026

Instruksi pengguna meminta Pages/System dan database migrasi/seeder per modul. Hasil COMPLETE lokal:29 halaman dipindah dengan rujukan controller/impor/panduan/partial;13 migrasi dipindah utuh;22 seeder ber-namespace pemilik, PSR-4 eksplisit; DatabaseSeeder standar di Core dan discovery/doctor disesuaikan. Factory tetap global. A09/MODULE_STRUCTURE/peta perpindahan menjadi acuan baru; rekaman lama tetap historis.

22 kasus PHP terkait, Node panduan/riwayat, TypeScript/build klien+SSR lulus lintas pemeriksaan terarah. Kegagalan awal dan pengulangan hanya bagian gagal disimpan; dua asersi lama profil/ketergantungan audit diperbaiki tanpa perubahan bisnis. Sumber 13 migrasi berstatus Ran, database kosong terisolasi menerima setup/default db:seed/13 migrasi/admin serta18 pemeriksaan HTTP dan browser/hidrasi.23 tabel/.env sumber identik, doctor12 sehat/2 peringatan/0 kritis.

SSR sumber 13715 dimuat ulang dari PID 8812 ke 2176 setelah memeriksa path; metadata privat diperbarui dari listener nyata. Worker sumber/13714 tetap. Layanan/tab uji 18729/13729 ditutup, salinan/DB/role nusacore_task029_20261213 dipertahankan privat. Helper/kredensial/log tidak masuk Git.

TASK-028 sudah dikirim eaba644. Pengiriman TASK-029 disetujui pengguna dan disertakan dalam commit ini; hasil push diperiksa melalui Git; tidak memulai desain UI atau fitur lain. Baca REPORT/CHECKPOINT/SOURCE_FINAL dan panduan struktur; jangan ulang bukti yang tetap sesuai atau menjalankan migrasi/seed ulang sumber.

## Kelanjutan terakhir — 15 Desember 2026

TASK-030/031 selesai lokal. Pengiriman TASK-030/031 disetujui pengguna 15 Desember 2026 melalui instruksi "commit/push dulu bro". Hasil disertakan dalam rangkaian commit ini; keberhasilan push diperiksa melalui Git setelahnya. Baca REPORT masing-masing dan NEXT_TASK. Akun yang sama kini anggono@mail.com melalui perubahan profil Web; tetap super-system. Jangan ulang provisioning atau mengembalikan profil. CSS/sidebar/Composer terakhir sudah diuji,19 pemeriksaan browser Chrome terisolasi lulus; metadata paket144 utuh, source SSR dan bundle klien sesuai. SSR13715 aktif;13714 tidak disentuh. Doctor10/3/0; pekerja antrean/penjadwal belum punya bukti aktif terkini. Instruksi AGENTS lama dicabut pengguna.
