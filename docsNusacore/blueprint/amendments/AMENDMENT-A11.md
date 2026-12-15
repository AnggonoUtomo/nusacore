# A11 — Backup & Restore dan layanan aplikasi

15 Desember 2026. Dasar: instruksi pengguna pada TASK-032 dan konfirmasi bahwa backup otomatis berjalan terjadwal, sedangkan backup manual maupun restore manual meminta konfirmasi. Memperluas Pengaturan Global tanpa mengubah REST API atau kemampuan token.

Antarmuka Web menambahkan operasi bernama settings.backups.create/schedule/restore/import/download. Seluruhnya memerlukan akun aktif super-system, modul Pengaturan Global aktif serta izin pengaturan yang sesuai melalui SettingsPolicy.manageBackups. Izin pengaturan biasa tidak dapat mendelegasikan akses arsip kepada super-admin/peran lain. Tidak menambah izin terdaftar; baseline29 izin dan13 migrasi tetap.

Cadangan mencakup PostgreSQL dan media_private lokal; sesi, token API/reset sandi, antrean dan cache disertakan skemanya tetapi datanya dikecualikan. Arsip NCB1 memakai sodium secretstream XChaCha20-Poly1305 dengan kunci turunan APP_KEY. Manifest terautentikasi mengikat identitas aplikasi, versi/skema dan SHA-256 isi. Pemulihan lintas versi/identitas/kunci ditolak.

Katalog operasi dan jadwal memakai berkas bertanda autentikasi pada penyimpanan privat instalasi, terpisah dari database yang dipulihkan. Kunci OS membatasi satu operasi; pemohon diperiksa kembali saat eksekusi. Restore yang terinterupsi tidak diulang otomatis. Backup otomatis hanya sekali per hari pada slot yang sudah jatuh tempo; pembaruan waktu tidak memaksa backup kedua pada hari yang sama.

Restore memerlukan konfirmasi, kata sandi terkini dan pengetikan nama aplikasi. Pelaksana memvalidasi arsip, memasuki pemeliharaan, memperoleh pengunci eksklusif setelah seluruh permintaan Web/API (termasuk penulisan sesi) dan reservasi/eksekusi antrean selesai; waktu tunggu maksimal120 detik, lalu batal sebelum penggantian bila masih sibuk, membuat cadangan pengaman, mengganti media dan menjalankan pg_restore satu transaksi. Kegagalan setelah upaya restore memulihkan cadangan pengaman; bila rollback gagal, pemeliharaan tetap aktif untuk operator. Sesi database dan remember token dicabut. Media sebelum restore serta arsip pengaman dipertahankan privat.

Pengawas nusacore:runtime menjalankan worker database/table-exports, schedule:run tiap menit dan SSR sesuai konfigurasi instalasi; tidak mengambil alih listener yang telah sehat. Autostart Windows terikat direktori dan login pengguna. Linux memakai contoh unit yang harus diisi dan diuji pada lingkungan tujuan. Tidak memilih server/OS/domain tertentu sebagai syarat penggunaan templat.

[Rencana TASK-032](../../implementation/tasks/TASK-032/PLAN.md), [panduan pengguna/operator](../../implementation/BACKUP_RESTORE.md).
