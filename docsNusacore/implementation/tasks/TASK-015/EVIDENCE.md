# Bukti revisi halaman pengguna dan istilah

## Verifikasi terarah

- RED.txt: dua tes baru gagal sebelum perubahan. Rute create belum ada (404) dan query konteks daftar masuk ke atribut mutasi sehingga ditolak. Sesudah revisi, pengendali memisahkan badan/berkas dari query konteks.
- TESTS.txt: tujuh tes/100 asersi lulus: dua tes halaman baru (create/show/edit, izin langsung, akun terhapus, props minimum, tautan lokal, query kembali, redirect dan validasi Email), satu penyesuaian tes detail lama, Web CRUD/versi/audit, label kegagalan login, CLI pemasangan dengan label Email yang ditirukan, serta rute Ziggy formulir/profil.
- MULTIPART.txt: satu regresi unggahan profil/privasi/rollback14 asersi lulus karena cara mengambil input Web berubah. Tidak mengulang seluruh suite gambar/API/Fortify/tabel yang sumber perilakunya tidak berubah.
- NODE.txt: lima tes panduan/linimasa dan crop/validasi masukan gambar lulus. TYPECHECK.txt mencatat pemeriksaan TypeScript exit0 tanpa kesalahan. BUILD.txt satu build klien/SSR lulus; Pint pada PHP berubah lulus. Tidak ada pengulangan build atau rangkaian hijau.
- SSR13715 dimuat ulang setelah command line absolut diverifikasi milik NusaCore; inertia:check-ssr lulus dan metadata privat/RUNTIME_FINAL diperbarui. Port13714 dan pekerja ekspor tidak disentuh.

## Browser nyata

Mockup menu User Management dibuka melalui Chrome DevTools sebelum kode. Pengguna secara langsung mengesampingkan variasi popup rujukan untuk tambah/lihat/edit, sehingga ketiganya menggunakan halaman.

1. Daftar menampilkan Tambah pengguna sebagai tautan users.create, nama/Lihat menuju users.show dan Edit menuju users.edit. Sidebar/pintasan memakai Role & permission, kepala kolom/pencarian memakai Email. Tidak ada popup CRUD pengguna pada halaman.
2. Tautan Tambah pengguna membuka /system/users/create. Halaman memiliki jejak navigasi, Kembali, nama/email/kata sandi awal/status/avatar, Simpan/Batal. DOM: nol dialog, form method post, fieldset sudah aktif setelah hidrasi. Snapshot yang diambil terlalu cepat setelah klik sempat masih menampilkan daftar; pengamatan akhir menunggu halaman, bukan dianggap kegagalan produk.
3. Kirim formulir kosong mempertahankan halaman dan memunculkan pesan Indonesia. Fokus berpindah ke user-name; name/email/password ditandai tidak sah. Tidak membuat akun baru.
4. Isi nama draf lalu Batal membuka konfirmasi. Membatalkan konfirmasi mempertahankan nama dan kontrol tetap aktif. Menerima konfirmasi berikutnya kembali ke daftar. Tidak menyimpan nama draf atau kata sandi ke basis data.
5. Detail Alya Putri contoh nonaktif tampil sebagai halaman dua bagian dengan Email, status, metadata dan pengelolaan akses. E menavigasi halaman edit. Nama diubah sementara menjadi Alya Putri Evaluasi dan disimpan; respons menuju detail dengan nama aktual. Edit berikutnya mengembalikan Alya Putri. Query search=Alya dan filters[status]=inactive dipertahankan sepanjang alur.
6. FIXTURE_BEFORE/AFTER memastikan identitas/status/kredensial contoh kembali sama (identity_restored true); tetap nonaktif tanpa peran. Hanya updated_at/version dan dua audit mutasi yang berubah. Tidak menyentuh akun/media lain.
7. Detail pada320/768/1024/1440: lebar dokumen316/753/1009/1440, nol dialog. Formulir edit pada ukuran sama:310/753/1009/1425, nol dialog. Tidak ada luapan halaman; screenshot detail-320.png dan form-320.png ditinjau, tombol Simpan/Batal dapat dijangkau.
8. Profil memperlihatkan Email dan tidak memuat istilah surel pada teks utama. Halaman AccessControl menampilkan judul dan nama tab Role & permission. Gambar panduan daftar/detail/formulir/profil/role diperbarui dari tampilan nyata.
9. Pintasan ? pada formulir membuka panduan baru dengan gambar pengguna-form.png yang benar-benar dimuat (naturalWidth1425). Setelah pemeriksaan, browser dikembalikan ke /system/users tanpa dialog. Konsol akhir tidak mempunyai galat/peringatan.

## Data, tinjauan dan batas bukti

DATA_BEFORE/AFTER:9 migrasi/15 pengguna/4 peran/19 izin/26 notifikasi/1 media/1 preferensi tetap, token/view/jobs/failed0. Audit44 menjadi46 karena dua perubahan nama yang dipulihkan; login116 tetap. Konfigurasi privat, identitas/kredensial demo, preferensi, notifikasi serta prefix log lama memiliki digest sama. Basis data testing kosong setelah transaksi. Tidak ada migrasi/dependensi/seed/reset/rotasi/penghapusan data atau log.

Diff ditinjau dengan code-review-and-quality: rute create/edit ditambahkan sebelum parameter ULID, view/create/update diperiksa server, props detail/formulir tidak memuat tabel/password, konteks kembali hanya delapan kunci ke rute lokal, badan mutasi tetap ditolak bila mempunyai atribut terlarang. Formulir halaman dan profil berbagi UserEditor/crop/Spatie yang sama. TypeScript/build/hidrasi/guard/fokus lulus; tidak ada masalah penghalang pada revisi yang diminta. Bahasa Email dan nama menu dicatat sebagai instruksi pengguna pada A03; halaman pengguna menggantikan popup pada A05.

Pemeriksaan awal check-plan sempat menolak nama dua kolom metadata persetujuan; keduanya diperbaiki dan check-plan lulus sebelum perubahan aplikasi. Percobaan patch yang tidak cocok tidak diterapkan, lalu penyuntingan dilakukan pada sumber aktual. Tidak mengklaim semua jalur aplikasi diuji ulang, persaingan transaksi/p95/operasi produksi atau perluasan API VS-010 selesai. Laporan tugas ini hanya revisi VS-009 dan label editorial terkait.
