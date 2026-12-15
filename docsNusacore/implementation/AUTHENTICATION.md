# Autentikasi Web dengan Fortify

Sejak revisi CT-001/002 pada [TASK-007](tasks/TASK-007/REPORT.md), NusaCore memakai **Laravel Fortify 1.45.0** untuk masuk/keluar sesi Web. Sebelumnya proses itu memakai AuthenticateSession dan SessionController khusus; keduanya telah digantikan. **Sanctum tetap menangani token API eksternal**. Fortify tidak mengganti Policy/Gate, Spatie Permission atau aturan kemampuan token.

## Integrasi saat ini

IdentityServiceProvider mendaftarkan paket serta titik perluasan Fortify. Modul Identity tetap memiliki rute bernama `login` (GET), `login.store` (POST) dan `logout` (POST), langsung ke `Laravel\Fortify\Http\Controllers\AuthenticatedSessionController`. Pendaftaran rute otomatis Fortify/passkeys dinonaktifkan agar pemasangan paket tidak membuka fitur di luar kontrak. Tidak memakai `fortify:install` atau menerbitkan seluruh aksi/skema contoh.

Tampilan Auth/Login tetap Inertia React dengan SSR dan Ziggy. `Fortify::loginView` menghubungkannya ke paket. SessionLoginResponse/SessionLogoutResponse mempertahankan pengalihan ke dashboard/login, termasuk bila rute Web menerima Accept JSON; ini bukan API masuk untuk mendapatkan token.

Pipeline Fortify menjalankan pembatasan percobaan NusaCore, normalisasi nama pengguna, tahap tantangan 2FA bila kelak diaktifkan, AttemptToAuthenticate dan PrepareAuthenticatedSession milik paket. Tidak ada pelaksana verifikasi kata sandi/sesi kedua yang berjalan paralel.

| Adaptor/kebijakan | Perilaku |
|---|---|
| SessionLoginRequest | Surel dirapikan/dihurufkecilkan, wajib alamat sah maksimum 255 karakter; kata sandi wajib maksimum 1024; remember harus boolean |
| ActiveUserProvider | Pencarian kredensial, sesi dan remember menolak akun nonaktif/terhapus; pemeriksaan hash dikerjakan guard Laravel melalui Fortify |
| SessionLoginRateLimiter | Lima kegagalan per surel/IP dan 30 per IP dalam 60 detik; kunci HMAC tidak menyimpan surel/IP mentah; keberhasilan membersihkan pembatas identitas |
| EnsureSessionLoginIsNotThrottled | Mempertahankan HTTP 429/Retry-After dan log blocked terbatas satu per IP/menit |
| Listener identitas | Login/Failed/Logout memperbarui last_login_at/log masuk tersamar tepat sekali; tanpa kata sandi/token |
| Sesi | Fortify memutar pengenal sesi/CSRF sesudah masuk, keluar menghapus sesi, remember tetap 14 hari; CSP dan middleware akun aktif tetap berlaku |

Pesan autentikasi berada di `lang/id/auth.php`; pesan validasi adaptor berbahasa Indonesia. Akun tidak dikenal, nonaktif, terhapus dan kata sandi salah memberi pesan umum yang sama. Registrasi akun tetap hanya oleh admin.

## Fitur mendatang

`config/fortify.php` tetap memakai `features => []` untuk tidak membuka rute otomatis paket. **Password profil dan verifikasi email sudah tersedia melalui rute eksplisit modul Identity pada TASK-034/A12**; [pegangan akun/email](ACCOUNT_EMAIL.md) menjelaskan sesi/token, MailHog/SMTP dan kewajiban per akun. AuthenticateSession Laravel kini dijalankan sebelum ResolveImpersonation untuk memeriksa hash sesi aktor asli; ini middleware validasi sesi, sedangkan login/logout tetap dikerjakan Fortify. 2FA, passkeys, reset kata sandi melalui email dan registrasi publik belum aktif. Paket google2fa/QR/passkeys terpasang sebagai dependensi Fortify; itu bukan bukti fitur sudah tersedia.

Untuk mengembangkan 2FA nanti, buat satu rencana tersendiri yang mencakup:

1. Model/trait dan migrasi tambahan Fortify, penyembunyian/enkripsi rahasia serta kode pemulihan; tanpa mengganti APP_KEY atau kata sandi akun.
2. Konfigurasi fitur, pendaftaran rute Fortify yang relevan melalui modul Identity, konfirmasi kata sandi dan penegakan tantangan pada pipeline masuk. Pendaftaran rute eksplisit saat ini berarti menyalakan konfigurasi saja belum cukup.
3. UI Inertia untuk pendaftaran/konfirmasi TOTP, tantangan masuk, kode pemulihan dan penonaktifan yang aman; istilah/pesan Indonesia dan SSR.
4. Kebijakan remember, pemulihan akun/kehilangan perangkat, pembatasan percobaan dan audit tanpa rahasia; pengujian positif/penolakan serta pencegahan melewati tantangan. Sanctum/API tidak otomatis mendapat jalur login atau kemampuan baru.

Gunakan aksi/kontrak resmi Fortify; hindari membuat mesin TOTP/pemulihan sendiri. Registrasi publik tetap dilarang meskipun paket mendukungnya. Fitur lain memerlukan cakupan yang disetujui, bukan membuka semua fitur contoh sekaligus.

## Bukti dan pemulihan

TASK-007 lulus 64 pengujian PHP/599 asersi dan delapan pemeriksaan browser terisolasi, termasuk login salah/benar, sesi setelah muat ulang, logout dan akses terlindungi. Tiga rute sesi mengarah ke Fortify; operasi API tetap empat; daftar rute fitur tambahan kosong. Tidak ada migrasi, seed atau perubahan frontend. Bukti TypeScript/build/SSR komponen sebelumnya dipertahankan karena 56 berkas frontend/media/migrasi yang dilindungi tidak berubah.

Pemulihan harus selektif terhadap keadaan sebelum TASK-007 agar pekerjaan TASK-006 yang belum dikomit tetap utuh. Tidak mereset data atau menghapus log. Detail versi/transitif/audit/rute/data tersedia di [bukti TASK-007](tasks/TASK-007/EVIDENCE.md). Pola integrasi mengikuti [dokumentasi resmi Fortify untuk Laravel 13](https://laravel.com/php/docs/13.x/fortify) dan sumber paket terpasang.

## Riwayat dan cache setelah keluar

[TASK-009](tasks/TASK-009/REPORT.md) membuktikan sesi server sebelumnya sudah berakhir, tetapi salinan history Inertia masih bisa tampil. Invalidasi sesi/CSRF tetap Fortify; respons logout kini menandai clearHistory, cache Web privat dilarang, dan kerangka membuang salinan riwayat serta memperbarui dokumen/tab setelah identitas berakhir. HTTPS memakai enkripsi riwayat native; HTTP lokal memakai penanda/peta memori terbatas. Baca [SESSION_PRIVACY](SESSION_PRIVACY.md) untuk batas, draf, cache dokumen, tab ganda dan prosedur upgrade. Tidak ada API/alur masuk baru atau aktivasi 2FA.
