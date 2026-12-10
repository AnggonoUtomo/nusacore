# Amendemen A05 — Popup Pengguna dan Pengolahan Gambar

Status: DISETUJUI PENGGUNA melalui instruksi berikut pada 10 Desember 2026.

> bro, tambah, lihat dan edit jadikan popup bukan sheet. kemudian upload avatar tambahkan image crop, review dan gambar yang dikompres saat simpan (implementasikan juga hal itu jika ada mosul yang memiliki upload gambar).

## Revisi yang berlaku — halaman pengguna, 10 Desember 2026

Instruksi pengguna terbaru: “url http://nusacore.test/system/users diatur jangan gunakan popup, gunakan halaman biasa saja untuk tambah, lihat dan editnya”. Tambah/lihat/edit pengguna kini memakai halaman biasa melalui users.create/show/edit. Instruksi ini menggantikan keputusan popup khusus tiga alur pengguna di bawah. Edit profil tetap popup; crop/pratinjau/kompresi/privasi gambar, konfirmasi hapus/pulih dan aturan data tidak berubah. Bukti [TASK-015](../../implementation/tasks/TASK-015/APPROVAL.md). Tidak membuka API/kemampuan baru atau mengizinkan pengiriman otomatis.

## Keputusan awal dan pengolahan gambar yang dipertahankan

NC-UI-002 tetap NusaFormSheet dengan varian dialog popup aditif. Tambah/lihat/edit pengguna dan edit profil memakai popup tengah; kontrak fokus/draf/validasi tetap dan tidak menambah pengenal komponen ke-16. Bagian unggahan gambar bersama menyediakan crop/pratinjau di klien dan kompresi saat simpan. Berlaku pada seluruh konsumen unggahan gambar yang tersedia/ditambahkan kelak, tidak hanya satu formulir.

CT-025/Fondasi Media mempertahankan lima operasi dan tipe MediaData/otorisasi/transaksi/cakram privat. Masukan tetap JPEG/PNG/WebP <=2 MiB/4096 piksel. Unggahan baru/pengganti disandikan ulang menjadi WebP kualitas 80, maksimal 512 piksel tanpa pembesaran, dengan transparansi; metadata hasil menyebut MIME/ukuran aktual image/webp. Browser memangkas potongan pilihan sebelum pengiriman, dan server tetap memvalidasi serta memproses setiap masukan. Berkas sementara dibersihkan; gambar lama tidak dikonversi massal. Pengkodean ulang mengganti perilaku menyimpan byte/metadata sumber asli; bukan layanan media generik atau antivirus.

Tidak ada dependensi/migrasi, API media baru, registrasi publik, atau perubahan kemampuan token. A04 tetap menunggu keputusan tersendiri. Implementasi dan bukti berada pada addendum revisi 2 TASK-013; persetujuan ini tidak berarti VS-009/API telah selesai dan tidak mengizinkan commit/push otomatis.
