# TASK-034 — Password profil dan email aktivasi selesai

15 Desember 2026. **COMPLETE lokal; belum dikomit/push.** Permintaan pengguna diterapkan setelah TASK-032/033 dikomit dan dikirim melalui **4c5eda2**; hash HEAD dan origin/main diperiksa sama. Kelanjutan sesudah interupsi mempertahankan hasil uji yang masih berlaku.

Profil kini memiliki formulir Ubah password dengan password saat ini, password baru dan konfirmasi. Kebijakan sama dengan pembuatan akun: 12–72 karakter/maksimal 72 bita, huruf besar/kecil, angka dan simbol. Password disimpan sebagai hash; sesi perangkat lain, remember token dan token API dicabut, perangkat saat ini tetap masuk. Middleware sesi berjalan sebelum impersonasi; perubahan password dilarang saat impersonasi. Password admin sebenarnya tidak diubah.

Pengaturan Global → Email & Aktivasi tersedia bagi super-system/super-admin berizin. Konfigurasi MailHog/SMTP tersimpan terenkripsi, password kosong mempertahankan nilai, penghapusan eksplisit dan versi HMAC melindungi penyimpanan serentak. Uji kirim hanya ke email admin sendiri. Password SMTP tidak masuk props/API, draf, old input atau audit; spasi password dipertahankan. SMTP jaringan mewajibkan TLS dengan verifikasi sertifikat. Akun yang sudah dibuat tetap tersimpan jika pengiriman gagal.

Aktivasi yang diaktifkan berlaku untuk akun baru/perubahan email; akun lama tidak dikunci massal. Tautan bertanda tangan terikat ID/email, memerlukan login, kedaluwarsa bawaan 60 menit dan kirim ulang dibatasi sekali per menit. Web/Bearer menahan akses sebelum verifikasi. Menonaktifkan opsi tidak membebaskan kewajiban akun yang sudah terdaftar; verifikasi tidak mengaktifkan akun yang dinonaktifkan admin. Tidak menambah registrasi publik, REST mutasi atau izin/kemampuan token baru.

## Bukti terarah

| Risiko | Hasil |
|---|---|
| Password, email, aktivasi, login, impersonasi, pengguna Web/API, pengaturan/API dan audit | Run 72 kasus: 71 lulus/939 asersi, satu ekspektasi lama salah pada peran terlindungi. Fixture tes diperbaiki tanpa melonggarkan Policy; kasus itu lulus ulang 1/1,27 asersi. Seluruh 72 kasus kini memiliki bukti lulus kumulatif. |
| Password SMTP dengan spasi | Setelah pengecualian TrimStrings, kasus khusus lulus 1/1,11 asersi. |
| Kecocokan manifest/skema dan arsip | Sesudah baseline skema menjadi 15, CompatibilityTest + BackupArchiveTest lulus 14/14,41 asersi. |
| TypeScript, client+SSR, format | Typecheck, build dan Pint lulus. SSR sumber merespons pemeriksaan kesehatan. |
| Browser Chrome terisolasi + MailHog nyata | 34 pemeriksaan lulus; tidak ada error JavaScript/konsol. Email uji/aktivasi diterima; login tertahan → tautan sah → akses berhasil. Password baru berhasil login, sesi kedua keluar, Bearer lama 401 dan token habis; sesi saat ini tetap masuk. |
| Tampilan | 1440/390/320 px tanpa overflow halaman, isian minimal 44 px; tema terang/gelap diperiksa dan preferensi admin dikembalikan. Screenshot ditinjau, tetap privat. |
| Backup sumber skema 15 | Dibuat lewat UI dengan konfirmasi manual; arsip terenkripsi 41.783 bita, checksum, versi manifest dan digest seluruh isi cocok. Tidak melakukan restore sumber. |
| Runtime | Doctor: 12 sehat/1 peringatan lokal HTTPS/debug/kuki/0 kritis. PostgreSQL 14.5, PHP 8.4.16/Laravel 13.46.0/Node 24.12.0; worker, penjadwal dan SSR sehat. |

Kegagalan awal tes RED, satu fixture API lama serta dua masalah sinkronisasi harness browser disimpan privat dan sudah diselesaikan. Tidak mengulang keseluruhan suite setelah koreksi terarah. Tidak ada paket baru atau perubahan .env/APP_KEY. Validator dokumentasi 13 pemeriksaan/1.236 tautan lokal dan git diff --check lulus. Bukti ringkas: [VERIFICATION.json](VERIFICATION.json), [sumber akhir](SOURCE.json).

## Data, operasi dan batas penerimaan

Dua migrasi aditif berada di modul GlobalSettings/UserManagement; sumber dan nusacore_testing memiliki 15 migrasi, izin tetap 29. `mail_settings.payload` terenkripsi dan `users.email_verification_required` bawaan false mempertahankan akses akun lama. Metadata kode/manifest kini skema 15; arsip skema 13 tetap dipertahankan bagi lingkungan kode/skema asal dan ditolak oleh penjaga versi saat ini. Tidak menjalankan reset atau restore database sumber.

Konfigurasi lokal telah disimpan: MailHog 127.0.0.1:1025/tanpa TLS, pengirim noreply@nusacore.test/NusaCore, aktivasi akun baru aktif. Kotak masuk lokal di http://127.0.0.1:8025. Akun latihan milik TASK-034 dihapus dengan pemeriksaan kepemilikan tepat setelah bukti tersimpan; audit dipertahankan. Akun developer terbaru, profil dan preferensi pengguna dipertahankan. Tidak mengirim email internet.

Review mandiri akhir mencakup transaksi/otorisasi ulang, pencabutan sesi/token, urutan impersonasi, email berubah, signed URL, kegagalan SMTP, penyimpanan rahasia dan dampak migrasi pada arsip. Tidak ada temuan tersisa yang menghalangi cakupan lokal ini. SMTP eksternal, pengiriman inbox/spam, reboot OS dan restore skema 15 di server tujuan belum dibuktikan; bukti restore terisolasi TASK-032 tetap historis pada skema 13.

Fondasi sudah cukup untuk dipakai ulang. Prioritas berikutnya adalah penerapan panduan integrasi per proyek, bukan menambah fitur umum tanpa kebutuhan. [Pegangan akun/email](../../ACCOUNT_EMAIL.md), [panduan templat](../../TEMPLATE_REUSE.md), [A12](../../../blueprint/amendments/AMENDMENT-A12.md).

Pengiriman TASK-034 disetujui pengguna dan disertakan dalam commit ini; [persetujuan](APPROVAL.md). Status belum dikomit/push dan SOURCE.json di atas adalah snapshot sebelum pengiriman.
