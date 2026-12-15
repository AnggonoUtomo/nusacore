# NEXT_TASK — TASK-032/033 selesai lokal

15 Desember 2026. Penyesuaian proporsi seluruh UI modul selesai melalui [TASK-033](tasks/TASK-033/REPORT.md): ukuran huruf/kontrol seragam, jarak checklist diperbaiki, tabel seluler mempertahankan lebar yang terbaca. Typecheck/build client+SSR, 53 pengukuran tampilan dan 138 pemeriksaan interaksi/geometri lulus. Pegangan pengembangan ada di [UI_COMPONENTS](UI_COMPONENTS.md).

Tiga tindak lanjut operasional dan menu Backup & Restore sebelumnya selesai melalui [TASK-032](tasks/TASK-032/REPORT.md). Backup otomatis harian 02:00 Asia/Jakarta aktif; backup manual dan restore manual memerlukan konfirmasi. Restore juga memeriksa sandi/nama aplikasi, membuat cadangan pengaman dan mencabut sesi/token lama. Lihat [panduan penggunaan/operator](BACKUP_RESTORE.md).

Pengiriman perubahan TASK-032/033 disetujui pengguna pada 15 Desember 2026 dan disertakan dalam commit penutupan ini. Tidak ada implementasi lain dari cakupan yang diminta yang tersisa. Pengiriman berikutnya mengikuti instruksi pengguna; tinjau gabungan perubahan UI dan backend backup sebelum commit. Bukti backend TASK-032 masih sah: 26 hash sumber tidak berubah, snapshot lama tidak ditulis ulang.

Worker/penjadwal/SSR dan autostart login Windows aktif pada verifikasi TASK-032; SSR dimuat ulang dan sehat sesudah build UI. Reboot aktual belum dilakukan. Penerapan aplikasi turunan tetap memerlukan penerimaan HTTPS/kuki/debug, versi PostgreSQL, salinan luar mesin, restart dan restore pada lingkungannya sendiri. Tidak menetapkan satu server/OS/domain untuk templat. Lihat [OPERATIONS](OPERATIONS.md) dan [TEMPLATE_REUSE](TEMPLATE_REUSE.md).

Akun developer tetap anggono@mail.com sesuai suntingan profil pengguna; preferensi tema dikembalikan setelah uji UI. Tidak mengubah .env/kunci/sandi atau database bisnis. Direktori/database latihan serta cadangan pengaman dipertahankan privat. Verifikasi proses/port aktual sebelum operasi; port 13714 tidak disentuh. Instruksi AGENTS.md lama telah dicabut pengguna, referensinya historis.
