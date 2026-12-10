# PLAN — Panduan dan Linimasa

Task ID: TASK-012
Vertical Slice: VS-008
Status: DISETUJUI MELALUI INSTRUKSI PENGGUNA
Versi: 1, 10 Desember 2026 (Asia/Jakarta).

## Cakupan dan acuan

Pengguna meminta “ok, lanjutkan ke task 12 bro” sesudah pengiriman TASK-011. Satu VS aktif: VS-008, NC-UI-008/009; BR-094/095, BR-065–067/069 sebagai aturan audit pendukung, NFR-001/003/006–009/015, ADR-002/004/007/012/014/017/021–023, A02/A03. CT-013 hanya representasi/cakupan baca terbatas pada dasbor, bukan seluruh ruang kerja audit VS-013 atau API baru. Matriks otorisasi tetap memerlukan system.audit.view untuk membaca kejadian audit.

## Hasil operasional

1. Panduan empat ruang kerja yang tersedia: beranda, profil, notifikasi, token. Registri berdasarkan komponen halaman, bukan judul terjemahan; langkah, contoh dan petunjuk disaring sesuai izin terkini. Pemicu mengambang, ? dan palet yang sudah ada tetap; pintasan panduan bersumber dari registri perintah yang sama dengan kepala halaman. Sediakan gambar nyata tiap konteks, keterangan/teks alternatif dan pemulihan saat gambar gagal. Gambar berasal dari akun demo lokal tanpa rahasia; beri penjelasan bahwa ilustrasi contoh, bukan data langsung. Tidak menampilkan layar token yang baru diterbitkan.
2. NusaActivityTimeline bersama dipakai di dasbor. Server mengambil paling banyak sepuluh kejadian audit terbaru yang melibatkan aktor masuk sebagai aktor asli atau efektif, hanya jenis kejadian yang didaftarkan. Policy/Gate memerlukan akun aktif/tidak terhapus dan system.audit.view. Tanpa izin tidak mengambil/mengirim baris audit. Tampilkan waktu WIB, label kejadian, sumber Web/API/CLI, nama aktor asli/efektif yang aman, perubahan dalam daftar izin dan penanda sesi impersonasi jika memang tercatat. Tidak menampilkan JSON mentah, surel/IP/agen pengguna, alasan bebas, ID sesi, kata sandi/token/hash atau snapshot atribut sembarang. Tidak mengarang kejadian/sesi impersonasi.
3. Keadaan memuat, kosong, gagal/coba lagi dan tanpa akses. Muat ulang melalui respons parsial Inertia pada rute dashboard yang ada; tidak membuat endpoint JSON/REST internal, halaman log organisasi, penyaring audit penuh atau retensi. Izin terbaru juga menyembunyikan data lama pada UI setelah hak dicabut. Data/relasi aktor terhapus mempunyai keterangan pengganti tanpa menghapus audit.
4. Daftarkan izin system.audit.view dari kode manifest AuditLog dan pengisi izin idempoten untuk peran super-admin. Untuk demonstrasi lokal, pengisi ActivityDemoSeeder terpisah memberikan izin itu pada peran pengguna-demo yang telah diverifikasi; hanya local/testing, bukan produksi. Tidak membuat audit palsu, akun baru, mengubah kredensial/preferensi/baca notifikasi atau memberikan izin otomatis pada akun biasa. Seeder diuji dua kali dan menjaga data lama. Cakupan query tetap aktivitas akun sendiri meskipun izin dimiliki; perluasan log organisasi tetap VS-013.

## Berkas, risiko dan pemulihan

AuditLog Application/Queries/representasi/Policy/Provider dan manifest, ShellController/UiAuthorization sebagai integrasi, seeder izin/demo/DatabaseSeeder, komponen panduan/linimasa/Support dan tipe aktivitas, Dashboard, WorkspaceTools, CSS terkait; aset gambar publik yang aman karena dipakai aplikasi, dokumentasi/bukti di docsNusacore. Tidak ada migrasi/dependensi/rute API baru. Aset panduan bukan pengelola media atau unggahan pengguna.

Batas kepercayaan: isi audit/identitas/payload historis tidak otomatis aman untuk dikirim ke browser; pilih atribut/jenis/rentang nilai secara tegas dan larang kejadian asing. Nama aktor menjadi teks biasa React, bukan HTML. Gunakan kueri terbatas dengan relasi aktor sekaligus, jangan satu kueri per baris. Penyembunyian UI bukan izin server. Dua aktor berbeda dibuktikan dengan perlengkapan testing transaksional, bukan klaim fitur impersonasi VS-014 sudah tersedia. Pemulihan kode selektif; izin baru dapat dicabut dari peran demo bila diperlukan tanpa menghapus audit atau hak lain.

Pertahankan TASK-009/010/011, privasi riwayat/logout, preferensi langsung tanpa progress/toast, sebelas aksen Inggris, Fortify/CSRF/Sanctum/Policy. Tidak menjalankan rotasi, reset DB/APP_KEY, migrate:fresh, penghapusan log, commit/push otomatis atau VS-009. Proses SSR hanya NusaCore port 13715 setelah verifikasi pemilik; 13714 tidak disentuh.

## Bukti yang direncanakan

Tes merah PHP untuk penolakan hak dan representasi aman; pengujian transaksional mencakup pengguna asing, aktif/nonaktif/terhapus, dua aktor, jenis kejadian, perubahan berbahaya/format tidak sah, pembatasan urutan dan izin dicabut pada respons parsial. Seeder idempoten/penolakan produksi; snapshot jumlah/hash data terlindung, bukan isi rahasia. Node untuk aturan panduan dan SSR linimasa (dua aktor/keadaan/teks aman). TypeScript/build klien+SSR dan Pint bagian terkait.

Browser nyata: panduan empat konteks/gambar/caption/izin/pintasan, fokus/Escape/palet, linimasa nyata/reload/offline-coba lagi, tema terang/gelap/320 piksel dan konsol/hidrasi/SSR. Koneksi plugin tidak memiliki browser terhubung; gunakan helper Chrome lokal terisolasi yang sudah tersedia. Ambil gambar aman, periksa secara visual dan simpan bukti gagal secara jujur. Pertahankan tes lama yang tidak terdampak. REPORT/check-report, STATUS/NEXT_TASK/SESSION_HANDOFF/TASK_INDEX dan panduan pengembang diperbarui setelah selesai.
