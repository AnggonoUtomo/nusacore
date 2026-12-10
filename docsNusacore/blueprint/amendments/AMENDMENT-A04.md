# Amendemen A04 — Kemampuan Token untuk Manajemen Pengguna

Status: DISETUJUI pengguna pada 10 Desember 2026 (Asia/Jakarta). Berlaku untuk kelanjutan API TASK-013/VS-009.

Dasar keputusan: pertanyaan eksplisit tentang empat kemampuan baru serta batas delapan dijawab “ok, setuju. lanjutkan pekerjaanmu”. Lihat [APPROVAL](../../implementation/tasks/TASK-013/APPROVAL.md).

## Alasan dan keputusan

VS-009 mengizinkan PATCH /me serta daftar/buat/detail/ubah /users melalui matriks API. API-AUTH-001 yang sudah dibekukan baru menerima empat kemampuan Identity. Menggunakan profile:read untuk mutasi profil atau administrasi pengguna akan memperluas kewenangan token lama tanpa persetujuan penerbitnya.

Ditetapkan empat kemampuan yang harus dipilih secara tegas pada token baru:

| Kemampuan | Operasi | Pemeriksaan tambahan |
|---|---|---|
| profile:write | PATCH /api/v1/me | Akun aktif, hanya profil sendiri, atribut dalam daftar izin |
| users:read | GET /api/v1/users dan /users/{user} | system.users.view |
| users:create | POST /api/v1/users | system.users.create |
| users:update | PATCH /api/v1/users/{user} | system.users.update serta perlindungan target/admin terakhir |

Empat kemampuan lama tetap bermakna sama. Daftar token menerima 1–8 kemampuan unik dari registri, menggantikan batas 1–4; wildcard tetap ditolak. Token lama tidak diberi kemampuan baru otomatis. Token turunan tetap dibatasi kemampuan dan masa berlaku token asal. Maksimum masa berlaku tetap 30 hari, autentikasi Bearer/izin terkini/kerahasiaan/audit tidak berubah.

API baru tetap hanya operasi pada matriks beku; tidak ada API hapus/pulih/massal, penugasan peran, unggahan/unduhan avatar, reset kata sandi atau impersonasi. Avatar tetap Web privat melalui Core/Media. User API hanya JSON; data profil aman dan versi konkurensi disediakan untuk mencegah pengiriman formulir lama menimpa perubahan terbaru.

## Dampak dan bukti

TokenCapabilities/validasi penerbitan/label UI serta OpenAPI dan API-AUTH-001 ditambah secara aditif sesuai keputusan ini. Uji membuktikan token lama/profile:read tidak dapat memakai operasi baru, kemampuan DAN Policy wajib, token turunan tidak menaikkan hak, dan empat operasi Identity tetap berfungsi. Bukti aktual tersedia pada laporan TASK-013 revisi 3.


GET /me memperoleh atribut version secara aditif agar PATCH /me dapat menggunakan versi terkini. Empat atribut identitas lama dan makna profile:read dipertahankan. Konflik versi memberi 409 pada API dan kesalahan formulir pada Web. Rincian antarmuka pada [API-USERS-001](../contracts/API-USERS-001.md).
