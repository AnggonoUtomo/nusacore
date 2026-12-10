# Bukti TASK-014 — Pengendalian Akses Web

Penerimaan Web selesai; VS-010 keseluruhan PARTIAL karena pengguna menunda API. Bukti lama yang masih berlaku dipertahankan, bukan dihitung sebagai pemanggilan ulang yang semuanya hijau.

## Fungsi dan otorisasi

- RED.txt mencatat rute belum tersedia sebelum implementasi. TESTS_INITIAL.txt mencatat kegagalan audit sinkronisasi karena subject_id wajib; aksi diperbaiki memakai subjek registri yang aman.
- TESTS_AFTER_AUDIT_FIX.txt: tujuh dari sepuluh tes lulus. Tiga sisanya terkait regex ULID huruf kecil, guard pengujian setelah permintaan Sanctum (actingAs harus menyebut web), dan tiruan log yang terlalu ketat. Perlengkapan tes diperbaiki; TESTS_FINISH.txt membuktikan tiga tes tersebut lulus (35 asersi). Sepuluh tes unik memiliki bukti lulus; tidak mengulang tujuh tes yang sudah hijau.
- Cakupan sepuluh tes: CRUD/ULID/audit/versi; nama/atribut/guard/izin registri; peran dilindungi/beranggota; pembatasan delegasi; tambah-cabut-ganti peran dan izin Bearer pada permintaan berikutnya; admin aktif terakhir; pratinjau diri/lain/modul/alasan; sinkronisasi dry-run/idempoten/legacy; audit gagal membatalkan transaksi; tabel/tampilan/demo/batas API.
- PREVIEW_RED.txt merekam pratinjau terpadu belum ada sebelum revisi mockup. PREVIEW_TESTS.txt: tiga tes/80 asersi lulus, terdiri dari satu tes baru pratinjau/statistik/privasi pengguna/masukan salah/peran guard lain/otorisasi dan dua tes props/CRUD/tampilan yang terdampak perubahan pengendali. Total sebelas tes fitur baru unik lulus.
- REGRESSIONS.txt: delapan regresi/97 asersi lulus (UiAuthorization, Identity API, Web CRUD pengguna, admin terakhir dan CSV). API tetap sembilan operasi dan delapan kemampuan; rute API peran/izin tidak tersedia.

## Antarmuka dan SSR

- NODE.txt tiga tes panduan/linimasa; NODE_COMMANDS.txt empat tes perintah/otorisasi. NODE_MOCKUP_FINAL.txt delapan tes panduan, linimasa, paginasi, toolbar, pemilihan dan respons lama lulus setelah komposisi daftar diubah.
- TYPECHECK.txt menyimpan kesalahan awal tipe langkah panduan, telah diperbaiki; TYPECHECK_MOCKUP.txt menyimpan showProgress yang tidak didukung komponen Link, telah dihapus. Pemeriksaan tipe terakhir tanpa keluaran kesalahan dan exit 0. TYPECHECK_MOCKUP_FINAL.txt mencatat hasil tersebut; Tee-Object tidak membuat berkas dari keluaran kosong, sehingga catatannya dilengkapi saat pengiriman tanpa mengulang pemeriksaan.
- BUILD_MOCKUP_FINAL.txt: build klien dan SSR akhir lulus. Build sebelumnya diulang hanya setelah sumber berubah (menghapus pintasan ganda dan memperbaiki pending saat navigasi dibatalkan), bukan sebagai ritual penutup. Pint hanya pada PHP yang berubah; terakhir memperbaiki urutan import dan jarak metode.
- SSR 13715 dimuat ulang setelah verifikasi command line absolut milik NusaCore; inertia:check-ssr lulus. RUNTIME_FINAL.json dan metadata privat merekam PID aktual. Port 13714 dan pekerja ekspor tidak disentuh.

## Pengamatan browser nyata melalui Chrome DevTools MCP

Rujukan https://nusacore-ui-review-ino-20261127.affectionatecrest3.chatgpt.site/ benar-benar terbuka di tab pengguna. Menu Roles & Permissions, daftar pilihan peran, matriks, pratinjau serta tombol tambah diperiksa langsung. Tambah Role pada rujukan membuka dialog nama ringkas; baca/ubah izin berada di halaman. Instruksi terbaru pengguna menggantikan rancangan popup detail/edit peran sebelumnya.

Hasil yang diamati:

1. Alur awal membuat peran uji nyata, memilih izin, membatalkan penutupan formulir kotor, membuka detail dan mengubah nama/izin berhasil. Tampilan popup detail/edit itu kemudian diganti mengikuti instruksi terbaru; bukti fungsi backend tetap berlaku, bukan bukti bentuk UI akhir.
2. Halaman akhir memiliki pratinjau di atas, tiga statistik nyata, daftar kiri dan matriks kanan. Kolom Lihat/Buat/Ubah/Hapus serta Lainnya hanya memuat izin yang benar-benar terdaftar. Tidak menciptakan izin modul masa depan dari data simulasi.
3. Matriks peran uji diubah dari tujuh izin menjadi satu izin dan disimpan langsung. Respons halaman menampilkan satu izin, nol anggota, tombol simpan nonaktif dan pratinjau hanya baca. Nama peran uji tetap aman; tidak mengubah peran lain.
4. Penugasan Tambahkan peran pada akun contoh Alya Putri yang nonaktif berhasil; pembukaan ulang memperlihatkan peran uji tercentang. Pratinjau pengguna menampilkan nol akses efektif. Cabut peran berhasil dan helper read-only memastikan akun masih nonaktif/tanpa peran. Peran uji kosong lalu dihapus melalui konfirmasi di halaman; audit tetap tersimpan.
5. Dialog tambah versi akhir hanya mempunyai satu isian nama, fokus awal benar. Pada 320 piksel: x8, lebar304, tinggi432, bagian bawah641 pada tinggi850; batal mengembalikan halaman.
6. Lebar dokumen 309/753/1009/1425 pada viewport 320/768/1024/1440: tidak ada luapan halaman. Pada 320, wadah matriks237 dan isi502 piksel dapat digulir mendatar; kolom ruang kerja271 piksel. Pada 768 satu kolom713; 1024 dua kolom210+457; 1440 dua kolom270,75+812,25. Screenshot roles-320.png diperiksa; gambar panduan akhir public/guides/peran.png berasal dari halaman nyata dan diperiksa.
7. Tombol panduan/pintasan ? membuka langkah baru dan gambar peran. Tidak ada galat/peringatan konsol pada navigasi akhir. Shift+/ dari alat menghasilkan slash dan palet; tombol literal ? benar-benar membuka panduan. Kesalahan pengenal tombol mockup yang sudah hilang dibaca ulang dari snapshot, bukan dianggap kegagalan aplikasi.
8. Pilihan pratinjau Pembaca pengguna berhasil dimuat sementara matriks tetap Operator akun. Memilih super-admin pada daftar hanya mengubah matriks: 19 dari19 checkbox terkunci, tidak ada tombol simpan, pratinjau tetap Pembaca pengguna dan nol popup.
9. Perubahan matriks yang belum disimpan memunculkan konfirmasi saat mengganti pilihan pratinjau. Konfirmasi dibatalkan: aria-busy false, kedua select tidak terkunci, pilihan matriks tetap ada. Centang sementara dikembalikan tanpa menyimpan. Pending sekarang dimulai pada onStart, karena Inertia mengembalikan kendali tanpa onFinish bila event before menolak kunjungan.

Batas pengamatan: tidak mengklaim semua keadaan browser diotomasi atau seluruh persaingan transaksi terbukti. Pencarian/paginasi/tampilan mendapat bukti kueri dan komponen; bukti browser lama popup tidak digunakan untuk mengklaim popup masih menjadi rancangan akhir. Tidak menjalankan ulang seluruh suite media/Fortify/CSV/privasi yang tidak berubah.

## Data dan ketidakberhasilan alat

DATA_BEFORE/AFTER.json: sembilan migrasi, 15 pengguna, satu media, 26 notifikasi, satu preferensi tetap. Peran 2 menjadi4 dan izin13 menjadi19 melalui pengisi aditif. Audit37 menjadi44, login115 menjadi116; prefix log lama, konfigurasi privat, identitas/kredensial demo, preferensi dan notifikasi memiliki digest yang sama. Token/tampilan/jobs/failed_jobs nol; testing kembali kosong. Status pengguna aktual berubah dari 2 aktif/12 nonaktif/1 terhapus menjadi 2 aktif/11 nonaktif/2 terhapus selama sesi bersama; alur agen hanya menugaskan lalu mencabut peran pada contoh nonaktif dan tidak menghapus akun. Keadaan akun yang berubah di luar alur tersebut tidak dipulihkan paksa ke snapshot lama.

MCP tidak mengizinkan jalur screenshot Windows di filePath; tangkapan asli disimpan memakai Node fs tanpa penyuntingan gambar. bash sistem menunjuk WSL tanpa distribusi; check-plan/check-report dijalankan melalui Git Bash yang tersedia. Percobaan tests/Frontend/WorkspaceGuides.test.mjs salah jalur; penemuan rg menemukan tests/Unit/GuidesAndTimeline.test.mjs dan pemanggilan yang benar lulus. Pemilihan opsi form oleh alat memerlukan label, bukan nilai add; percobaan awal tidak memberikan peran, lalu pilihan label yang benar berhasil. Semua ini dibedakan dari kegagalan produk.

check-report sengaja mencatat kegagalan struktur Status PARTIAL karena G09 ditunda oleh pengguna. Tidak mengubah status menjadi COMPLETE untuk menghindari gerbang. Tidak ada migrasi baru, reset DB, rotasi rahasia, penghapusan log/media atau dependensi baru.


## Tinjauan akhir

Diff dan berkas baru ditinjau dengan code-review-and-quality pada ketepatan, kesederhanaan, batas modul, otorisasi/kerahasiaan dan kueri. Mutasi tetap memakai aksi bersama; perubahan NusaDataTable berupa slot daftar opsional sehingga pengguna/notifikasi tetap memakai tabel. Perlindungan pending saat event before menolak kunjungan diperbaiki pada lapisan bersama dan pratinjau. Tidak ditemukan masalah penghalang pada cakupan Web yang disetujui. G09 tetap ditunda, bukan dinilai lulus. SOURCE_FINAL.json merekam hash sumber terakhir agar bukti yang masih berlaku dapat dipertahankan setelah interupsi.
