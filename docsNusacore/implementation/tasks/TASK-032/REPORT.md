# TASK-032 — Operasi serta Backup & Restore selesai lokal

15 Desember 2026. Implementasi sesuai [instruksi/cakupan](PLAN.md), [A11](../../../blueprint/amendments/AMENDMENT-A11.md). Status **COMPLETE untuk fitur dan penerimaan lokal**, belum dikomit/push. TASK-030/031 sebelumnya sudah dikirim ca3343b/ccd44e8.

## Hasil

- Menu Backup & Restore pada Pengaturan Global, khusus super-system aktif. Backup manual memakai dialog konfirmasi; restore manual memerlukan kata sandi saat ini, nama aplikasi dan konfirmasi kedua. Super-admin tetap tidak dapat membaca arsip atau menjalankan operasinya.
- Arsip .ncb mencakup PostgreSQL dan media privat, terenkripsi sodium secretstream dengan APP_KEY asal. Manifest, hash, versi/identitas, jalur dan ukuran diperiksa sebelum restore. Tersedia riwayat, unduh dan unggah/periksa arsip. Tidak menambah paket, migrasi, REST API, kemampuan token atau izin terdaftar; baseline tetap13 migrasi/29 izin.
- Backup otomatis harian **aktif pada02:00 Asia/Jakarta** di workspace ini. Cadangan manual dan otomatis benar-benar selesai melalui penjadwal, bukan hanya status konfigurasi. Pengaturan/katalog operasi bertanda autentikasi disimpan privat per instalasi agar tidak mundur bersama database.
- Restore membuat cadangan pengaman selama pemeliharaan, menunggu pengunci eksklusif terhadap permintaan Web/API, penulisan sesi dan reservasi/eksekusi antrean, lalu mengganti database/media. Bila pengunci tetap sibuk120 detik, operasi batal sebelum penggantian. Sesi, remember token, token API/reset sandi, antrean dan cache dari snapshot tidak dihidupkan kembali. Penggerak pemeliharaan file diwajibkan agar penanda tidak hilang saat database diganti. Rollback database/media diuji; kegagalan rollback tetap memerlukan operator dan pemeliharaan tidak dibuka otomatis.
- nusacore:runtime mengawasi worker, SSR dan penjadwal. Autostart Windows per pengguna/direktori dipasang melalui HKCU Run; launcher serta restart worker aktual diuji. Stop menunggu proses terjadwal selesai. Contoh systemd disediakan untuk diisi pada lingkungan tujuan; bukan bukti penerapan Linux.
- nusacore:readiness menilai lingkungan aplikasi itu sendiri, termasuk registrasi autostart OS, jadwal backup, kesehatan dan kompatibilitas. Tidak menetapkan server/OS/domain baru. OPERATIONS, GLOBAL_SETTINGS dan TEMPLATE_REUSE diperbarui; klaim lima kompatibilitas/API tertunda yang lama dikoreksi.

## Bukti terarah

[RECOVERY.json](RECOVERY.json): arsip produk yang dibuat dari backup manual sumber diimpor, dipulihkan ke database/direktori baru milik tugas, lalu data/media sengaja diubah. Restore produk mengembalikan14 tabel bisnis/pengaturan beserta dua berkas media sesuai sidik snapshot; audit arsip tetap ada, media tambahan hilang, sesi/token kosong, cadangan pengaman terbentuk, pemeliharaan selesai. Skema seluruh23 tabel dipulihkan; delapan tabel sementara dan audit dinilai menurut kontraknya sendiri. Backup otomatis pada target juga terbukti hanya sekali per hari. APP_KEY/.env sumber tidak diubah, database sumber tidak dipulihkan.

[ROLLBACK.json](ROLLBACK.json): kesalahan penyimpanan audit disuntikkan setelah pg_restore benar-benar berhasil pada target terisolasi. Operasi gagal sebagaimana semestinya, database dan media sebelum restore kembali dari cadangan pengaman, lalu pemeliharaan dilepas. Bukti ini dipertahankan dan jalur yang terpengaruh pengunci data diuji ulang setelah perubahannya.

[BROWSER.json](BROWSER.json):22 pemeriksaan alur awal/final yang relevan, termasuk konfirmasi/cancel, backup manual/otomatis melalui penjadwal, unduh/unggah terenkripsi, dialog restore, perubahan belum tersimpan, SSR serta lebar390/320 piksel; tanpa error konsol. Pengukuran overflow pertama dilakukan sebelum transisi sidebar selesai; uji akhir menunggu tata letak stabil, tanpa tambalan CSS tersembunyi. Perbedaan pencarian pg_restore pada Apache vs CLI diperbaiki lewat lokasi extension_dir PHP, lalu unggah Web berhasil.

[MAINTENANCE_UI.json](MAINTENANCE_UI.json): enam pemeriksaan tambahan untuk penanganan503 saat polling. Respons pemeliharaan disimulasikan pada browser, disertai backup manual sungguhan; halaman menjelaskan kondisi, tidak membuka iframe error, melanjutkan polling dan memperoleh hasil selesai. Tidak melakukan restore sumber. [FINAL_WEB.json](FINAL_WEB.json): enam pemeriksaan setelah pengunci global aktif, membuktikan sesi login tetap bekerja, SSR, cancel dan lebar390/320 tanpa error JavaScript/konsol.

[MEDIA_COLLISION.json](MEDIA_COLLISION.json): direktori media-before yang sudah ada tidak diadopsi sebagai rollback. Operasi gagal sebelum penggantian; database, media aktif dan direktori lama tetap utuh.

PHP: BackupArchiveTest7 kasus/10 asersi, BackupSettingsTest6 kasus, ApplicationDataLockTest3 kasus/7 asersi, regresi ActivityTimelineTest5 kasus serta dua kasus login/logout Web dan Bearer/izin API13 asersi lulus. Satu regresi workspace pengaturan lama juga lulus. Hasil lama yang tetap digunakan kembali; tidak menjalankan seluruh suite. TypeScript, build klien+SSR dan Pint berkas terdampak lulus. Validator dokumentasi13 pemeriksaan lulus termasuk1189 tautan lokal. [Ringkasan verifikasi](VERIFICATION.json).

[RUNTIME.json](RUNTIME.json): worker PHP aktual pulih saat keluar; tepat satu worker aplikasi, stop/launcher autostart berhasil, registri aktual cocok. Handle proses Symfony pada Windows dapat berupa cmd.exe; PID PHP/Node dan rantainya diperiksa, serta hanya orphan yang dibuat latihan pertama tugas ini dihentikan. Port13714 tidak disentuh. Reboot komputer tidak dilakukan; pemicu autostart adalah login pengguna Windows sesudah reboot, bukan layanan boot sebelum login.

[DIAGNOSTICS.json](DIAGNOSTICS.json): doctor12 sehat/1 peringatan/0 kritis; readiness15 sehat/1 peringatan. Peringatan keamanan produksi tetap jujur karena lingkungan HTTP lokal/debug. Registrasi autostart, worker, scheduler, SSR, backup serta bukti restore lokal sehat. Pemeriksaan kesehatan tidak membuktikan audit keamanan menyeluruh atau seluruh lingkungan lain.

## Batas dan kelanjutan

[Panduan Backup & Restore](../../BACKUP_RESTORE.md) menjadi pegangan penggunaan/operator. Arsip pengaman, media lama dan direktori/database latihan dipertahankan privat. Helper latihan terikat workspace, tidak dikirim sebagai perintah pemeliharaan umum. Tidak ada penghapusan arsip otomatis; kelola kapasitas serta salinan luar mesin secara terpisah. Backup saat perubahan media serentak belum menjadi snapshot atomik database/filesystem; lakukan pada waktu tenang dan buktikan referensi media. Restore mendukung media lokal, sesi database, maintenance file dan koordinasi filesystem satu instalasi; multi-node memerlukan penerimaan sendiri.

Penerapan produksi tetap memerlukan HTTPS/kuki/debug yang sesuai, dukungan versi PostgreSQL yang ditinjau, penyimpanan luar mesin serta uji restart/login dan pemulihan di lingkungan aplikasi tujuan. PostgreSQL lokal14.5 tidak dinaikkan pada tugas ini. Tugas implementasi yang diminta sudah ditutup; pengiriman Git berikutnya mengikuti instruksi pengguna.

Pengiriman Git disetujui pengguna 15 Desember 2026 melalui instruksi "commit/push dulu bro"; perubahan disertakan dalam commit penutupan TASK-032/033. Status belum dikomit/push dan hash manifest di atas adalah snapshot sebelum pengiriman.
