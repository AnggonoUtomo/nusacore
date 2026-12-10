# PLAN — Otorisasi UI

Task ID: TASK-011
Vertical Slice: VS-007
Status: DISETUJUI MELALUI INSTRUKSI PENGGUNA
Versi: 1, 10 Desember 2026 (Asia/Jakarta).

## Cakupan dan acuan

Instruksi kelanjutan pengguna mengacu pada kandidat TASK-011 di NEXT_TASK setelah TASK-009/010 selesai. Tepat satu VS aktif: penjaga tampilan NC-UI-006 dan penyempurnaan NC-UI-007, dengan NC-UI-004 untuk petunjuk pintasan. Pemetaan BR-026/082/084/085, NFR-001/003/006–009/019, ADR-001/002/007/014/017/021–023, A02/A03. CT-001/002 dipertahankan; CT-017/019/020/021 dan kontrak token menjadi konsumen otorisasi yang telah tersedia, bukan perluasan perintah bisnis.

## Hasil yang diselesaikan

1. Izin efektif aktor aktif dikirim sebagai daftar kunci terdaftar melalui Gate, bukan pemeriksaan nama peran atau seluruh isi model izin. Props auth selalu disegarkan, termasuk respons parsial Inertia. Penjaga NusaPermissionGuard mendukung permission, anyOf, allOf dan pengganti tampilan. Bila beberapa aturan disediakan semuanya harus terpenuhi; daftar kosong eksplisit ditolak. Tamu ditolak. Penjaga bukan batas keamanan server.
2. Terapkan pada menu akun/navigasi, tindakan token serta kapabilitas tabel notifikasi. Aturan Policy dan kepemilikan tetap diperiksa server. Pencabutan hak terlihat pada respons berikutnya, termasuk respons parsial. Tidak menambah hak demo, memodifikasi peran lokal atau mengubah autentikasi Fortify.
3. Registri perintah bersama menyaring konteks, izin dan ketersediaan tindakan. Palet mendukung pencarian, ikon berwarna, papan ketik/daftar pilihan, keadaan kosong dan fokus. Pintasan serta petunjuk kepala halaman berasal dari registri yang sama. Ctrl+K, / dan ? tetap tersedia saat aman; G lalu D ke beranda, N pada halaman token bila pembuatan diizinkan. E dan G lalu U hanya diaktifkan kelak jika tindakan ubah/daftar pengguna nyata tersedia. Tidak membuat CRUD pengguna hanya untuk mengaktifkan pintasan.
4. Tolak penanganan pintasan di kolom masukan/editor, komposisi, pengulangan tombol, dialog/menu serta kombinasi peramban Ctrl+N/Ctrl+E. Urutan tombol memiliki batas waktu dan dibatalkan saat konteks/fokus berubah. Eksekusi membaca registri terbaru sehingga hak yang dicabut tidak tertinggal pada penangan lama. Perintah tidak tersedia disembunyikan; tab/fokus tidak jatuh pada tindakan tersembunyi.
5. Status modul/fitur mengikuti rute dan navigasi yang sudah diaktifkan server. Fitur/pengelola modul penuh tetap VS-011/015; jangan menambahkan sakelar semu yang tidak diperiksa server. Panduan/linimasa lengkap tetap VS-008, palet hanya membuka panduan awal yang tersedia.

## Berkas, migrasi dan batas

Core/ApplicationShell kueri otorisasi/ShellState dan HandleInertiaRequests; komponen penjaga/palet/kepala/WorkspaceTools, registri/pintasan pada Support serta tipe UI, ApplicationLayout dan halaman token/notifikasi sebagai konsumen, CSS terkait jika perlu. Pengujian PHP/Node, bukti browser dan dokumen di direktori ini. Tidak ada migrasi, dependensi, titik akhir API atau pengisi data baru. Izin yang ada tetap bersumber dari manifest Identity dan TableRegistry; tidak mengubah struktur kontrak yang dibekukan.

Pertahankan seluruh perubahan TASK-009/010 yang belum dikomit; simpan hash awal agar perubahan lintas tugas dapat ditinjau. Jangan merotasi kata sandi lagi, mereset basis data/APP_KEY/preferensi/status baca, menghapus log, memasang paket terlarang, atau commit/push otomatis. SSR NusaCore 13715; port 13714 milik proyek lain tidak disentuh. Pemulihan kode selektif hanya perubahan TASK-011 berdasarkan snapshot awal.

## Risiko dan bukti terarah

Batas kepercayaan: props dan UI dapat dimanipulasi; Policy/Gate tetap menolak URL/mutasi langsung. Hindari bocornya daftar izin lain, cache peran lama, pengambilan pintasan peramban dan akses document saat SSR. Uji merah dahulu untuk pembaruan izin parsial dan kombinasi aturan. Uji PHP akun tamu/aktif/nonaktif, kunci terdaftar, pencabutan izin dan penolakan operasi langsung. Node menguji kombinasi aturan, konteks, benturan dan urutan pintasan serta SSR penjaga/palet. TypeScript/build klien+SSR dan Pint hanya cakupan berubah.

Periksa browser nyata: navigasi/palet, pencarian/Arrow/Enter/Escape/fokus, N dan G→D, masukan/dialog/pintasan peramban, terang/gelap/320 piksel serta konsol/hidrasi. Koneksi peramban plugin saat awal tidak tersedia; gunakan pemeriksaan Chrome lokal terisolasi yang sudah ada bila tetap tidak tersambung. Uji izin melalui basis data testing transaksional, bukan mencabut hak pengguna lokal. Pertahankan bukti TASK-009/010 yang tidak terdampak; tidak mengulang pengujian tabel/ekspor/rotasi tanpa perubahan terkait. REPORT mencatat hasil aktual dan batasnya, check-report serta STATUS/NEXT_TASK/SESSION_HANDOFF/TASK_INDEX diperbarui.
