# TASK-032 — Operasi dan Backup & Restore

15 Desember 2026. Instruksi pengguna mencakup tiga tindak lanjut operasional serta menu Backup & Restore pada Pengaturan Global. Keputusan terakhir: **backup otomatis; backup manual dan restore manual dengan konfirmasi**. Tidak ada restore otomatis atau izin memulihkan database workspace sumber.

1. Sediakan arsip database/media privat terenkripsi, pemeriksaan integritas, katalog privat, antrean operasi, jadwal harian dan audit kritis.
2. Tambahkan antarmuka lengkap khusus super-system; pertahankan pengaturan lama dan kontrak API.
3. Jalankan worker dan penjadwal aktual, pasang autostart Windows per aplikasi, serta berikan unit layanan portabel untuk instalasi lain.
4. Buktikan backup terjadwal/manual, restore dan rollback pada database/direktori terisolasi; periksa browser desktop/seluler serta validasi yang terdampak.
5. Perbarui panduan operasi dan kesiapan aplikasi turunan tanpa menetapkan server, OS atau domain pengguna.

Tidak ada dependensi baru, migrasi, perubahan sandi/kunci, peningkatan server PostgreSQL, pembersihan log, atau pemulihan database sumber. Bukti lulus lama tetap dipakai untuk lingkup yang tidak berubah. Implementasi baru belum dikomit/dikirim sampai instruksi pengiriman berikutnya.
