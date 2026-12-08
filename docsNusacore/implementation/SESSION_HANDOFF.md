# SESSION_HANDOFF — Serah Terima Sesi

Tanggal: 9 Desember 2026 (Asia/Jakarta).

Baca [INDEX](../INDEX.md), [AGENTS](../AGENTS.md) dan [STATUS](STATUS.md). Semua dokumentasi, rencana, laporan dan bukti berada di docsNusacore; AGENTS/README akar hanya penunjuk. Manifest nusacore.json tetap di akar.

## Git dan cakupan

TASK-001 dikirim 3c702c1, TASK-002 a0f6a00. Instruksi pengguna “commit/push dulu, kemudian lanjut ke task-004 bro” telah dilaksanakan: TASK-003 dikomit/dikirim **f49188473384e9efd729d11df4183c089d5c9538**, dan origin/main diverifikasi sama. **TASK-004 selesai lokal, belum dikomit/dikirim**; pertahankan seluruh perubahan ini. Izin pengiriman TASK-003 tidak dianggap izin mengirim TASK-004 otomatis.

VS-001 dan VS-002 selesai untuk pengembangan lokal. TASK-005 / VS-003 baru kandidat dan belum dimulai. Pengguna memilih **Web + API terautentikasi (Rekomendasi)** untuk token. Keputusan nyata dan cakupan ada pada [APPROVAL](tasks/TASK-004/APPROVAL.md); [API-AUTH-001](../blueprint/contracts/API-AUTH-001.md) dan MASTER_BLUEPRINT telah diperbarui. Sasaran kinerja dan operasional cadangan tetap tertunda.

## Lingkungan dan hasil yang tersedia

Laravel 13.45.0, PHP 8.4.16, Composer 2.9.7; Inertia Laravel 3.8.0, Ziggy 2.7.0, Sanctum 4.5.0, Spatie Permission 8.6.0; React 19.3.1 / Inertia React 3.11.0; TypeScript 7.0.2, Vite 8.4.2, Tailwind 4.3.5 dan Node 24.12.0. TASK-004 tidak memasang dependensi atau mengubah lock. Wayfinder/Boost tetap dilarang/tidak terpasang.

Apache melayani public di http://nusacore.test. /login, /dashboard dan /account/tokens tersedia. Web memakai Inertia langsung/Ziggy. Masuk menormalkan surel, menolak status akun tidak sah dan membatasi percobaan; sesi/CSRF diganti dan ingat saya 14 hari. ActiveUserProvider menolak akun nonaktif/terhapus, termasuk kuki pengingat. CSP nonce/header keamanan dan halaman kesalahan Indonesia tersedia. Rahasia token menggunakan flash di luar riwayat dan no-store.

API yang tersedia hanya GET /api/v1/me, GET/POST /api/v1/auth/tokens, DELETE /api/v1/auth/tokens/{token}; wajib Bearer, kemampuan DAN izin. Sanctum guard=[] mencegah autentikasi kuki Web. Policy membatasi pemilik. Token turunan tidak memperluas kemampuan/masa berlaku token asal. Token mandiri; pencabutan tidak berantai. Tidak ada registrasi publik, csrf-cookie Sanctum, impersonasi atau CRUD pengguna baru.

PostgreSQL 14.5: nusacore dan nusacore_testing masing-masing memiliki enam migrasi. TASK-004 hanya satu migrasi tambahan dua tabel log, dengan rollback/migrasi ulang pada target pengujian sebelum data uji. Keadaan lokal: satu pengguna demo, dua peran, tiga izin token dan nol token tersisa. Log autentikasi/audit uji lokal dipertahankan; jangan dihapus otomatis. Basis data pengujian kembali tanpa data setelah transaksi.

Akun demo **demo@nusacore.test**, nama Raka Pratama, hanya izin token sendiri. Kata sandi acak tersimpan pada **NUSACORE_DEMO_PASSWORD dalam .env**; jangan mencetak/menyalinnya ke laporan atau percakapan. IdentityDemoSeeder hanya local/testing, tidak mereset kata sandi atau mengambil alih akun bentrok. Admin nyata belum dibuat; pengguna dapat menjalankan nusacore:setup interaktif dengan masukan rahasia. DatabaseSeeder mengisi peran/izin tanpa akun; jangan memakai kata sandi bawaan.

SSR NusaCore berjalan pada **127.0.0.1:13715**; metadata proses lokal yang diabaikan Git ada pada storage/app/private/ssr-process.json. Porta 13714 milik proyek lain, jangan dihentikan. Setelah build baru, restart hanya proses yang command line-nya menunjuk bootstrap/ssr/app.js workspace ini. Gunakan php artisan inertia:check-ssr; bila perlu php artisan inertia:start-ssr --no-stop-before-start. Penghentian SSR pada Windows dapat menutup koneksi lebih awal; periksa pemilik/keadaan porta, jangan mengira proses lain boleh dihentikan. Layanan otomatis/penjadwal rutin belum dipasang; heartbeat lama tetap peringatan yang sah.

## Pemeriksaan, batas dan pekerjaan berikutnya

TASK-004 lulus **39 pengujian PHP / 299 asersi**, TypeScript/build/Pint serta 30 pemeriksaan browser. Lihat [REPORT](tasks/TASK-004/REPORT.md), [EVIDENCE](tasks/TASK-004/EVIDENCE.md), TEST_RESULTS.json dan BROWSER_VERIFICATION.json pada direktori tugas. Browser membuktikan formulir masuk, CSRF, SSR/hidrasi tiga halaman, desktop/seluler/gelap, penampilan rahasia sekali tanpa riwayat, pencabutan dan penolakan sesi lama. Tangkapan tanpa rahasia memakai Chrome terisolasi/CDP karena penyimpanan berkas MCP ditolak konfigurasi akar alat; snapshot aksesibilitas MCP berhasil.

Uji otorisasi mencakup status akun, kemampuan DAN izin terkini, kepemilikan, masa berlaku, eskalasi turunan, pembatasan dan kredensial yang dicabut. Kegagalan audit membatalkan pembuatan/pencabutan token. Audit memuat dua aktor sama sebelum impersonasi; metadata aman, tanpa kredensial/hash. LoginLog hanya identitas/IP tersamar dan keluarga peramban. Penjelajahan/retensi/UI log penuh tetap VS-012/013; referensi impersonation_session_id baru menjadi FK saat tabel VS-014 tersedia. Larangan token saat impersonasi perlu diterapkan bersama VS-014, yang belum memiliki jalur aktif.

Empat operasi OpenAPI diperinci sesuai persetujuan VS-002; 16 operasi lainnya tetap rancangan. Uji kontrak membandingkan rute/metode/operationId/kemampuan dan respons HTTP. Jangan menjalankan pembanding mesin identik ZIP TASK-001 sebagai syarat skema yang sudah diperinci; simpan sebagai bukti historis pemeliharaan. Pemeriksa dokumen biasa tetap menjaga katalog dan tautan.

Tidak ada perubahan produksi/proyek lain, penggantian kunci, migrate:fresh atau penghapusan basis data. Salinan pemulihan sebelum TASK-001 tetap di luar workspace, tercatat dalam tasks/TASK-001/RECOVERY.json. Tugas berikutnya mengikuti PLAN/APPROVAL satu VS, dan commit/push sesuai instruksi pengguna berikutnya.
