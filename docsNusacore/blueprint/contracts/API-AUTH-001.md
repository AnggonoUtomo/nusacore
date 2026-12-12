# API-AUTH-001 — Siklus Token Identitas

Status: DISETUJUI untuk TASK-004 / VS-002, 9 Desember 2026, dengan perluasan A04/TASK-013 pada 10 Desember 2026 dan A08/TASK-022–026 yang selesai 13 Desember 2026. Dasar keputusan: [APPROVAL TASK-004](../../implementation/tasks/TASK-004/APPROVAL.md). Pemilik: Identity; kebutuhan BR-019/020, CT-001/002 dan batas API pada matriks tetap berlaku.

## Aktor, prasyarat dan otorisasi

Pengguna aktif dan tidak terhapus masuk melalui Web untuk membuat token pertama. API tidak menerima kata sandi atau kuki Web sebagai pengganti Bearer token. Penerbitan melalui API memerlukan token sah dengan tokens:create DAN izin system.tokens.create terkini. Semua operasi token hanya mencakup pemiliknya. Pengguna lain mendapat 404 saat mencoba mencabut token yang bukan miliknya. Modul Identity beserta fondasi UserManagement, AccessControl, LoginLog dan AuditLog harus aktif; tidak ada penanda fitur opsional untuk kemampuan identitas dasar ini.

| Operasi | Kemampuan Bearer | Policy/Gate pengguna |
|---|---|---|
| GET /api/v1/me | profile:read | identity.viewSelf, akun aktif/tidak terhapus |
| GET /api/v1/auth/tokens | tokens:read | TokenPolicy.viewAny, system.tokens.view |
| POST /api/v1/auth/tokens | tokens:create | TokenPolicy.create, system.tokens.create |
| DELETE /api/v1/auth/tokens/{token} | tokens:revoke | TokenPolicy.delete, pemilik dan system.tokens.revoke |

Web memakai aksi/kueri aplikasi yang sama, sesi Laravel dan CSRF; kemampuan Bearer tidak berlaku pada jalur Web. Tampilan daftar memerlukan system.tokens.view. Penerbitan Web juga memerlukan izin melihat agar hasil rahasia sekali dapat diterima melalui halaman tersebut. Tidak ada impersonasi API. Pengelolaan token saat impersonasi harus ditolak saat VS-014 diterapkan; VS-002 belum memiliki jalur untuk memulai impersonasi.

## Masukan, validasi dan proses

POST menerima name berupa teks setelah pemangkasan, 1–80 karakter; abilities berupa larik berurutan dengan 1–15 pengenal unik dari profile:read, tokens:read, tokens:create, tokens:revoke, profile:write, users:read, users:create, users:update, roles:read, permissions:read, settings:read, login-logs:read, audit-logs:read, modules:read, health:read sesuai A04/A08; expires_at wajib ISO 8601 dengan zona waktu, di masa depan dan paling lama 30 hari. Kemampuan yang memerlukan izin hanya dapat diterbitkan jika pengguna memiliki izin terkait. Wildcard dan pengenal lain ditolak. Token turunan API tidak boleh melampaui kemampuan maupun kedaluwarsa token asal; token asal tanpa kedaluwarsa tidak dapat menerbitkan token turunan melalui API.

Pembuatan berlangsung dalam transaksi dengan penguncian akun, pemeriksaan Policy, hash Sanctum dan audit token.created. Hasil 201 berisi data.token, data.token_type=Bearer dan data.metadata. Token bukan operasi idempoten: pengulangan POST membuat kredensial baru. Pencabutan menemukan token melalui relasi pemilik, memeriksa Policy, menulis audit token.revoked dan menghapus token dalam satu transaksi; berhasil 204 tanpa isi. Token yang sudah dicabut mendapat 404 jika dicabut lagi, dan 401 jika dipakai sebagai kredensial.

Setiap token mandiri; mencabut token asal tidak otomatis mencabut token lain yang telah diterbitkan. Batas kemampuan dan waktu berlaku tetap mengikuti batas token asal saat penerbitan. Menonaktifkan/menghapus akun atau mencabut izin berlaku pada permintaan berikutnya, termasuk token yang sudah ada.

GET daftar menerima page bilangan bulat 1–100000 dan per_page salah satu 10/25/50/100, bawaan 10. Urutan ID menurun, tanpa pencarian/penyaring tambahan. Respons data/meta/links hanya metadata milik aktor: id internal Sanctum berupa teks bilangan bulat, name, abilities, created_at, last_used_at, expires_at dan is_expired. ID pengguna tetap ULID. Tanggal respons ISO 8601 UTC; tampilan awal Web menggunakan WIB dan menyatakan zona waktu tersebut.

## Kesalahan, kerahasiaan dan audit

401 unauthenticated; 403 forbidden; 404 not_found; 422 validation_failed dengan errors; 429 too_many_requests dan Retry-After; 500 server_error tanpa kesalahan mentah. Pembatasan API 60 permintaan/menit/pengguna dan Web token 20/menit/pengguna. Pembatasan masuk: lima kegagalan per identitas/IP dan 30 per IP dalam 60 detik. Teks kesalahan berbahasa Indonesia. Masuk menormalkan surel, menolak akun tidak dikenal/nonaktif/terhapus dengan pesan sama, mengganti sesi/CSRF dan mencatat hasil tersamar. Ingat saya 14 hari; sesi tidak aktif 120 menit secara bawaan. Keluar membatalkan sesi dan mengganti CSRF.

Rahasia hanya ada pada respons pembuatan. Web memakai flash Inertia v3 yang tidak masuk riwayat peramban, dapat ditutup, dengan Cache-Control private/no-store dan penyimpanan sesi terenkripsi. API tidak mengembalikan hash, atribut pemilik internal, kata sandi, atau kuki. Log tidak memuat masukan mentah. Audit kritis menyimpan dua aktor yang sama sebelum VS-014, sumber web/api, ID token, kemampuan dan masa berlaku; tanpa nama token bebas/rahasia. Log masuk menyamarkan identitas dan IP serta hanya menyimpan keluarga peramban. Tidak ada endpoint penjelajahan log atau pembersihan otomatis pada VS-002.

## Pengujian dan keterlacakan

IdentityTest menguji sesi, pesan seragam, pembatasan, status akun, ingat saya, Web Policy dan log. IdentityTokenApiTest menguji Bearer tanpa kuki, kemampuan DAN izin, pembatasan masa berlaku, penolakan eskalasi/kepemilikan, metadata tanpa rahasia dan pencabutan. IdentityDemoTest menguji pengisi lokal berulang, tidak mereset kata sandi/menaikkan akun lama, dan penolakan produksi. Empat operasi Identity dipertahankan; A04/TASK-013 melengkapi lima operasi profil/pengguna sehingga sembilan operasi tersedia. TASK-022–026 menambahkan 11 operasi baca sistem sesuai A08; total 20 operasi terdokumentasi pada OpenAPI 1.2.0. Bukti browser/SSR dan hasil aktual terdapat dalam [laporan TASK-004](../../implementation/tasks/TASK-004/REPORT.md).


## Pelaksanaan A04 — TASK-013

[A04](../amendments/AMENDMENT-A04.md) disetujui pengguna pada 10 Desember 2026. Kemampuan baru hanya diberikan secara tegas saat penerbitan, sesuai izin terkini dan batas token asal. Token lama tidak dimigrasi. GET /me menambah version secara aditif; [API-USERS-001](API-USERS-001.md) merinci lima operasi pengguna/profil baru. Pada tahap A04, OpenAPI 1.1.0 mencakup sembilan operasi. A08 memperluasnya menjadi 1.2.0/20 operasi pada jalur /api/v1; [API-SYSTEM-001](API-SYSTEM-001.md) merinci sebelas operasi baca baru. Pilihan bawaan formulir tetap profile:read; token lama tidak dimigrasi.
