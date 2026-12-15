# Impersonasi Web

TASK-019 / VS-014, 12 Desember 2026. Ruang kerja /system/impersonation mengikuti formulir pada halaman mockup, tiga ringkasan, kebijakan dan riwayat pribadi. Izin system.impersonation.start, akun aktif, modul dan dependensinya wajib. Tidak tersedia API impersonasi.

## Penggunaan

Pilih target yang memenuhi syarat, isi alasan bermakna 10–500 karakter tanpa rahasia, lalu mulai. Baca saja adalah bawaan. Tulis terbatas hanya membuka penandaan notifikasi massal bila operator asli dan target sama-sama mempunyai system.notifications.bulk_read. Semua mutasi lain ditolak server sebelum handler. Profil/avatar, token termasuk metadata, peran/keamanan, ekspor, preferensi tersimpan dan tampilan tersimpan ditutup selama impersonasi. Tema/aksen/bilah samping boleh berubah lokal tanpa menyimpan ke target.

Spanduk global menampilkan target, operator asli, mode, hitung mundur dan Berhenti dan kembali. Durasi mengikuti security.impersonation.max_minutes, dibatasi 1–15 menit, tidak diperpanjang. Target diri sendiri, nonaktif, terhapus, super-admin atau mempunyai izin di luar operator ditolak. Pemeriksaan diulang setiap permintaan; pencabutan izin/modul atau perubahan target mengakhiri akses sebelum handler. Permintaan mutasi yang menjadi tidak sah tidak dijalankan sebagai operator.

Riwayat hanya milik operator yang masuk. Pencarian menggunakan nama dua aktor, bukan alasan. Periode bawaan 30 hari, maksimum 365 hari, pengurutan waktu/paginasi/kolom/tampilan pribadi memakai infrastruktur tabel bersama. Tidak ada ekspor atau pengubahan catatan sesi. Pilihan awal dibatasi 100 target sah dari 200 kandidat aktif pertama menurut nama; pencarian target untuk jumlah akun yang lebih besar belum disediakan.

## Identitas, transaksi dan privasi

Guard sesi tetap menyimpan ID operator. Target hanya menjadi identitas efektif dalam memori permintaan, dipulihkan melalui finally; konteks dibersihkan sesudah respons. Mulai/berhenti meregenerasi ID sesi dan CSRF, menghapus riwayat Inertia dan memakai perlindungan history lintas akun yang sudah tersedia. Marker sesi terikat HMAC ID sesi server. Tidak ada login/remember token target atau token API baru. Binding tidak sah memutus sesi Web. API Bearer yang tersedia tetap terpisah dan tidak membaca marker Web.

Session blocking Laravel menyerialkan permintaan Web pada sesi yang sama sebelum pembacaan sesi, termasuk transisi mulai/berhenti. Kunci memakai penggerak cache aplikasi; batas 60 detik/waktu tunggu 10 detik bukan bukti kemampuan beban produksi. Audit mulai/akhir dan tulis notifikasi menggunakan transaksi: kegagalan audit membatalkan perubahan. Audit kritis memuat dua aktor/referensi sesi/mode/deadline tanpa alasan mentah atau binding. Alasan terenkripsi dalam impersonation_sessions dan hanya didekripsi untuk riwayat operator. Formulir mempunyai action rute bernama dan method POST juga pada HTML server untuk menghindari alasan pada URL sebelum hidrasi. Aplikasi interaktif membutuhkan JavaScript.

Migrasi aditif memakai ULID, dua FK users restrict, indeks operator/akhir dan kedaluwarsa. Referensi sesi pada audit lama tidak dipaksa menjadi FK karena catatan historis telah tersedia. Model mempertahankan offset waktu saat menulis tanggal PostgreSQL. Seeder hanya menyinkronkan izin dan memberi akses demo lokal/testing tanpa membuat akun, sesi atau merotasi kredensial.

## Pengoperasian dan bukti

Perintah php artisan nusacore:impersonation-expire dijadwalkan setiap menit, maksimal 1.000 penanda per pemanggilan dan idempoten, tanpa penghapusan. Penjadwal OS produksi tetap harus dipasang; pemeriksaan TTL pada permintaan tidak bergantung pada penjadwal. Logout menutup impersonasi lalu Fortify memutus sesi asli. Stop mengambil marker server, mengabaikan ID sesi klien dan aman diulang.

Panduan mengambang memakai gambar aplikasi nyata public/guides/impersonasi.png. Palet Ctrl+K menyediakan Isi alasan impersonasi; / berfokus pada pencarian di luar masukan. Alt+I pada purwarupa tidak dipakai karena konflik menu peramban. Narasi Indonesia, nama aksen Inggris dan Role & permission mengikuti keputusan pengguna.

[Laporan](tasks/TASK-019/REPORT.md), [bukti](tasks/TASK-019/EVIDENCE.md), [tinjauan](tasks/TASK-019/REVIEW.md). Tidak menambah dependensi atau endpoint/kemampuan API. Data/log lama tidak dihapus. Hasil tugas ini masih lokal sampai instruksi pengiriman berikutnya.

A10: super-system dan super-admin sama-sama ditolak sebagai target impersonasi. Akses penuh developer tidak melewati larangan target/sesi/tindakan. [Aturan administrasi](../blueprint/amendments/AMENDMENT-A10.md).
