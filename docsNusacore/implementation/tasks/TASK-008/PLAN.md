# PLAN — Formulir

Status: DISETUJUI MELALUI INSTRUKSI PENGGUNA
Task ID: TASK-008
Vertical Slice: VS-005
Versi: 1, 9 Desember 2026 (Asia/Jakarta).

## Tujuan dan pemetaan

Selesaikan tepat VS-005 setelah pengiriman TASK-006/007 melalui 88b22c05ca989a6257a9c8f9bcb7a3336c15068f. Instruksi pengguna tercatat dalam [APPROVAL](APPROVAL.md). BR-086/087; NFR-001/003/006/007/008/009; NC-UI-002/003/010, kontrak komponen, A02/A03 dan G01–G09. CT-001/002 dan kontrak API-AUTH-001 tetap; tidak mengubah aturan penerbitan token.

## Hasil dan berkas

- NusaFormField bersama: label, deskripsi, wajib, galat dan hubungan aria untuk masukan tunggal maupun kelompok kemampuan. Kendali fokus galat pertama dan pesan pengiriman setempat.
- NusaFormSheet terkendali dengan modus buat/ubah, judul/deskripsi, fokus awal/kembali, pengguliran isi, tindakan bawah, menunggu/nonaktif dan konfirmasi penutupan perubahan belum disimpan melalui NusaConfirmDialog yang ada. Escape, latar, Batal dan tombol tutup tunduk pada perlindungan yang sama. Saat pengiriman tidak boleh menutup atau mengirim ganda.
- Penerapan nyata pada formulir token yang sudah mempunyai penyimpanan/otorisasi/audit: tombol Buat token membuka panel, validasi server tetap, galat ditautkan, gagal jaringan mempertahankan masukan, berhasil menutup dan menampilkan rahasia sekali pada halaman. Tidak menyimpan rahasia token dalam draf/riwayat/bukti.
- Pola halaman tetap pada login, memakai NusaFormField dan fokus galat tanpa menyimpan kata sandi dalam riwayat. Pola dialog tetap konfirmasi pencabutan token. Tidak memaksakan semua formulir menjadi panel.
- Perlindungan bersama navigasi Inertia melalui peristiwa before dan konfirmasi peramban sinkron; pengiriman milik formulir diizinkan eksplisit, preferensi asinkron parsial tidak terhalang. Muat ulang/tutup tab memakai beforeunload. Popstate tidak dapat dibatalkan oleh Inertia: data token nonrahasia serta keadaan panel diingat per akun melalui mekanisme riwayat useForm/useRemember yang tersedia (hanya isian nonrahasia; tidak mengaktifkan enkripsi riwayat pada HTTP lokal) agar Kembali/Maju dapat memulihkan draf. Tidak memanipulasi tumpukan riwayat atau menyimpan kata sandi/rahasia token. Uji pemulihan aktual dan jelaskan perilakunya.

Berkas: resources/js/{Components/NusaFormField,Components/NusaFormSheet,Components/NusaConfirmDialog,Hooks/useUnsavedChanges,Pages/Account/Tokens,Pages/Auth/Login}; resources/css/components.css, tes formulir dan docsNusacore. Backend hanya bila temuan validasi nyata memerlukan perbaikan dalam kontrak yang sama.

## Dependensi, data dan pemulihan

Tanpa paket, migrasi, seed atau API baru. Pakai Radix/Inertia/Ziggy terpasang. Wayfinder/Boost tetap dilarang. Tidak mengerjakan User CRUD, profil/avatar tulis VS-009, tabel VS-006, perluasan 2FA atau beberapa VS. Token uji browser dibuat dan dicabut melalui alur resmi; log kritis dipertahankan. Jangan reset DB/APP_KEY/kredensial. Pemulihan sumber selektif terhadap 88b22c0; SSR NusaCore 13715 hanya dihentikan setelah command line pemilik diverifikasi, proyek lain 13714 tidak disentuh.

## Risiko dan bukti yang direncanakan

Uji perilaku bidang SSR/aria dan guard navigasi dengan Node tanpa paket baru. PHP fokus alur token Web, validasi/izin/sekali tampil yang terdampak; bukti Fortify/media/antrean lama dipertahankan. TypeScript/build klien/SSR setelah sumber frontend berubah. Browser nyata: pembandingan panel rujukan, buka/fokus/Tab/Escape/latar/Batal/konfirmasi/draf, galat nama/kemampuan, gagal jaringan/coba lagi, menunggu/pengiriman ganda, sukses/rahasia sekali/pencabutan, navigasi/riwayat, tema terang/gelap dan 320/768/1440 piksel, SSR/hidrasi/konsol. Tidak merekam rahasia. Periksa semua gerbang relevan, check-report dan perbarui STATUS/NEXT_TASK/SESSION_HANDOFF/TASK_INDEX setelah hasil aktual. Hasil TASK-008 tidak otomatis dikirim tanpa instruksi pengiriman berikutnya.

## Sumber resmi

[Peristiwa Inertia](https://inertiajs.com/events), [formulir Inertia](https://inertiajs.com/forms), [Radix Dialog](https://www.radix-ui.com/primitives/docs/components/dialog); cocokkan dengan sumber/types paket terpasang. Popstate bukan peristiwa navigasi yang dapat dibatalkan; pemulihan draf menjadi perlindungan riwayat, bukan klaim dialog pembatalan Kembali/Maju.

## Penyesuaian untuk menutup hambatan aktual

Pengujian browser mendapati 500 sesekali pada pembacaan preferensi/pencabutan token, dengan log MissingAppKey/lingkungan production meskipun .env lokal tetap utuh. Apache lokal memuat PHP melalui mod_php Windows, dan Env Laravel memasang PutenvAdapter yang dinyatakan tidak aman untuk beberapa utas oleh dokumentasi resmi phpdotenv. bootstrap/app.php menonaktifkan adaptor itu hanya pada Windows + apache2handler, sebelum pemuatan lingkungan. CLI/FPM, kunci, kredensial, .env, konfigurasi Apache dan proyek lain tidak diubah. Ini penutupan hambatan runtime pada gerbang VS-005, bukan VS tambahan. Uji bersamaan setelah SSR dipulihkan sudah 18/18 sebelum perbaikan; gejala sesekali tidak dianggap terulang secara deterministik. Sesudah perbaikan verifikasi bersamaan serta bagian browser yang gagal; pertahankan 25 pemeriksaan formulir yang sudah lulus.

Sumber: [phpdotenv Putenv/Getenv](https://github.com/phpdotenv/phpdotenv#putenv-and-getenv), [Laravel Env](https://api.laravel.com/docs/master/Illuminate/Support/Env.html) dan sumber Env terpasang. Risiko tersisa: pengujian terbatas bukan bukti semua kondisi balapan telah dihilangkan.
