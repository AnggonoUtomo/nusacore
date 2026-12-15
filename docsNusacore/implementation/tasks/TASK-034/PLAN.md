# TASK-034 — Password profil dan email aktivasi

15 Desember 2026, instruksi langsung pengguna. TASK-032/033 sudah dikirim melalui `4c5eda2` dan hash remote diperiksa sebelum pekerjaan baru.

1. Formulir password terpisah di profil: password saat ini, kebijakan password yang sama dengan pembuatan akun, konfirmasi; hash, pencabutan sesi lain/remember/token dan audit tanpa rahasia. Dilarang saat impersonasi.
2. Kelompok Email & Aktivasi pada Pengaturan Global bagi administrator berwenang: profil MailHog/SMTP, host/port/TLS/pengirim, kredensial terenkripsi, kosong mempertahankan password tersimpan, penghapusan eksplisit, kontrol versi dan uji kirim ke akun admin sendiri. Tidak mengekspos rahasia melalui Web/API/audit/draf.
3. Verifikasi akun baru/perubahan email saat opsi diaktifkan, tanpa mengunci akun lama secara massal. Tautan bertanda tangan, kedaluwarsa, terikat akun/email dan wajib login; kirim ulang dibatasi. Akun yang dinonaktifkan admin tetap tidak dapat masuk. Web dan Bearer memeriksa syarat verifikasi.
4. Migrasi/seeder tetap di modul pemilik. Gunakan MailHog lokal yang sudah aktif, tanpa mengganti kunci/sandi akun pengguna atau mengirim email internet. Buktikan alur pada akun latihan, tema/viewport relevan serta regresi login/impersonasi/API/settings yang terdampak.

Rujukan primer: [Laravel verifikasi](https://github.com/laravel/docs/blob/13.x/verification.md), [mail](https://github.com/laravel/docs/blob/13.x/mail.md), [sesi](https://github.com/laravel/docs/blob/13.x/authentication.md), [MailHog](https://github.com/mailhog/MailHog/blob/master/docs/CONFIG.md). Batas utama: rahasia SMTP/password/signed URL hanya dalam memori/penyimpanan privat; perubahan auth wajib mempertahankan otorisasi dan sesi asli saat impersonasi. SMTP eksternal hanya dicoba setelah administrator mengonfigurasinya sendiri.
