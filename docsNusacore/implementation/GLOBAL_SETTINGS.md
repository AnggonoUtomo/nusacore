# Pengaturan Global

Web dan API selesai untuk cakupan ini. API TASK-023 ditutup 13 Desember 2026 sesuai A08; [laporan](tasks/TASK-023/REPORT.md), [kontrak](../blueprint/contracts/API-SYSTEM-001.md). GET /settings dengan settings:read dan izin system.settings.view; hanya 7 kunci public dari registri kode. Metadata DB tidak dapat memperluas daftar. Seluruh API memerlukan Bearer nyata, kemampuan DAN izin terkini serta modul aktif. Token lama tidak diperluas. Tidak ada API mutasi/ekspor baru.

## Backup & Restore

TASK-032 menambahkan menu Backup & Restore khusus super-system: backup manual dengan konfirmasi, jadwal harian, riwayat, unduh/unggah arsip terenkripsi dan restore manual dengan kata sandi/nama aplikasi serta konfirmasi kedua. [Panduan lengkap](BACKUP_RESTORE.md). Lima kelompok pengaturan dan29 izin fondasi tetap; katalog/jadwal backup disimpan privat per instalasi agar tidak mundur ketika database dipulihkan. Tidak menambah API atau kemampuan token.

## Penggunaan

Buka Pengaturan Global melalui bilah samping atau palet Ctrl+K. Susunan mengikuti mockup yang diperiksa langsung: tiga statistik nyata, kelompok di kiri, formulir sesuai tipe di kanan. Tidak memakai popup untuk isian. Pengaturan terdaftar dikelompokkan dalam lima kelompok: Tampilan, Tabel dan pencarian, Keamanan, Retensi log, dan Penanda fitur. Pilih kelompok, ubah nilai dan Simpan perubahan atau Ctrl+S. Ctrl+S juga bekerja pada kolom isian. Isian salah menerima fokus dan pesan berbahasa Indonesia. Perpindahan halaman/kelompok dilindungi dari kehilangan perubahan. Batalkan perubahan hanya membuang isian lokal.

Pratinjau tema/aksen tidak mengubah preferensi pribadi atau nilai tersimpan sampai disimpan. Preferensi pribadi yang sudah ada diutamakan. Pengaturan tabel berlaku pada seluruh konsumen TableSettings, termasuk Pengguna, Notifikasi, Peran dan Izin; preferensi tabel pribadi yang valid hanya berlaku bagi pemiliknya. Pada preferensi tampilan pertama, bidang yang belum diubah mengambil bawaan global, bukan menimpa tema/aksen yang sedang dipakai dengan nilai lama.

Tema tersedia Terang/Gelap, nama sebelas aksen tetap bahasa Inggris sesuai instruksi pengguna. Nilai awal tabel: minimum tiga karakter (1–10), jeda350ms (100–2000), baris10 dan pilihan[10,25,50,100] (unik, terurut, 1–100, maksimal sepuluh). Baris bawaan harus tercantum dalam pilihan. Retensi audit365 dan masuk180 hari disimpan untuk tahap log; **belum ada pembersihan otomatis**. Durasi impersonasi15 menit dibatasi1–15 dan dipakai ketika modul impersonasi diterapkan. Bidang SMTP, organisasi, URL aplikasi, atau penyimpanan simulasi mockup belum dijadikan pengaturan yang seolah berfungsi.

## Otorisasi dan penanda fitur

- `system.settings.view`: membaca ruang kerja.
- `system.settings.update`: mengubah kelompok biasa; tetap memerlukan izin melihat.
- `system.features.update`: mengubah penanda fitur; tetap memerlukan izin melihat. Izin ini terpisah dari izin mengubah kelompok biasa, sesuai CT-026.

`Core/Features` membaca manifest kode eksplisit fondasi yang tersedia. Ini belum penemuan modul lengkap VS-015. Fitur efektif memerlukan modul/dependensinya aktif, nilai penanda aktif dan Policy sumber daya mengizinkan. Manifest hilang/nonaktif gagal tertutup. Fitur opsional awal: `users.export` serta `notifications.export`. `security.authorization` dilindungi dan tidak dapat disunting; nilai DB palsu tidak menonaktifkan aturan keamanan. Penanda tidak pernah memberikan izin baru.

Policy pengguna/notifikasi, props tabel dan daftar izin UI/palet mengikuti fitur efektif. TableExports memakai pemeriksaan yang sama pada pembuatan, pekerjaan antrean, status dan unduhan; membaca ulang nilai saat otorisasi pekerja yang panjang. URL langsung ditolak ketika fitur mati. Listener ekspor berjalan memakai jalur artisan absolut NusaCore dan proses segar per pekerjaan. Jangan menghentikan pekerja aplikasi lain.

## Penyimpanan dan pengembangan

Registri `GlobalSettings/Domain/SettingsRegistry` adalah sumber tipe, label, bawaan, pilihan, editabilitas, kelompok dan daftar izin API. Metadata DB tidak boleh memperluas registri. `global_settings` memakai ULID, key unik, value JSONB dan updated_by FK yang boleh kosong. Nilai tidak dikenal, lintas kelompok, tipe/rentang salah dan atribut tambahan ditolak. Aksi UpdateSettings mengambil kunci advisory transaksi PostgreSQL, mengunci akun dan memeriksa kembali Policy, serta mencocokkan versi seluruh nilai. Perubahan serentak ditolak; penyimpanan nilai dan audit kritis dua aktor berada dalam transaksi yang sama. Nilai sama tidak membuat audit tambahan.

SettingsValues disimpan dalam lingkup satu permintaan/pekerjaan Laravel, bukan tembolok global lintas pengguna/proses. Aksi menghapus tembolok tersebut setelah transaksi, termasuk ketika gagal. Permintaan baru melihat nilai terbaru. Laravel mendokumentasikan [binding scoped](https://laravel.com/docs/13.x/container#binding-scoped-singletons) dan [transaksi](https://laravel.com/docs/13.x/database#database-transactions). Writer audit pengaturan mengirim waktu ISO8601 dengan zona UTC eksplisit, sehingga sesi PostgreSQL non-UTC tidak menggeser waktu kejadian. Writer log lama dari VS lain tidak diubah; catatan historis tidak ditulis ulang.

Migrasi baru hanya `2026_12_10_000009_create_global_settings.php`. DatabaseSeeder memanggil GlobalSettingsPermissionSeeder secara aditif. GlobalSettingsDemoSeeder dibatasi lokal/pengujian; menambah tiga izin pada super-admin dan peran pengguna-demo yang sudah sah, tanpa menjadikannya super-admin; nilai awal memakai firstOrCreate dan tidak menimpa override. Produksi dapat memakai nilai awal registri tanpa membuat seluruh baris bawaan terlebih dahulu.

Untuk migrasi pengujian, tetapkan **DB_DATABASE=nusacore_testing, DB_URL kosong dan APP_ENV=testing** secara tegas pada proses perintah. --env=testing saja bukan jaminan pemilihan database. Jangan menjalankan down/fresh pada database lokal berisi data. Pemulihan runtime memerlukan ekspor nilai baru dan persetujuan sesuai dampak; jangan menghapus log, kredensial, preferensi atau media lama.

API baca pengaturan sudah tersedia melalui TASK-023/A08. Maksimum 15 kemampuan token; penerbitan tetap dibatasi izin dan token asal. Tidak ada API mutasi pengaturan.

Rekaman pengiriman terbaru: TASK-016 dikomit/dikirim **4a260af** ke origin/main sesuai instruksi pengguna. Keputusan A07 sudah menetapkan seluruh API ditunda sampai base Web selesai, mengesampingkan pernyataan “menunggu jawaban API” pada rekaman sebelumnya. Pernyataan langkah berikutnya pada rekaman Web tersebut sudah digantikan penutupan API TASK-023.

## Email & Aktivasi — TASK-034

Kelompok khusus Email & Aktivasi tersedia bagi super-system/super-admin berizin, di luar registri pengaturan publik/API. Pengaturan MailHog/SMTP disimpan terenkripsi, dengan versi HMAC dan uji kirim ke admin sendiri. Password kosong mempertahankan nilai; penghapusan memerlukan pilihan eksplisit. Rahasia tidak dikirim ke props/draf/old input/audit. [Pegangan lengkap](ACCOUNT_EMAIL.md), [A12](../blueprint/amendments/AMENDMENT-A12.md).

Baseline terbaru 15 migrasi: tambahan mail_settings pada modul GlobalSettings dan kewajiban verifikasi per pengguna pada UserManagement. Akun lama tidak dikunci massal. Kondisi lokal memakai MailHog 127.0.0.1:1025 dan aktivasi akun baru aktif; SMTP produksi diatur dan diuji pada setiap instalasi tujuan. Tidak ada REST mutasi pengaturan email baru.
