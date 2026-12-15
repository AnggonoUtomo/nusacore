# Riwayat Perubahan

## TASK-030/031 — Administrasi dan sidebar, 15 Desember 2026

super-system tersedia untuk developer dan super-admin untuk admin aplikasi; kedua peran hanya terlihat oleh developer. Aturan penugasan/akun/administrator terakhir berlaku bersama Web/API. Setup baru membuat developer pertama; migrasi aplikasi lama tidak mempromosikan admin otomatis. Akun developer yang dibuat telah menyimpan perubahan email profil pengguna terbaru.

Sidebar memiliki scrollbar tipis, seluruh area gulir memakai gaya tipis dan kategori Sistem dapat dibuka/tutup pada desktop/seluler. Composer root dan pemeriksa kode tidak lagi mendeklarasikan larangan paket yang diminta dihapus; metadata Inertia pihak ketiga tetap sah. Versi paket tetap, pemeriksaan terarah dan19 pemeriksaan browser lulus. [TASK-030](implementation/tasks/TASK-030/REPORT.md), [TASK-031](implementation/tasks/TASK-031/REPORT.md). Pengiriman TASK-030/031 disetujui pengguna 15 Desember 2026 melalui instruksi "commit/push dulu bro". Hasil disertakan dalam rangkaian commit ini; keberhasilan push diperiksa melalui Git setelahnya.

## TASK-029 — Struktur halaman dan database modular, 13 Desember 2026

Halaman fondasi dikelompokkan di Pages/System;13 migrasi utuh dan22 seeder dipindah ke database modul/Core. Controller/partial/panduan/impor, autoload/discovery/diagnostik serta pengujian disesuaikan; URL/UI/skema/lock tetap. Sumber 23 tabel/.env tidak berubah,13 migrasi tetap Ran; instalasi kosong terisolasi/Web/API/SSR/hidrasi lulus. [Panduan](implementation/MODULE_STRUCTURE.md), [laporan](implementation/tasks/TASK-029/REPORT.md). Pengiriman disetujui pengguna 13 Desember 2026 dan disertakan dalam commit ini; hasil push diperiksa melalui Git.

## TASK-028 — Panduan dan pemasangan baru selesai, 13 Desember 2026

Panduan penggunaan ulang dan pembuktian salinan/DB terisolasi selesai. Koreksi boot memungkinkan CLI berjalan sebelum APP_KEY pertama dibuat, dengan durasi remember tetap 14 hari. Paket terkunci, build/setup/admin/pengulangan, Web/API/SSR serta pelestarian sumber dengan perubahan Web bersamaan dicatat pada [laporan](implementation/tasks/TASK-028/REPORT.md). Pengiriman penyelesaian disetujui pengguna 13 Desember 2026 dan disertakan dalam commit ini; hasil push diperiksa melalui Git. Arah/rename sebelumnya sudah dikirim 9d8df03.

## TASK-028 — Arah penggunaan ulang templat dan referensi agen, 13 Desember 2026

TASK-028 ditetapkan untuk kesiapan templat lintas aplikasi sesuai baseline Laragon. AGENTS.md pada akar dan docsNusacore diganti menjadi AGENTS_NusaCore.md sebagai dukungan referensi; nama AGENTS.md disediakan untuk instruksi proyek pengguna. Rujukan/pemeriksa dokumentasi diperbarui, isi panduan dipertahankan. Rename/perencanaan selesai lokal; panduan rinci dan bukti instalasi baru masih tersisa. Tidak ada perubahan produk, paket atau data runtime. Pengiriman disetujui pengguna 13 Desember 2026 dan disertakan dalam commit ini; hasil push diperiksa melalui Git. [Kemajuan](implementation/tasks/TASK-028/REPORT.md).

## TASK-027 — Penerimaan terpadu VS-016, 13 Desember 2026

Penerimaan fondasi lokal Web+API selesai setelah pengiriman API 5d94c8a. Lima integrasi baru serta dua koreksi pengujian historis lulus 7 kasus/229 asersi; seluruh G01–G09 ditutup dengan bukti sebelumnya yang masih cocok. Tidak mengubah kode produk, UI, skema atau dependensi. Status/panduan/keterlacakan 130 BR/28 NFR diselaraskan. Pengiriman hasil penerimaan disetujui pengguna dan disertakan pada commit penutupan; produksi tetap terpisah. [Laporan](implementation/tasks/TASK-027/REPORT.md), [gerbang](implementation/tasks/TASK-027/GATES.md).

## TASK-022–026 — Lima cakupan API baca, 13 Desember 2026

Sesuai instruksi pengguna/A08,11 GET baru melengkapi 20 operasi: peran/izin, pengaturan dari daftar izin kode, Log Masuk/Log Audit aman, metadata modul dan kesehatan minimum. Tujuh kemampuan opsional menambah maksimum token menjadi 15; token lama tetap. Kontrak/OpenAPI 1.2.0, pengujian terarah dan pilihan token Web diperbarui. Tidak ada dependensi/migrasi atau API tulis/ekspor baru. Pengiriman API disetujui13 Desember 2026 dan disertakan dalam commit ini; penerimaan terpadu VS-016 dikerjakan sesudah push, produksi tetap terpisah. [Bukti](implementation/tasks/TASK-026/EVIDENCE.md).

## TASK-021 — Penutupan base Web, 12 Desember 2026

Bagian Web konsolidasi selesai: about/doctor dan kompatibilitas, pemulihan lokal DB/media, keterlacakan, Spatie Activitylog 5.1.7 serta Laravel 13.46.0. SSR/worker lokal pulih dan data/log lama terjaga. Tidak ada migrasi, perubahan frontend atau endpoint baru. Pengguna mengizinkan commit/push hasil penutupan. VS keseluruhan tetap PARTIAL karena lima cakupan API/penerimaan terpadu ditunda A07; bukan klaim produksi siap. [Laporan akhir](implementation/tasks/TASK-021/REPORT.md), [bukti](implementation/tasks/TASK-021/EVIDENCE.md).

## Riwayat tahap sebelumnya

## Pemulihan pembaruan Laravel — 12 Desember 2026

Laravel 13.45.0 → 13.46.0 selesai lokal sesuai persetujuan; hanya paket framework berubah versi. Audit Composer tanpa advisori dan 13 kasus terdampak memiliki bukti lulus. Data lama dipertahankan. [Laporan](implementation/tasks/TASK-021/LARAVEL_UPDATE_REPORT.md). Integrasi Spatie Activitylog sudah tersedia; catatan menunggu keputusan pada tahap awal di bawah bersifat historis. Belum dikomit/dikirim.

## 12 Desember 2026 — Konsolidasi base Web (TASK-021, belum dirilis)

- Tambah about teks/JSON dan pemeriksaan kompatibilitas manifest, platform/dependensi PHP, paket terlarang, Node/lock dan migrasi pada doctor. Kegagalan tidak menjalankan pembaruan atau migrasi otomatis.
- Koreksi metadata skema menjadi baseline 13 migrasi yang sudah diterapkan; versi fondasi 1.0.0/cetak biru 1.0.2 tetap. Tidak ada migrasi baru.
- Verifikasi pemulihan lokal 23 tabel dan media privat ke target terpisah. Arsip DB privat dipertahankan terenkripsi; sumber tidak ditimpa.
- Perbarui panduan operasional, kompatibilitas, upgrade/rilis dan pemetaan kebutuhan. Temuan Spatie Activitylog belum ditutup; API tetap ditunda A07.

## 10–12 Desember 2026 — Hasil Web TASK-014–020

Role & permission mengikuti matriks mockup; tambah/lihat/edit pengguna memakai halaman dan istilah Email sesuai koreksi TASK-015. Pengaturan/fitur, Log Masuk, Log Audit, impersonasi dua aktor, registri manifest dan kesehatan sistem telah diimplementasikan. TASK-020 dikirim 511b92d. Profil/avatar memakai Spatie Media Library dengan crop/pratinjau/kompresi; popup pengguna pada catatan historis revisi 2 di bawah sudah digantikan TASK-015. API lima cakupan masih tertunda; hasil Web bukan klaim seluruh fondasi selesai.

Catatan bertanggal sebelumnya di bawah adalah riwayat hasil pada saat itu; status aktif ada pada implementation/STATUS.md.

## 10 Desember 2026 — API manajemen pengguna (TASK-013 revisi 3)

- Profil sendiri dapat diubah dan pengguna dapat didaftar/dilihat/dibuat/diubah melalui API JSON berizin.
- Kemampuan token baru dipilih secara tegas sesuai A04; token lama tidak mendapat hak tambahan. Batas token menjadi delapan kemampuan, turunan tetap tidak melampaui asal.
- Konflik versi API memberi 409; profil/tabel Web memakai logika bersama yang sama. OpenAPI mencakup sembilan operasi tersedia.
- Bukti API terarah diselesaikan tanpa mengulang pengujian Web/media yang masih berlaku. Hasil API belum dikirim.

## Revisi 2 TASK-013 — Popup dan gambar bersama, 10 Desember 2026

Tambah/lihat/edit pengguna dan edit profil memakai popup tengah. Avatar pengguna/profil memperoleh crop, pembesaran/posisi serta pratinjau sebelum Simpan; Spatie Media Library 11.23.16 tetap menyimpan hasil privat, melalui kompresi WebP bersama 80/max512 tanpa pembesaran. Empat tes baru, 14 PHP/95 asersi pada cakupan terdampak, dua Node dan 24 pengamatan browser lulus. [Bukti](implementation/tasks/TASK-013/R2_EVIDENCE.md). Tidak ada migrasi/dependensi/seed/konversi media lama/rotasi/commit/push; API/A04 tetap terpisah.

## TASK-013 — Manajemen Pengguna, 10 Desember 2026, bagian Web selesai lokal

Tabel/CRUD/soft delete/pemulihan/profil/avatar privat, izin server, versi data/admin terakhir, CSV/tampilan pribadi/bulk parsial/audit serta panduan/pintasan tersedia. Data/kredensial/log lama dipertahankan. API menunggu keputusan A04 sehingga VS-009 masih parsial dan hasil ini belum dikomit/dikirim. [Laporan](implementation/tasks/TASK-013/REPORT.md). TASK-012 sebelumnya sudah dikirim melalui 6ac04b1/03e5021; status belum dikirim pada catatan lama merupakan riwayat.

## Pengiriman TASK-012 — 10 Desember 2026

Panduan/linimasa TASK-012 berhasil dikirim ke origin/main melalui 6ac04b1. Pengguna sekaligus mengizinkan kelanjutan TASK-013; kode baru menunggu PLAN/APPROVAL/check-plan sesuai aturan.


## TASK-012 — Panduan/Linimasa, 10 Desember 2026, selesai lokal

- Empat panduan memakai gambar demo nyata, langkah/contoh sesuai izin dan pintasan dari registri. Gambar gagal dapat dicoba ulang; fokus/papan ketik/terang/gelap/320 piksel diperiksa.
- Dasbor menampilkan sepuluh aktivitas terbaru yang melibatkan akun, dengan izin system.audit.view, kedua aktor, waktu WIB dan perubahan aman. Muat ulang parsial menangani memuat/jaringan gagal/coba lagi tanpa kehilangan data terakhir.
- Izin kode/pengisi super-admin dan pengisi demo khusus lokal idempoten; tidak ada audit palsu, migrasi, dependensi atau API baru. Kata sandi/log/notifikasi lama dipertahankan.
- [Laporan dan bukti](implementation/tasks/TASK-012/REPORT.md) memisahkan uji server dari simulasi props browser dan dua aktor testing. Belum dikomit/dikirim; kandidat berikutnya TASK-013/VS-009.


## Pengiriman 10 Desember 2026

- Tindak lanjut rotasi demo TASK-009 dikomit melalui 10c8ae5; tabel notifikasi dan otorisasi UI TASK-010/011 melalui e69c8e9. Keduanya berhasil dikirim ke origin/main sesuai instruksi pengguna.
- Persetujuan dan addendum laporan diperbarui; bukti pengujian yang masih berlaku dipertahankan. Tidak ada perubahan data/kredensial/log atau kelanjutan TASK-012 selama pengiriman. Status belum dikirim di catatan tahap sebelumnya merupakan rekaman historis.


## TASK-011 — Otorisasi UI, 10 Desember 2026, selesai lokal

- Izin efektif terdaftar dari Gate selalu dikirim ulang, termasuk respons parsial. Penjaga permission/anyOf/allOf serta menu/token/tindakan tabel mengikuti izin terkini; Policy server tetap memutus akses.
- Registri menyatukan palet berikon, perintah halaman dan petunjuk pintasan. N untuk buat token berizin, / untuk pencarian notifikasi, G→D untuk beranda; input/editor/dialog/menu dan kombinasi peramban tetap dilindungi.
- Empat PHP/32 asersi dan empat Node lulus; TypeScript/build/SSR/Pint serta browser terang/gelap/320 piksel lulus. [Laporan](implementation/tasks/TASK-011/REPORT.md) membedakan simulasi props UI dari penolakan server transaksional.
- Tidak ada migrasi/dependensi/API/penambahan hak akun lokal; hasil TASK-009/010 dipertahankan. Belum dikomit/dikirim. Kandidat berikutnya TASK-012/VS-008 Panduan/Linimasa.


## TASK-010 — Infrastruktur Tabel, 9 Desember 2026, selesai lokal

- Pusat notifikasi memakai NusaDataTable/FilterToolbar/Pagination dengan kueri pemilik/server, pencarian berambang/jeda, urutan/penyaring/ukuran dan keadaan gagal/coba lagi. Respons lama dibatalkan; layout 320 piksel diperbaiki tanpa mematikan gulir tabel.
- Tambah saved_table_views ULID/JSONB/FK/keunikan/satu bawaan, tampilan pribadi dan pemulihan skema/izin, serta dua izin sumber daya dan 24 notifikasi contoh idempoten.
- Tindakan pilihan berizin/per unsur/audit, sorotan 1,5 detik dan CSV privat maksimal 10.000 baris/15 MiB, URL bertanda tangan 60 menit dan antrean database terenkripsi untuk >500 baris. Pekerja lokal/DevCommands terhubung; pembersihan terarah bersimulasi tersedia.
- 17 tes PHP baru dan tiga regresi relevan, lima Node, TypeScript/build/Pint/SSR dan penerimaan browser bertahap dibuktikan. Tidak ada paket/REST API baru atau CRUD pengguna. Hasil baru belum dikomit/dikirim.

## Tindak lanjut TASK-009 — Rotasi demo lokal, 9 Desember 2026

- Setelah persetujuan pengguna, ganti hanya kata sandi demo privat/hash/remember dan putus tujuh sesi lama; HTTP menolak kredensial/sesi lama dan menerima yang baru, lalu logout. APP_KEY dan log lama tetap; satu audit kritis tanpa rahasia ditambahkan. Rotasi tidak diulang.


## TASK-009 — Keamanan Riwayat dan Ikon, 9 Desember 2026, selesai lokal

- Memperbaiki salinan halaman privat yang masih terlihat melalui Back sesudah logout: no-store, clearHistory/prefetch, HTTPS terenkripsi dan HTTP dengan penanda/peta memori, validasi ulang dokumen serta logout lintas tab. Fortify tetap membatalkan sesi/CSRF.
- Menyatukan ikon berwarna pada navigasi/kepala/kartu/akses cepat/menu akun/palet, tetap konsisten terang/gelap dan mempertahankan warna status/aksen tindakan.
- Tiga PHP baru/37 asersi, dua regresi/17 asersi, empat Node, TypeScript/build/Pint/SSR lulus. Browser Back/tab/draf/ikon diperiksa; tangkapan awal sempat timeout, pemeriksaan penutup terfokus selesai dengan exit 0.
- TASK-008 dipertahankan; hasil TASK-008/009 kemudian dikomit/dikirim melalui 3aff3e0 sesuai instruksi pengguna. Kandidat tabel menjadi TASK-010/VS-006; rotasi demo lokal masih menjadi tindak lanjut sebelum kelanjutan.

## TASK-008 — Formulir, 9 Desember 2026, selesai lokal

- TASK-006/007 telah dikirim melalui 88b22c0 sebelum pengerjaan ini.
- Menambahkan NusaFormField/NusaFormSheet dan perlindungan perubahan, memakai penerbitan token yang nyata; halaman login dan dialog pencabutan tetap sesuai konteks. Fokus/validasi/pending/jaringan/draf riwayat/seluler diperiksa.
- Mencegah pengiriman GET sebelum hidrasi pada login dan membatasi lingkungan per permintaan pada mod_php Windows; tanpa perubahan kunci/dependensi/migrasi/fitur Fortify.
- Tiga Node, dua PHP/19 asersi, TypeScript/build/Pint/SSR serta 25 pemeriksaan browser sebelumnya + sembilan penutup lulus. Permintaan bersamaan sesudah perbaikan 18/18; gejala lingkungan sesekali tidak diklaim terulang deterministik.
- Hasil TASK-008 kemudian dikirim bersama revisi kerangka TASK-009 melalui 3aff3e0. Kandidat tabel yang semula TASK-009 menjadi TASK-010/VS-006.

## TASK-007 — Revisi autentikasi Fortify, 9 Desember 2026, selesai lokal

- Mengganti pelaksana masuk/keluar khusus dengan controller/pipeline Laravel Fortify 1.45.0, tetap memakai tampilan Inertia dan tiga rute sesi yang sama. Sanctum API, akun aktif, remember, rotasi sesi/CSRF, batas percobaan dan log tersamar dipertahankan.
- Menonaktifkan rute/fitur tambahan; 2FA/passkeys/reset/verifikasi/registrasi belum aktif, tanpa migrasi atau perubahan frontend. Panduan perluasan Fortify tersedia.
- Menambah 22 paket tanpa menaikkan versi lama; 64 pengujian PHP/599 asersi dan delapan pemeriksaan browser lulus. Audit/validasi/platform/Pint lulus; bukti build/frontend/media TASK-006 dipertahankan.
- TASK-006 dan TASK-007 kemudian dikomit/dikirim melalui 88b22c0 sebelum TASK-008/VS-005.

## TASK-006 — Komponen Dasar dan Fondasi Media, 9 Desember 2026, selesai lokal

- Memakai komponen bersama untuk kartu dasbor, status akun/token, keadaan kosong dan dialog pencabutan token dengan fokus/menunggu/galat yang dapat diakses. Token desain dan lapisan dialog dibagikan, geometri rujukan dipertahankan.
- Menambahkan kontrak Core Media/Spatie privat, validasi gambar, Policy pemilik, skema media dengan relasi ULID dan penggantian/rollback aman. Simulasi pembersihan yatim terarah dan laporan tersedia; unggah avatar pengguna tetap VS-009.
- Menambah enam paket PHP tanpa mengubah versi lama, satu migrasi tambahan tanpa reset. 60 pengujian PHP/500 asersi, revisi CLI 9/51, empat tes SSR komponen, TypeScript/build/Pint/audit lulus; browser dialog/papan ketik/terang/gelap/320–1440 dan SSR diperiksa.
- TASK-005 telah dikirim 49f0a7d sebelum pengerjaan ini. TASK-006 kemudian dikirim bersama revisi Fortify melalui 88b22c0; VS-005 ditangani TASK-008.

## TASK-005 — Kerangka antarmuka, 9 Desember 2026, selesai lokal

- Menambahkan kerangka bersama/sidebar lipat/seluler, tema dan sebelas aksen per akun, profil hanya-baca/inisial, serta pusat notifikasi sendiri dan tandai dibaca. Satu migrasi tambahan, kanal notifikasi ULID per penerima dan seed idempoten.
- Menyesuaikan frame setelah purwarupa berhasil dibuka melalui sesi Chrome DevTools pengguna. Kontrol tema/aksen terpisah, ikon berwarna, kartu garis atas dan menu aksen mengikuti rujukan; tidak menyalin data organisasi demonstrasi sebagai data nyata.
- Menghilangkan bilah kemajuan/toast preferensi, menggunakan label aksen Inggris sesuai instruksi pengguna, serta menambahkan palet perintah dan panduan bergambar dengan pemicu lingkaran melayang pada kerangka bersama.
- Mempercepat respons sidebar/tema/aksen: pilihan langsung diterapkan, digabung 150 ms dan disimpan berurutan tanpa mengunci kontrol. Respons parsial berkurang 50,38%; lima interaksi Slow 3G menampilkan bingkai berikutnya dalam 7,2–13,5 ms. Gagal jaringan/coba lagi, navigasi dan SSR dibuktikan; enam tes Node dan 10 PHP/145 asersi lulus pada bagian terdampak.
- Memasang paket UI minimum terkunci tanpa skrip; Radix/Sonner mengikuti CSP nonce tanpa unsafe-inline. PHP awal 50/439, uji ulang bagian terdampak 9/135, TypeScript/build/Pint dan audit npm lulus. Bukti browser awal dan pemeriksaan revisi MCP disimpan pada TASK-005.
- TASK-004 telah dikirim 60905e1; TASK-005 kemudian dikomit/dikirim 49f0a7d sesuai instruksi pengguna sebelum TASK-006. Media/profil tulis dan modul/linimasa masa depan tetap pada VS terkait.

## TASK-004 — Identitas, 9 Desember 2026, dikirim 60905e1

- Menambahkan masuk/keluar sesi, beranda terlindungi dan pengelolaan token sendiri, dengan UI Indonesia responsif, SSR dan Ziggy.
- Memutuskan jalur token sesuai jawaban pengguna: Web + API terautentikasi. Menambahkan empat operasi yang sudah diizinkan matriks, kemampuan DAN Policy, pembatasan masa berlaku dan pencabutan.
- Menambahkan fondasi log masuk tersamar dan audit kritis atomik; migrasi tambahan/rollback diuji tanpa reset basis data. Pengisi demo lokal terbatas memakai rahasia lingkungan privat.
- Mengamankan sesi, flash rahasia di luar riwayat peramban, kesalahan API, CSP nonce dan header keamanan. Sebanyak 39 pengujian PHP / 299 asersi serta 30 pemeriksaan browser lulus; TypeScript/build/Pint lulus.
- TASK-003 sudah dikirim melalui f491884 sebelum pelaksanaan; TASK-004 kemudian dikirim melalui 60905e1 sebelum TASK-005. Tidak menambah dependensi atau mengubah ID/jalur operasi yang dibekukan.

## TASK-003 — Fondasi, 9 Desember 2026

- Menambahkan Inertia React TypeScript dengan SSR, hidrasi dan Ziggy; halaman awal responsif berbahasa Indonesia mendukung terang/gelap. Perenderan klien saat SSR berhenti dan pemulihan diuji.
- Menyelaraskan pengguna, peran/izin, pivot dan pemilik token dengan ULID; menyediakan modul UserManagement/AccessControl, PostgreSQL baru serta pengisi peran idempoten tanpa akun/kata sandi bawaan.
- Menambahkan nusacore:setup --check hanya-baca dan pemasangan interaktif dengan konfirmasi migrasi/admin, pengulangan aman, penolakan produksi/noninteraktif dan keluaran tanpa rahasia.
- Mengunci dependensi PHP/Node tanpa paket terlarang; 14 pengujian PHP, TypeScript/build serta audit lulus. Proses SSR lokal memakai porta khusus 13715; penjadwal rutin belum dipasang.
- TASK-002 sudah dikirim melalui a0f6a00 sebelum TASK-003 dimulai. TASK-003 kemudian dikomit/dikirim melalui f491884 sesuai instruksi pengguna sebelum TASK-004; tidak mengubah versi manifest atau kontrak dibekukan.

## Pemasangan awal dan pemusatan dokumentasi — 9 Desember 2026

- Memasang Laravel Framework 13.45.0 dengan PHP 8.4.16 untuk langkah awal VS-001, tanpa migrasi atau pemasangan Node. Menambahkan halaman awal berbahasa Indonesia dan pemeriksaan PHP.
- Memusatkan dokumentasi, alur kerja, templat, skrip validator, dan catatan implementasi di `docsNusacore` sesuai instruksi pengguna. Akar proyek menyimpan penunjuk singkat AGENTS/README; manifest mesin tetap di akar.
- Memperbarui rujukan dan catatan status tanpa mengubah kontrak, nomor ID, atau keputusan yang masih berupa usulan. VS-001 tetap belum selesai.

## Pemeliharaan v1.0.2 — 8 Desember 2026

- Memulihkan pengenal izin, struktur tabel/pengaturan, skema dan rincian CT, perilaku 15 komponen UI, pintasan aman, serta pilihan baris gagal dari versi sebelumnya.
- Memulihkan pemetaan penanggung jawab/CT/VS dan bukti NFR; syarat penghapusan log kritis tetap memerlukan persetujuan terpisah.
- Mengembalikan sasaran kinerja dan pertanyaan penerbitan token/cadangan sebagai usulan atau keputusan tertunda.
- Menyeragamkan bahasa narasi, templat, pesan skrip, deskripsi OpenAPI, serta diagram; pemeriksaan rencana pada diagram berada setelah persetujuan.
- Mempertahankan seluruh ID, 15 komponen, 11 aksen, dan 20 operasi API. Tidak memasang dependensi atau mengimplementasikan aplikasi.
- Menghapus dua folder dokumentasi lama setelah salinan pemulihan terverifikasi, sesuai persetujuan pengguna. Versi aktif menjadi acuan tunggal.
- Mencatat rencana, persetujuan, bukti, dan laporan pada `implementation/tasks/TASK-001/`.

## [1.0.2] — 28 November 2026
- Amendemen A03: penyelarasan bahasa Indonesia baku pada dokumentasi dan instruksi Codex.
- Tidak mengubah 130 BR, 28 NFR, 27 CT, 28 ADR, 16 VS, ataupun 15 komponen UI.

## [1.0.1] — 28 November 2026
- Amendemen A02: perintah pemasangan, diagnostik, fondasi media, penanda fitur, dan kebijakan peningkatan versi.
- BR-106–130, NFR-021–028, CT-023–027, ADR-024–028.

## [1.0.0] — 28 November 2026
- Rilis awal Master Blueprint mengikuti standar PIMS.
