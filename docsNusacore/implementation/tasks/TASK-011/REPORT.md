# REPORT — Otorisasi UI

Task ID: TASK-011
Vertical Slice: VS-007
Status: COMPLETE

Perintah pengujian dan hasil aktual: empat tes PHP/32 asersi dan empat Node lulus; TypeScript/Pint/build akhir klien 954 ms/SSR 471 ms lulus. Chrome lengkap 25 pemeriksaan, penutup final sembilan, tiga PNG ditinjau; SSR fisik dan proses lokal diverifikasi. Rincian perintah, kegagalan dan batas bukti pada [EVIDENCE](EVIDENCE.md).

Gerbang penerimaan G01–G09: G01 batas modul/Ziggy/Inertia langsung tetap; G02 tanpa migrasi/data baru dan sembilan migrasi tetap; G03 Gate/izin terkini, penjaga dan uji penolakan langsung lulus; G04 registri/perintah nyata serta kontrak bisnis terdahulu dipertahankan; G05 palet/fokus/papan ketik/terang/gelap/320 piksel lulus; G06 TypeScript/build/HTML SSR/hidrasi tanpa galat lulus; G07 log/audit tidak dihapus dan rahasia tidak dicetak; G08 PLAN/persetujuan nyata/pemeriksaan/dokumentasi tersedia; G09 tidak ada API baru, tetap empat operasi Identity. Bukti lama yang tidak terdampak dipertahankan; ini bukan penerimaan semua fitur masa depan atau kesiapan produksi.

## Hasil

BR-026/082/084/085 dan NFR-001/003/006–009 dipenuhi dalam cakupan VS-007; NC-UI-006/007 dan petunjuk NC-UI-004 tersedia. Auth selalu memuat izin Gate terdaftar, termasuk respons parsial. NusaPermissionGuard mendukung permission/anyOf/allOf/pengganti tampilan, kombinasi DAN dan penolakan daftar kosong. Menu/navigasi/token/tindakan tabel mengikuti izin terbaru, dengan otorisasi server tetap.

Registri memadukan navigasi, perintah halaman dan panduan awal, menyaring izin/konteks/ketersediaan dan menyatukan petunjuk pintasan. Ctrl+K, /, ?, N pada token berizin dan G→D bekerja; E/G→U menunggu tindakan nyata. Pengulangan/komposisi/masukan/editor/dialog/menu dan kombinasi peramban dilindungi. Palet berikon menyediakan pencarian/daftar pilihan/Arrow/Enter/Escape/fokus serta keadaan tanpa hasil. Masalah fokus pencarian ditemukan dan diperbaiki melalui eksekusi sesudah pelepasan jebakan fokus.

## Perubahan dan dampak

Core/ApplicationShell UiAuthorization/ShellState serta middleware props; NusaPermissionGuard/WorkspaceCommandsProvider, Support/Permissions/WorkspaceCommands, NusaCommandPalette/PageHeader/WorkspaceTools/Icon, tipe UI, layout dan halaman token/notifikasi; CSS untuk ikon pencarian/petunjuk palet. NusaDataTable menutup dialog dan membersihkan pilihan ketika izin massal hilang. Backend tabel/tampilan/ekspor dan rute/Policy tidak diubah pada TASK-011. [Panduan penggunaan](../../UI_AUTHORIZATION.md) menjelaskan batas dan pola perluasan.

Tidak menambah dependensi, migrasi, seed, rute/API, izin baru atau hak akun lokal. Fortify/2FA, registri fitur/modul lengkap, CRUD pengguna dan panduan/linimasa lengkap tidak diperluas. Hasil TASK-009/010 yang belum dikomit dipertahankan. Pemulihan kode selektif harus mengacu WORKTREE_BEFORE, bukan menghapus seluruh perubahan kerja; tidak ada rollback basis data yang diperlukan.

## Batas bukti dan keadaan akhir

Browser pencabutan hak adalah simulasi props pada respons nyata; DB lokal tidak dicabut. Uji server memakai testing transaksional. Empat tes PHP memiliki 32 asersi, bukan klaim seluruh suite dijalankan ulang. Bukti browser awal yang gagal karena helper/fokus tetap disimpan dan ditutup secara terarah. Perubahan akhir hanya menyentuh eksekusi/fokus palet dan kepemilikan perintah pencarian; bukti tampilan/izin/pintasan lain tetap berlaku.

Snapshot akhir: sembilan migrasi, user 1/peran 2/izin 5/notifikasi 26, token/media/view/jobs/failed_jobs 0, audit 22/login 100; testing kosong. Tema akhir light/default/tidak terlipat, bukan pengembalian paksa data ke snapshot lama. Rotasi demo tidak diulang, log historis dipertahankan. SSR NusaCore 13715 dan pekerja ekspor dipulihkan sesudah interupsi dengan pemeriksaan pemilik; layanan OS produksi, TLS/cadangan dan target p95 tetap belum dibuktikan.

Commit/push: belum dilakukan; instruksi kelanjutan mengizinkan implementasi VS-007, tanpa izin pengiriman baru. HEAD terakhir 187f00c. Kandidat berikutnya TASK-012/VS-008 Panduan/Linimasa, belum dimulai/disetujui. Tidak ada sisa implementasi TASK-009/010/011.

## Addendum pengiriman — 10 Desember 2026

Pengguna menginstruksikan “commit/push dulu bro” setelah TASK-011 selesai. Tindak lanjut rotasi TASK-009 dikomit melalui `10c8ae51fa3c3dbe3075010f959268309a3ffa98`; hasil tabel dan otorisasi UI TASK-010/011 melalui `e69c8e998099d2465b3f74910faa8cca6479c8e7`. Push origin/main berhasil dari 187f00c ke e69c8e9. Persetujuan tambahan tercatat pada APPROVAL masing-masing. Catatan belum dikirim pada bagian sebelumnya merupakan keadaan historis sebelum instruksi ini.

Pengiriman hanya mencatat hasil yang sudah selesai: tidak mengulang rotasi/migrasi/seed/pengujian aplikasi yang masih berlaku, tidak mengubah data/kredensial/log, dan tidak memulai TASK-012. Isi staging diperiksa tanpa menemukan nilai rahasia atau berkas lokal terlarang; pemeriksaan struktur ketiga laporan dan Git diff lulus.
