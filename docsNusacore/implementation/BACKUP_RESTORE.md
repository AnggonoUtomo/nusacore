# Backup & Restore

Fitur berada pada **Sistem → Pengaturan Global → Backup & Restore**, khusus akun aktif **super-system**. Peran super-admin tidak menerima akses arsip seluruh aplikasi. Persetujuan pola dan cakupan: [TASK-032](tasks/TASK-032/PLAN.md), [A11](../blueprint/amendments/AMENDMENT-A11.md).

## Backup manual dan otomatis

Pilih **Buat backup**, tinjau dialog lalu pilih **Ya, buat backup**. Membatalkan dialog tidak membuat operasi. Proses masuk antrean dan dijalankan penjadwal; halaman menampilkan status menunggu, berjalan, selesai atau gagal. Bila indikator penjadwal belum aktif, perbaiki layanan terlebih dahulu.

Aktifkan **Backup harian**, tentukan jam lalu **Simpan jadwal**. Zona waktu ditampilkan pada formulir; bawaan Asia/Jakarta, dapat disesuaikan melalui BACKUP_TIMEZONE. Pelaksanaan maksimal sekali per hari. Bila layanan aktif setelah jam terjadwal, satu backup susulan hari itu dijalankan. Hari yang seluruhnya terlewat tidak dibuatkan snapshot historis. Tidak ada restore otomatis.

Hasil muncul pada **Arsip backup**. Unduh berkas .ncb dan salin ke penyimpanan aman di luar mesin. Database, media privat, akun, peran dan pengaturan termasuk cadangan. Data sesi, token API/reset sandi, antrean, pekerjaan gagal dan cache dikecualikan agar akses atau pekerjaan lama tidak hidup kembali. Arsip tidak menyertakan .env, kode sumber, konfigurasi layanan, kata sandi PostgreSQL atau kunci dekripsi.

Arsip terenkripsi memerlukan **APP_KEY asli**, identitas APP_NAME dan versi/skema kode asal. Simpan kunci serta konfigurasi pemulihan secara aman, terpisah dari arsip dan Git. Jangan merotasi APP_KEY tanpa rencana akses ke arsip lama. Pemasangan aplikasi turunan baru tetap memakai kunci baru; pemulihan bencana aplikasi yang sama memerlukan kunci asal.

## Restore manual

1. Pilih **Pulihkan** pada arsip yang sesuai; atau unggah .ncb melalui **Unggah dan periksa arsip** terlebih dahulu. Unggahan diperiksa sebelum masuk katalog.
2. Tinjau waktu arsip, ketik nama aplikasi persis dan masukkan kata sandi akun saat ini. Pilih **Lanjutkan restore**, kemudian konfirmasikan lagi **Ya, pulihkan data**.
3. Proses dijalankan penjadwal. Aplikasi masuk pemeliharaan sementara, menunggu pekerjaan yang sedang berjalan selesai, lalu membuat cadangan pengaman sebelum mengganti data. Durasi mengikuti pekerjaan aktif dan ukuran salinan database/media. Waktu tunggu pengunci maksimal120 detik; jika tetap sibuk, restore dibatalkan sebelum penggantian data.
4. Setelah berhasil, masuk kembali. Semua sesi/remember token serta token API dari snapshot tidak diaktifkan kembali. Perubahan data setelah waktu arsip diganti oleh snapshot. Riwayat operasi instalasi dan jadwal tetap tersedia karena disimpan terpisah dari database.

Kata sandi/identitas/konfirmasi salah tidak memulai restore. Arsip rusak, terpotong, berbeda kunci/identitas/versi atau jalur tidak aman ditolak sebelum perubahan data. Arsip pengaman dan media sebelum restore dipertahankan. Tidak ada penghapusan arsip otomatis pada versi ini; kelola kapasitas serta salinan luar mesin sebagai pekerjaan operator.

## Kebutuhan instalasi

PHP memerlukan sodium dan zip selain ekstensi baseline; gunakan PostgreSQL serta pg_dump/pg_restore yang cocok. Pelaksana memakai executable di PATH, BACKUP_POSTGRES_BIN bila diatur, atau lokasi PostgreSQL saudara PHP pada Laragon. Kredensial diteruskan melalui lingkungan proses privat, tidak melalui argumen atau respons Web. Penggerak sesi untuk restore harus database dan penggerak pemeliharaan harus file agar penandanya tidak ikut mundur bersama database. Pengunci Web/API serta reservasi/eksekusi antrean menggunakan filesystem privat bersama pada satu instalasi. Pada penerapan multi-node, hentikan seluruh writer/worker atau siapkan koordinasi terdistribusi dan pembuktian tersendiri; fitur ini belum membuktikan pemulihan cluster. Cakupan media saat ini hanya media_private lokal; konfigurasi media jarak jauh ditolak.

Penyimpanan bawaan storage/app/private/backups, dapat dipindah dengan BACKUP_ROOT ke lokasi privat yang sesuai dan terpisah dari public/media. Batas awal isi/arsip2GiB dan100.000 entri; batas unggahan juga mengikuti upload_max_filesize/post_max_size PHP. Antarmuka menampilkan batas server aktual. Jadwalkan perubahan konfigurasi PHP lalu muat ulang pelaksana Web sesuai lingkungan bila perlu menaikkan batas.

Cadangan pg_dump memakai snapshot database konsisten. Salinan media menyusul pembacaan database; backup saat unggahan/penghapusan media serentak belum memberi snapshot atomik lintas database dan filesystem. Untuk snapshot yang harus serentak, jalankan saat aplikasi tenang/pemeliharaan yang disetujui, lalu buktikan referensi media pada pemulihan terisolasi. Backup pengaman restore dibuat selama pemeliharaan.

## Layanan dan penanganan gangguan

Jalankan `php artisan nusacore:runtime` melalui pengelola proses OS. Layanan ini mengawasi table-exports, penjadwal tiap menit dan SSR. `php artisan nusacore:runtime --stop` menunggu tugas terjadwal selesai; jangan menghentikan paksa restore. Detail autostart ada pada [OPERATIONS](OPERATIONS.md).

Antrean/katalog bertanda autentikasi berada di direktori backup, tidak ikut mundur bersama restore. Kegagalan dicatat di riwayat; restore yang terinterupsi tidak diulang otomatis. Jika rollback gagal atau proses berhenti di tengah restore, aplikasi dapat tetap dalam pemeliharaan. Operator memeriksa catatan privat recovery.json, arsip pengaman, direktori media-before-ID/media-failed-ID dan job-ID.json pada instalasi itu. Simpan seluruh bukti, cocokkan target/kunci/kode, lakukan pemulihan terisolasi dahulu; jangan langsung menjalankan up atau mengulangi restore tanpa memastikan keadaan database/media.

Jangan mengedit JSON bertanda autentikasi untuk mengubah status. Jangan menaruh katalog/arsip di public, mengirim kunci melalui log, atau memakai helper pembuktian TASK-021/032 sebagai perintah pemeliharaan umum. Pembuktian keberadaan jadwal tidak menggantikan uji restore aktual. [Kesiapan aplikasi turunan](TEMPLATE_REUSE.md).

## Rujukan implementasi

- [PostgreSQL pg_dump](https://www.postgresql.org/docs/14/app-pgdump.html): snapshot konsisten dan format custom.
- [PostgreSQL pg_restore](https://www.postgresql.org/docs/14/app-pgrestore.html): transaksi pemulihan dan kepercayaan terhadap arsip asal.
- [PHP sodium secretstream](https://www.php.net/manual/en/function.sodium-crypto-secretstream-xchacha20poly1305-init-push.php): enkripsi berurutan terautentikasi.

## Baseline sesudah TASK-034

Kode/manifest terbaru memakai **skema 15**, setelah dua migrasi akun/email aditif. Arsip skema 13 tetap disimpan bagi kode/skema asal dan akan ditolak pada kode saat ini. Jangan menonaktifkan penjaga versi. Buat baseline backup baru sesudah peningkatan, simpan salinan di luar mesin, lalu buktikan restore di lingkungan terisolasi milik aplikasi tujuan. Bukti restore TASK-032 tetap historis pada skema 13; keberhasilan membuat arsip baru tidak membuktikan restore skema 15. [Panduan peningkatan/email](ACCOUNT_EMAIL.md).

Backup sumber baru skema 15 telah dibuat dengan konfirmasi manual; checksum dan seluruh digest manifest cocok. Arsip tetap privat pada instalasi sumber. Tidak memulihkan database sumber; uji restore skema 15 dan salinan di luar mesin tetap tanggung jawab penerimaan lingkungan tujuan.
