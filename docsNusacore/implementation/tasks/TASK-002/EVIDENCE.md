# Bukti TASK-002

Tanggal pemeriksaan akhir: 9 Desember 2026 (Asia/Jakarta). Semua perintah dijalankan dari akar workspace NusaCore kecuali pemeriksaan Apache yang memakai jalur program lengkap.

| Pemeriksaan | Hasil aktual |
|---|---|
| php artisan --version | Laravel Framework 13.45.0 |
| composer validate --strict | Kode keluar 0; manifest valid |
| composer check-platform-reqs | Kode keluar 0; persyaratan paket terpasang terpenuhi pada PHP 8.4.16 |
| composer audit --format=json | Kode keluar 0; advisories=[]; abandoned=[] |
| php artisan test --compact | Kode keluar 0; 3/3 lulus, 9 asersi, 1246 ms |
| php artisan route:list --json | Satu rute GET/HEAD /, nama home, middleware web |
| php vendor/bin/pint --test bootstrap/app.php config/filesystems.php routes/web.php tests/Feature/ExampleTest.php | Kode keluar 0; gaya kode lulus |
| bash docsNusacore/agent/scripts/check-plan docsNusacore/implementation/tasks/TASK-002 | Kode keluar 0; penyebutan paket terlarang ditinjau sebagai larangan tegas |
| bash docsNusacore/agent/scripts/check-report docsNusacore/implementation/tasks/TASK-002 | Kode keluar 0; struktur laporan lulus; VS tetap belum selesai |
| python docsNusacore/implementation/tasks/TASK-001/verify_documentation.py --baseline LOKASI_ZIP --expect-clean | Kode keluar 0; 21 pemeriksaan lulus, 57 tautan Markdown lokal tersedia; hasil pada DOCUMENTATION_VERIFICATION.json |
| git diff --check | Kode keluar 0; tidak ada kesalahan spasi pada perubahan terlacak |

LOKASI_ZIP pada perintah di atas memakai salinan yang tercatat dalam RECOVERY.json milik TASK-001. Bagian mesin OpenAPI, ID, kunci izin, kolom, komponen, serta manifest versi dibandingkan dengan sumber historis. Tiga folder dokumentasi lama di akar sudah tidak ada; 51 tujuan perpindahan ditemukan, tanpa kehilangan berkas. Dokumen TASK-001 yang merekam persetujuan/rencana lama tetap menyimpan jalur historisnya.

Pemeriksaan HTTP HEAD melalui http://nusacore.test memberi 200 pada /, serta 404 pada /.env, /composer.json, /docsNusacore/INDEX.md, /AGENTS.md, /register, /up, dan /storage/test. Tidak membaca isi rahasia melalui HTTP. Konfigurasi virtual host diarahkan ke public; -t menghasilkan Syntax OK dan konfigurasi dimuat ulang dengan -k restart.

Chrome memeriksa desktop 1360×595 dan emulasi seluler 390×844, lang=id, judul NusaCore, pesan Pemasangan awal berhasil, tanpa luapan horizontal dan tanpa pesan konsol kesalahan/peringatan. Tangkapan layar seluler diperiksa langsung dalam sesi; penyimpanan melalui alat Chrome ditolak oleh batas akar alat, sehingga tidak ada klaim artefak gambar tersimpan.

composer.lock dan metadata vendor berisi 110 paket; kedua paket terlarang tidak ada dan konflik Composer aktif. .env, vendor/autoload.php, dan .phpunit.result.cache diabaikan Git; nilai kunci aplikasi tidak dicatat. Berkas .htaccess akar yang ditemukan pada sesi berisi pengalihan menuju public dan dipertahankan tanpa penyuntingan.

Pengujian tahap awal gagal pada dua fitur sebelum penamaan rute/pembatasan eksposur, lalu lulus setelah perubahan. Pembacaan JSON sempat gagal karena pengodean bawaan Windows dan diperbaiki dengan UTF-8 eksplisit. Pemeriksa tautan awal hanya menemukan laporan TASK-002 yang belum ditulis; pemeriksaan akhir lulus setelah laporan tersedia.

Tidak menjalankan migrasi, pengisi data awal, koneksi aplikasi ke PostgreSQL, pemasangan Node, atau pengujian SSR Inertia. Pengujian halaman awal tidak membuktikan fungsi, otorisasi, audit, UI, atau SSR seluruh VS-001. Tidak melakukan commit/push.
