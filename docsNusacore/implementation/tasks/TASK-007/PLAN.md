# PLAN — Revisi Autentikasi Menggunakan Fortify

Status: DISETUJUI MELALUI INSTRUKSI PENGGUNA
Task ID: TASK-007
Vertical Slice: VS-002
Versi: 1, 9 Desember 2026 (Asia/Jakarta).

## Tujuan dan pemetaan

Pengguna meminta konfirmasi paket autentikasi dan revisi ke Laravel Fortify jika belum dipakai, untuk memudahkan penambahan 2FA/fitur lain di masa depan. Pemeriksaan composer.lock/kode menunjukkan sesi Web masih ditangani AuthenticateSession/SessionController khusus, sedangkan API menggunakan Sanctum. Instruksi nyata ada pada [APPROVAL](APPROVAL.md). Ini revisi satu VS-002; kandidat formulir VS-005 dipindahkan menjadi TASK-008, tanpa implementasi formulir. TASK-006 yang telah selesai tetap dipertahankan tanpa commit/reset.

Pemetaan: BR-004/011/013/014/015/016/017/018/019/020; NFR-001/002/003/006/008/009/013/014/017/018/019/020/028; CT-001/002, regresi API-AUTH-001 dan CT token VS-002; ADR-001/002/003/004/007/008/009/017/018/021/022/023, A02/A03. Keputusan sesi Laravel pada Web dan Sanctum pada API tidak berubah; Fortify menjadi pelaksana autentikasi Web, tanpa perubahan kontrak beku atau ID.

## Hasil dan berkas

1. Pasang Laravel Fortify stabil yang mendukung Laravel 13 (metadata versi 1.45.0 telah diperiksa), melalui Composer tanpa skrip/plugin. Tinjau rencana resolusi serta kunci dependensi; jangan menaikkan paket lama tanpa kebutuhan. Verifikasi paket transitif/passkeys tidak membuka rute atau migrasi secara otomatis.
2. Gunakan pengendali/pipeline masuk serta pengendali keluar Fortify yang sebenarnya, bukan sekadar memasang paket di atas alur lama. Tampilan Auth/Login Inertia, nama rute login/login.store/logout dan pengalihan dashboard/login dipertahankan. Modul Identity memiliki pendaftaran rutenya; hanya tiga rute sesi yang telah ada, tanpa rute fitur lain.
3. Adaptasikan validasi/normalisasi surel, akun aktif/tidak terhapus, remember 14 hari, regenerasi sesi/CSRF serta batas masukan. Pertahankan pembatasan lima kegagalan per surel/IP dan 30 kegagalan per IP selama 60 detik, kunci tersamar HMAC, status 429 dan log blocked yang dibatasi. Adapter kebijakan ini dipakai bersama pipeline Fortify; hindari dua pelaksana login/kata sandi paralel.
4. Pertahankan listener Login/Failed/Logout, last_login_at dan login_logs tersamar, termasuk akun tidak dikenal/nonaktif/terhapus dengan pesan umum yang sama. Sanctum, kemampuan DAN izin, token sekali tampil, CSP, sesi terenkripsi dan middleware akun aktif tetap berlaku. Permintaan JSON ke rute Web tidak menjadi API penerbitan token publik.
5. Daftar fitur Fortify kosong untuk saat ini: registrasi publik, reset kata sandi, verifikasi surel, 2FA dan passkeys belum diaktifkan. Tidak menambah trait/kolom rahasia 2FA atau migrasi. Dokumentasikan langkah lanjutan 2FA yang membutuhkan kontrak aktivasi/pemulihan, skema, UI dan otorisasi tersendiri; paket terpasang bukan bukti 2FA sudah aktif.
6. Hapus pelaksana sesi lama setelah rute dialihkan dan regresi lulus; jangan membiarkan kode masuk ganda yang tidak digunakan. Ini secara tegas termasuk penggantian yang diminta pengguna. Aksi/domain token tetap tidak dipindahkan ke Fortify.

Berkas terdampak: composer.json/lock, config/fortify.php, app/Modules/System/Identity/{Providers,Routes,Http,Infrastructure,Application}, pengujian identitas serta docsNusacore. Frontend hanya diubah jika ada kebutuhan kompatibilitas nyata; desain/formulir login yang sudah ada dipertahankan.

## Migrasi, risiko dan pemulihan

Tidak menjalankan fortify:install yang dapat menerbitkan skema/aksi/penyedia di luar modul secara massal. Pasang konfigurasi/adaptor secara terarah, tanpa migrasi atau seed baru. Tidak mengubah kata sandi, APP_KEY, akun, izin atau menghapus log. Data TASK-006 tidak direset. Salin hash/jumlah aman sebelum/sesudah; jangan mencetak kredensial atau kuki.

Risiko utama adalah rute Fortify bertabrakan/fitur tak diminta terbuka, akun nonaktif lolos, batas percobaan berubah, validasi melemah, log ganda atau rahasia terekam, sesi tidak diputar dan regresi API. Semuanya diperiksa pada tes terkait. Bila resolusi paket membutuhkan perubahan besar yang tidak sesuai kontrak, hentikan bagian tersebut dan laporkan bukti; jangan menurunkan pengaman agar paket terpasang.

Pemulihan selektif memakai keadaan sebelum TASK-007, bukan git reset ke HEAD yang akan membuang TASK-006. Tidak melakukan commit/push tanpa instruksi baru. Basis kode TASK-005 yang telah dikirim tetap 49f0a7d; TASK-006 belum dikirim.

## Bukti yang direncanakan

- check-plan sebelum implementasi/pemasangan; tes merah yang memastikan Fortify benar-benar memiliki rute dan fitur tambahan tidak terbuka.
- Login benar/salah, masukan tidak sah/terlalu panjang, normalisasi, akun nonaktif/terhapus, remember, sesi/CSRF, logout, pembatasan identitas/IP dan penyamaran log. Uji rute registrasi/reset/2FA/passkeys tidak terdaftar dan operasi API tetap empat.
- Uji regresi Identity/kontrak/token/API dan kerangka terkait secara terfokus. Jalankan pengujian menyeluruh hanya bila perubahan dependensi/penyedia memberi risiko nyata lintas aplikasi. Build/TypeScript lama tetap berlaku jika sumber frontend tidak berubah.
- Composer audit/validate/platform, Pint, daftar rute aktual dan paket terlarang. Browser Chrome DevTools: halaman masuk SSR, pesan salah berbahasa Indonesia, masuk/keluar akun demo melalui UI dan kembali ke dasbor; rahasia tidak masuk snapshot/bukti. Catat jumlah data/log aman, REPORT/check-report dan empat dokumen serah terima.

## Sumber resmi

[Dokumentasi Laravel Fortify 13](https://laravel.com/php/docs/13.x/fortify), metadata Composer laravel/fortify stabil dan tanda tangan sumber paket yang terpasang. Pipeline serta respons login/logout memakai titik perluasan resmi paket. Jangan mengikuti petunjuk contoh yang mengaktifkan registrasi publik atau fitur lain di luar cakupan.
