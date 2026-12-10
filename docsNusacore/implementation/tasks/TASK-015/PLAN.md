# PLAN — Revisi alur pengguna untuk evaluasi pemula

Task ID: TASK-015
Vertical Slice: VS-009
Status: APPROVED

Revisi terarah VS-009 yang sudah ada, bukan memulai VS baru. Instruksi pengguna 10 Desember 2026 secara langsung meminta tambah/lihat/edit pada /system/users menjadi halaman biasa, istilah surel menjadi email, dan nama menu Peran dan izin menjadi Role & permission. Label menu AccessControl merupakan perubahan editorial pendukung, tanpa perilaku/izin/API baru. Instruksi ini mengesampingkan preferensi popup A05 khusus pengguna; edit profil dan pengolahan gambar tetap.

Pemetaan BR-018–020/025/028–040/094/095, NFR-001–009/011–015, CT-003/004/005/017/019/020/022/025, VS-009, A03/A05 dan komponen formulir/panduan/otorisasi. Tidak ada migrasi, dependensi, seed/reset atau perluasan API/token. API VS-010 tetap ditunda.

## Perubahan

GET users.create dan users.edit terotorisasi; users.show merender halaman detail, users.index hanya daftar. Tambah/edit memakai bidang dan jalur pengolahan avatar yang sama dengan UserEditor, dengan pembungkus formulir halaman dan navigasi kembali yang jelas. Profil mempertahankan dialog. Tautan tabel/N/E/perintah, halaman detail, penugasan peran, pratinjau dan panduan mengikuti URL baru. Konteks daftar disalin hanya dari kunci pencarian/filter/urut/halaman/kolom/view, ke rute bernama lokal, bukan URL kembali bebas. Simpan berhasil menuju detail; kegagalan mempertahankan isian. Formulir halaman tetap POST, fieldset SSR terkunci sampai hidrasi, password/file hanya memori, fokus galat serta guard perubahan tetap.

Surel menjadi Email/email pada label/pesan pengguna/validasi/CLI, termasuk login/profil/tabel/linimasa/panduan. Nama Role & permission sama persis pada sidebar/judul/palet/panduan/pratinjau menu. Kunci teknis/perizinan/kontrak tetap; dokumentasi aktif dan A03/A05 mencatat keputusan terbaru tanpa menulis ulang bukti historis.

Berkas: controller/rute UserManagement; UserEditor/Index/UserActions dan halaman Form/Show menggantikan UserDetailsPopup; label sumber app/resources/lang; panduan/CSS formulir; tes terarah dan dokumentasi. Risiko: jalan masuk tanpa izin, urutan rute create/edit tertelan ULID, data privat ikut props, draf/berkas/password tertinggal, konteks kembali hilang, avatar rusak akibat pemindahan wadah. Aksi domain/Spatie/Policy/Fortify tidak dirombak.

## Verifikasi dan batas selesai

Tes merah rute halaman sebelum kode. Lalu hanya pengujian halaman baru/otorisasi/redirect/konteks/privasi props, Web CRUD dan label login/CLI yang terdampak, satu pemeriksaan tipe/build klien-SSR setelah kode final, Pint berkas PHP berubah. Browser daftar→tambah→detail→edit, navigasi/batal/guard/validasi/320 dan konsol serta label menu/email. Bukti media/crop/API yang masih berlaku dipertahankan; tidak menjalankan suite penuh atau membuat akun/merotasi data sebagai ritual. Jika membutuhkan tulis browser, gunakan akun contoh nonaktif sendiri dan pulihkan identitas; jangan menghapus akun/data/log yang sudah ada.

SSR hanya13715 setelah pemilik diverifikasi;13714/pekerja ekspor tidak disentuh. Selesai saat alur halaman bisa dipakai untuk evaluasi pemula, bukti terdampak lulus, laporan/check-report/status/serah terima diperbarui. Commit/push tidak termasuk instruksi saat ini.
