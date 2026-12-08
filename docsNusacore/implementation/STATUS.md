# STATUS — Status Pengembangan

Diperbarui: 9 Desember 2026 (Asia/Jakarta).

- Acuan tunggal: [INDEX](../INDEX.md), [AGENTS](../AGENTS.md), cetak biru v1.0.2 dengan A01/A02/A03. Dokumentasi tetap di docsNusacore; manifest mesin nusacore.json tetap di akar.
- VS selesai: **VS-001 — Fondasi** melalui TASK-002/003, dan **VS-002 — Identitas** melalui TASK-004. VS-003 belum aktif.
- TASK-001 dikomit/dikirim melalui 3c702c1; penyelesaian dokumen tidak menyelesaikan VS-016. TASK-002 dikirim a0f6a00. TASK-003 dikirim **f49188473384e9efd729d11df4183c089d5c9538**, sama dengan origin/main saat pemeriksaan.
- TASK-004 **SELESAI LOKAL, belum dikomit/dikirim**. [Laporan](tasks/TASK-004/REPORT.md), [bukti](tasks/TASK-004/EVIDENCE.md) dan [persetujuan](tasks/TASK-004/APPROVAL.md) tersedia.
- Laravel 13.45.0 / PHP 8.4.16; Inertia Laravel 3.8.0 / React 3.11.0; React 19.3.1; Ziggy 2.7.0; Sanctum 4.5.0; Spatie Permission 8.6.0; Node 24.12.0; PostgreSQL 14.5. TASK-004 tidak mengubah dependensi/lock; paket terlarang tetap tidak ada.
- http://nusacore.test/login, beranda terlindungi dan token Web tersedia; masuk/keluar, status akun, pembatasan, sesi/CSRF/ingat saya serta Policy diuji. Tidak ada registrasi publik.
- API yang tersedia: GET /api/v1/me, GET/POST /api/v1/auth/tokens, DELETE /api/v1/auth/tokens/{token}. Bearer wajib, kemampuan DAN izin pengguna terkini. Pengguna menyetujui **Web + API terautentikasi**; penerbitan anonim tetap dilarang. [Kontrak](../blueprint/contracts/API-AUTH-001.md) merinci batas kemampuan/masa berlaku.
- Enam migrasi diterapkan pada nusacore/nusacore_testing. TASK-004 hanya menambah login_logs dan audit_logs dalam satu migrasi, dengan rollback/migrasi ulang khusus basis data pengujian. ULID dan referensi pengguna tetap konsisten.
- Keadaan lokal: satu akun demo terbatas, dua peran, tiga izin token, nol token tersisa setelah pengujian. Kata sandi demo privat dalam NUSACORE_DEMO_PASSWORD pada .env. Admin nyata belum dibuat; gunakan nusacore:setup interaktif. Basis data pengujian tetap tanpa data setelah transaksi dipulihkan; log lokal dipertahankan.
- Log masuk tersamar dan audit token kritis/dua aktor tersedia. Kegagalan audit membatalkan mutasi. Penjelajahan/retensi/UI log VS-012/013 dan impersonasi VS-014 belum dibuat.
- Pengujian akhir: **39 PHP / 299 asersi**, TypeScript/build/Pint lulus; **30 pemeriksaan browser** lulus. HTML SSR/hidrasi masuk, beranda dan token; desktop/seluler/gelap, CSRF dan pencabutan diuji. CSP nonce/header keamanan serta kesalahan aman diperiksa.
- SSR lokal berjalan pada 127.0.0.1:13715; 13714 milik proyek lain. Cadangan perenderan klien/pemulihan dibuktikan TASK-003. Layanan otomatis saat sistem dimulai, penjadwal rutin dan cadangan produksi belum dipasang/diverifikasi.
- Katalog tetap 130 BR / 28 NFR / 27 CT / 28 ADR / 16 VS / 15 komponen / 11 aksen / 20 operasi OpenAPI. Empat operasi dirinci dan tersedia; 16 lainnya tetap rancangan. Sasaran kinerja tetap usulan dan operasional cadangan tetap menunggu penetapan.
