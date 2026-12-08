# SESSION_HANDOFF — Serah Terima Sesi

Tanggal: 9 Desember 2026 (Asia/Jakarta).

Mulai dari [INDEX](../INDEX.md) dan [AGENTS](../AGENTS.md). Dokumentasi, alur kerja, templat, skrip dan catatan implementasi berada di docsNusacore. AGENTS/README akar hanya penunjuk; nusacore.json tetap manifest mesin di akar.

## Git dan cakupan

TASK-001 selesai pada 3c702c1. Pengguna kemudian meminta “commit/push dulu bro, kemudian lanjut task berikutnya”. TASK-002 dikomit/dikirim terlebih dahulu melalui **a0f6a009a2c5084e3d4106fa13a5c6e872bb0bb6**, dan origin/main diverifikasi pada hash itu. Instruksi lanjut dicatat sebagai persetujuan TASK-003 / VS-001 dalam PLAN/APPROVAL. **TASK-003 selesai lokal, belum dikomit/dikirim.** Jangan menghilangkan perubahan ini atau menganggap semuanya sudah berada di remote.

VS-001 selesai untuk fondasi pengembangan lokal. Tugas berikutnya kandidat TASK-004 / VS-002, belum dikerjakan. Baca [REPORT](tasks/TASK-003/REPORT.md) serta [EVIDENCE](tasks/TASK-003/EVIDENCE.md) sebelum melanjutkan.

## Lingkungan yang siap

Laravel 13.45.0, PHP 8.4.16, Composer 2.9.7; Inertia Laravel 3.8.0, Ziggy 2.7.0, Sanctum 4.5.0, Spatie Permission 8.6.0; React 19.3.1 dan Inertia React 3.11.0; TypeScript 7.0.2, Vite 8.4.2, Tailwind 4.3.5; Node 24.12.0. Composer/npm lock tersedia. Wayfinder/Boost tidak terpasang dan konflik Composer tetap berlaku. Jangan memakai starter kit yang membawa paket terlarang.

http://nusacore.test menggunakan Apache dengan akar public. Halaman Inertia berbahasa Indonesia memakai rute home dan Ziggy. Bundel klien/SSR sudah dibangun. SSR lokal berjalan pada **127.0.0.1:13715**, hanya antarmuka loopback; porta 13714 milik proyek lain dibiarkan. Setelah memulai sesi baru, periksa inertia:check-ssr; bila berhenti dan porta bebas, jalankan php artisan inertia:start-ssr --no-stop-before-start pada terminal tersendiri. Proses ini belum didaftarkan sebagai layanan sistem operasi. Pada Windows, perintah penghentian pustaka dapat menampilkan kegagalan karena koneksi ditutup ketika layanan berhenti; periksa keadaan layanan sebelum memulai ulang, jangan menghentikan proses lain.

PostgreSQL 14.5 berisi dua basis data baru nusacore/nusacore_testing yang dibuat setelah pemeriksaan awal membuktikan keduanya belum ada. Lima migrasi diterapkan pada keduanya; rollback/migrasi ulang diuji hanya pada basis data pengujian baru. Keadaan nusacore: 0 pengguna, 1 peran super-admin. Admin nyata belum dibuat. Pengujian menggunakan transaksi dan tidak meninggalkan akun contoh. Jangan mereset basis data setelah akun nyata dibuat.

Model pengguna berada di app/Modules/System/UserManagement/Infrastructure/Persistence/Models/User.php, bukan App/Models/User. Peran/izin di AccessControl; pivot dan relasi pemilik token konsisten ULID. Dua manifest/penyedia dimuat secara eksplisit melalui FoundationServiceProvider; registri penuh tetap VS-015. Pengisi data awal tidak membuat akun/kata sandi bawaan. Sesi/tembolok masih berkas dan antrean sinkron.

## Pemeriksaan dan batas

Empat belas pengujian PHP / 62 asersi lulus; TypeScript/build/Pint dan audit lulus. HTML SSR/hidrasi/interaksi, desktop/seluler/gelap, perenderan klien ketika SSR mati, serta pemulihan dibuktikan lewat Chrome terisolasi. Artefak JSON/PNG dan skrip verifikasi berada dalam TASK-003. Alat Chrome MCP macet; cadangan memakai CDP Chrome lokal dengan profil sementara, tanpa memakai profil pengguna.

nusacore:setup --check hanya-baca dan menyamarkan kesalahan. Mode mutasi perlu konfirmasi migrasi/admin secara terpisah dan menolak produksi/noninteraktif. Tahap pembuatan admin, pengulangan, pembatalan, dan kegagalan migrasi diuji. Satu schedule:run memvalidasi heartbeat, tetapi penjadwal rutin belum dipasang; bukti kedaluwarsa memberi peringatan. Jangan menyatakan seluruh layanan produksi sehat.

Tidak ada API aplikasi baru, registrasi publik, login/CRUD modul, media, fitur, audit penuh, atau peningkatan otomatis. Sanctum baru sebagai landasan token; alur HTTP menunggu VS-002 dan keputusan jalur penerbitan yang belum diputuskan. Tidak ada data produksi atau proyek lain yang diubah.

Salinan ZIP pemeliharaan sebelum TASK-001 tetap di luar proyek dan tercatat pada tasks/TASK-001/RECOVERY.json. Jalur di dalam ZIP/metadata lama bersifat historis. Seluruh kontrak, ID, dan status usulan dipertahankan.
