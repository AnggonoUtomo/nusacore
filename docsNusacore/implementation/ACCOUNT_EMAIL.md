# Password, email dan aktivasi akun

## Pemakaian

Buka **Profil saya → Ubah password**, isi password saat ini, password baru dan konfirmasinya. Password baru harus berbeda, 12–72 karakter/maksimal 72 bita, berisi huruf besar/kecil, angka dan simbol. Formulir dibersihkan setelah permintaan. Sesi perangkat lain dan seluruh token API akun dicabut; perangkat saat ini tetap masuk. Integrasi API perlu token baru. Perubahan ini dilarang selama impersonasi.

Status verifikasi email tersedia pada profil. **Verifikasi email saya** membuka halaman untuk mengirim tautan. Tautan hanya berlaku bagi akun/email yang sama dan memerlukan login. Masa berlaku bawaan 60 menit; kirim ulang maksimal sekali per menit. Jika tautan kedaluwarsa, masuk lalu kirim ulang. Akun yang dinonaktifkan administrator tetap tidak bisa masuk setelah verifikasi.

## Pengaturan Global → Email & Aktivasi

Panel tersedia bagi super-system/super-admin yang memiliki izin pengaturan. Editor biasa yang hanya diberi `system.settings.update` tidak memperoleh akses kredensial email.

| Pilihan | Penggunaan |
|---|---|
| MailHog lokal | Host loopback `127.0.0.1`, port SMTP 1025, tanpa TLS. Kotak masuk bawaan `http://127.0.0.1:8025`; layanan MailHog harus berjalan. Tidak mengirim ke internet. |
| SMTP | Host penyedia email, port, username/password, alamat/nama pengirim. STARTTLS biasanya 587 atau TLS langsung biasanya 465, mengikuti penyedia. Sertifikat harus sah; TLS tidak dapat dimatikan untuk host jaringan. |
| Password SMTP kosong | Mempertahankan password yang telah tersimpan. Gunakan pilihan Hapus password untuk mengosongkannya secara sengaja. |
| Aktivasi email | Mewajibkan verifikasi bagi akun baru dan akun yang mengganti email ketika opsi aktif. Akun lama tidak didaftarkan massal. Kewajiban yang telah diberikan tetap berlaku meski opsi kemudian dimatikan. |
| Kirim email uji | Simpan dahulu; pesan hanya ditujukan ke email admin yang sedang masuk. Periksa MailHog atau kotak masuk penyedia. Keberhasilan SMTP berarti pesan diserahkan, bukan jaminan masuk inbox/jauh dari spam. |

Simpan konfigurasi sebelum menguji. Konfigurasi baru dibaca pada setiap pengiriman melalui `GlobalSettings/Application/ConfiguredMail`, termasuk proses yang panjang. SMTP dikirim sinkron dengan batas waktu koneksi; jika gagal, pesan aman ditampilkan, akun yang sudah dibuat tetap ada dan pengguna dapat kirim ulang setelah layanan diperbaiki. Gunakan layanan ini untuk email transaksional modul turunan agar mengikuti pengaturan yang sama.

Kondisi lokal NusaCore pada penerimaan TASK-034: profil MailHog, `127.0.0.1:1025`, pengirim `noreply@nusacore.test`/NusaCore, aktivasi akun baru aktif. Jangan membawa data konfigurasi sumber ke aplikasi turunan; ganti pengirim dan domain masing-masing. Tidak ada password akun pengguna yang dikirim lewat email.

## Integrasi dan peningkatan

1. Gunakan [panduan templat](TEMPLATE_REUSE.md) untuk membuat instalasi dan database terpisah. Sesuaikan APP_NAME/APP_URL, cookie, storage, cache dan port SSR, lalu setup, seeder izin dan build dari lockfile.
2. Jalankan migrasi tertunda secara terkendali pada aplikasi tujuan. TASK-034 menambah dua migrasi di modul GlobalSettings/UserManagement; total baseline **15 migrasi**, 29 izin. Tidak mengubah migrasi lama. Untuk DB pengujian, atur DB_DATABASE/DB_URL pada proses secara eksplisit; `--env=testing` saja tidak memilih database pengujian.
3. Konfigurasi email dari sesi admin tujuan; uji kirim, buat akun latihan, buktikan bahwa akses Web/API ditahan sebelum verifikasi, buka tautan dari email, lalu buktikan akses sesudahnya. Periksa password/sesi/token pada akun latihan, tanpa mengubah password admin sebenarnya.
4. Saat online, ganti ke SMTP, gunakan pengirim terverifikasi, APP_URL HTTPS yang benar dan konfigurasi cookie/debug produksi. Lakukan uji penerimaan di lingkungan tujuan. MailHog lokal tidak menggantikan layanan email produksi.
5. Buat backup baseline skema 15 serta salinan di luar mesin, lalu buktikan restore terisolasi pada aplikasi tujuan. Arsip skema 13 tidak cocok dengan skema 15 dan ditolak; arsip lama dipertahankan untuk lingkungan kode/skema asal. Jangan menonaktifkan penjaga versi atau merotasi APP_KEY pada instalasi berisi kredensial/arsip. Ikuti [Backup & Restore](BACKUP_RESTORE.md) dan [OPERATIONS](OPERATIONS.md).

`mail_settings.payload` memakai cast terenkripsi, tersembunyi dari serialisasi model dan tidak menjadi nilai pengaturan publik/API. UI tidak menerima password tersimpan; password input tidak diingat pada draf/riwayat dan dikecualikan dari old input. Versi HMAC menghindari pengungkapan hash yang dapat dipakai menebak password SMTP. Audit tidak menyimpan rahasia atau tautan aktivasi.

Rujukan primer: [Laravel verifikasi](https://github.com/laravel/docs/blob/13.x/verification.md), [mail](https://github.com/laravel/docs/blob/13.x/mail.md), [autentikasi/sesi](https://github.com/laravel/docs/blob/13.x/authentication.md), [MailHog](https://github.com/mailhog/MailHog/blob/master/docs/CONFIG.md). [Laporan dan batas bukti TASK-034](tasks/TASK-034/REPORT.md).

Backup sumber baru skema 15 telah dibuat dengan konfirmasi manual; checksum dan seluruh digest manifest cocok. Arsip tetap privat pada instalasi sumber. Tidak memulihkan database sumber; uji restore skema 15 dan salinan di luar mesin tetap tanggung jawab penerimaan lingkungan tujuan.
