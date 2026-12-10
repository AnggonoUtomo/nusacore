# PLAN — Keamanan Riwayat dan Ikon Ruang Kerja

## Kelanjutan yang disetujui — rotasi demo lokal

Pada 9 Desember 2026 pengguna menyetujui tindak lanjut sebelum TASK-010. Cakupan tambahan tetap mendukung CT-002/BR-017 dan NFR-003/009: ganti hanya kata sandi demo@nusacore.test dan nilai privat NUSACORE_DEMO_PASSWORD, putus sesi basis data akun itu serta token remember, tanpa perubahan APP_KEY, akun lain, token API, preferensi atau log lama. Catat satu audit kritis tanpa nilai kata sandi/hash. Operasi CLI dibatasi lingkungan local dan basis data nusacore; verifikasi kesesuaian kata sandi lama sebelum mutasi, simpan keadaan awal di memori untuk pemulihan kegagalan, lalu buktikan kata sandi lama ditolak/baru diterima dan sesi lama terputus. Bukti hanya memuat boolean/jumlah. Tidak mengulang tes/build UI yang sumbernya tidak berubah. Selesaikan dan laporkan tindak lanjut ini sebelum memulai VS-006. Rencana versi 1 di bawah adalah rekaman cakupan awal.

Task ID: TASK-009
Vertical Slice: VS-003
Status: DISETUJUI MELALUI INSTRUKSI PENGGUNA
Versi: 1, 9 Desember 2026 (Asia/Jakarta).

## Cakupan dan pemetaan

Revisi satu kerangka bersama VS-003: cegah pemulihan tampilan privat setelah logout dan seragamkan ikon ruang kerja yang berwarna. BR-017/076/077/081/082/084; NFR-001/003/006/007/008/009; CT-002 sebagai kontrak sesi pendukung, NC-UI-004/005/007/015 serta A02/A03. Tidak membuka Infrastruktur Tabel VS-006; kandidat itu bergeser menjadi TASK-010. TASK-008 yang belum dikomit dipertahankan. Persetujuan nyata pada APPROVAL bukan persetujuan agen sendiri.

## Hasil dan berkas

1. Buktikan terpisah bahwa server menolak sesi sesudah logout dan apakah browser memulihkan data/tampilan dari riwayat. Fortify tetap pelaksana logout, invalidasi sesi/regenerasi CSRF/log dipertahankan.
2. Hentikan penyimpanan respons privat dalam cache HTTP. Bersihkan riwayat/prefetch Inertia ketika logout atau mencapai login tanpa autentikasi. HTTPS menggunakan enkripsi riwayat bawaan Inertia; HTTP lokal tidak mendukung crypto.subtle sehingga memakai adaptor History API yang menyimpan data halaman privat hanya dalam peta memori terbatas dan menulis penanda acak tanpa props/draf ke riwayat browser. Peta dikosongkan saat logout/kehilangan identitas/pergantian akun. Penanda yang hilang atau entri privat lama harus meminta halaman segar dari server, dengan isi ditutup selama validasi. Kembali/Maju selama sesi yang sama tetap berfungsi dan memulihkan draf nonrahasia.
3. Lindungi pemulihan cache dokumen (bfcache): tutup tampilan sebelum pagehide dan validasi ulang ke server pada pageshow yang dipulihkan. Siarkan logout ke tab lain melalui BroadcastChannel tanpa mengirim identitas/rahasia; tab privat lain menutup isi dan kembali ke login. Tidak menyimpan token/sesi pada localStorage atau membuat API pemeriksaan sesi baru.
4. Ikon berwarna melalui satu pembungkus internal/registri bersama: navigasi desktop/terlipat/seluler, kepala ruang kerja, kartu dasbor, pintasan akses, menu akun dan palet. Biru dasbor, ungu profil, jingga notifikasi, hijau integrasi/keamanan dengan warna terang/gelap berkontras. Warna ikon menjadi identitas ruang kerja; tombol/aksi tetap mengikuti aksen, lencana status tetap semantik. Tidak menambah komponen beku ke-16 atau mengganti rute/izin.

Berkas: HandleInertiaRequests/SecurityHeaders, respons logout Identity, resources/js/{app,Support,Components,Layouts,Pages}, CSS bersama, tes dan docsNusacore. Tanpa dependensi/migrasi/seed, perubahan API, aktivasi 2FA, rotasi kredensial, penghapusan log atau commit/push. Pengujian tidak membuat ulang kata sandi demo.

## Risiko dan bukti

Tulis pengujian merah PHP untuk header/clearHistory/CSRF dan penolakan sesi lama; unit Node untuk penyamaran state/pemulihan/pengosongan/batas memori tanpa data privat persisten. Browser nyata terisolasi: reproduksi lama, masuk/beberapa halaman/logout/Back/Maju/muat ulang, tab kedua, riwayat lama, draf saat masih masuk, tidak ada tampilan privat sesudah keluar; tanpa membaca/cetak kuki/rahasia atau body permintaan. Uji ikon semua ruang kerja/palet/navigasi terlipat/seluler, terang/gelap dan kontras. TypeScript/build/SSR dan Pint bagian PHP berubah; pertahankan bukti media/formulir/backend lain yang masih berlaku. check-plan sebelum kode, check-report/laporan/STATUS/NEXT_TASK/SESSION_HANDOFF/TASK_INDEX setelah bukti aktual.

Adaptor memori tidak menghapus URL dari daftar riwayat dan bukan pengganti otorisasi server; data privat tidak boleh berada pada props penanda. Enkripsi native memerlukan HTTPS/lingkungan aman. Cache lama sebelum pembaruan tidak boleh dipercaya. Batasi peta agar penggunaan memori tidak terus bertambah; entri terbuang kembali ke server. Saat SSR, tidak mengakses window/document. Proses 13715 hanya dihentikan setelah command line pemilik diverifikasi; 13714 tidak disentuh. Tidak reset DB/APP_KEY/kredensial/log.

## Acuan

[Enkripsi riwayat Inertia](https://laravel.com/inertia/docs/history-encryption), sumber/types Inertia 3.11/Fortify 1.45 terpasang, kontrak kerangka dan CT-002. Dokumentasi resmi menyatakan rotasi kunci hanya melindungi entri terenkripsi dan crypto.subtle memerlukan lingkungan aman; jangan menganggap clearHistory saja menyelesaikan HTTP lokal.
