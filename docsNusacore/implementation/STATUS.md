# STATUS — Status Pengembangan

Diperbarui: 9 Desember 2026 (Asia/Jakarta).

- Acuan tunggal: [INDEX](../INDEX.md), [AGENTS](../AGENTS.md), cetak biru v1.0.2 dengan A01/A02/A03. Kontrak dan keputusan yang dibekukan tetap berlaku.
- VS selesai: **VS-001 — Fondasi**, melalui TASK-002 dan TASK-003. VS berikutnya belum aktif; VS-002 masih kandidat.
- TASK-001: pemeliharaan dokumentasi dikomit/dikirim melalui 3c702c14ab9d7399f883cfcf0eaee7f250e83b45. Penyelesaian dokumen tidak menyelesaikan VS-016.
- TASK-002: pemasangan Laravel dan pemusatan dokumentasi dikomit/dikirim sesuai izin terbaru melalui a0f6a009a2c5084e3d4106fa13a5c6e872bb0bb6; remote origin/main dikonfirmasi pada hash tersebut.
- TASK-003: **SELESAI LOKAL**, belum dikomit/dikirim. [Laporan](tasks/TASK-003/REPORT.md) dan [bukti](tasks/TASK-003/EVIDENCE.md).
- Laravel 13.45.0 / PHP 8.4.16; Inertia Laravel 3.8.0 / React 3.11.0; React 19.3.1; Ziggy 2.7.0; Sanctum 4.5.0; Spatie Permission 8.6.0; Node 24.12.0; PostgreSQL 14.5. Lock PHP/Node tersedia, paket terlarang tidak ada.
- http://nusacore.test memakai Inertia React TypeScript, SSR dan Ziggy. SSR lokal terikat 127.0.0.1:13715. HTML awal, hidrasi, desktop/seluler/gelap, perenderan klien saat gangguan dan pemulihan diuji.
- Dua basis data lokal baru nusacore/nusacore_testing dibuat setelah dibuktikan belum ada. Lima migrasi diterapkan; migrasi/rollback/migrasi ulang pada basis data pengujian lulus. Pengguna, peran/izin, pivot dan pemilik token memakai ULID sesuai kontrak; model pengguna menjadi milik UserManagement.
- Basis data lokal berisi 0 pengguna, 1 peran awal. Admin nyata belum dibuat; nusacore:setup mendukung masukan rahasia dan konfirmasi terpisah. Tidak ada kata sandi bawaan publik.
- nusacore:setup --check hanya-baca; penjadwal yang belum memiliki bukti terbaru ditandai peringatan. Satu pemanggilan penjadwal diuji, layanan rutin sistem operasi dan proses SSR saat mulai sistem belum dipasang.
- Pengujian: 14 PHP / 62 asersi lulus; TypeScript, build, Pint dan audit dependensi lulus. Tidak ada API baru; rute aplikasi hanya home. Siklus login/token HTTP tetap VS-002, audit penuh tetap VS-013/014, komponen UI lengkap tetap VS-003–008.
- Seluruh dokumentasi berada di docsNusacore; dua folder versi lama dan direktori dokumentasi lama di akar tetap tidak ada. Manifest mesin nusacore.json tetap di akar dan nilainya tidak berubah.
- Katalog tetap 130 BR / 28 NFR / 27 CT / 28 ADR / 16 VS / 15 komponen / 11 aksen / 20 operasi OpenAPI. Sasaran kinerja, jalur penerbitan token dan operasional cadangan yang tertunda belum diputuskan.
