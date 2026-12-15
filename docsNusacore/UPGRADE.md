# Panduan Peningkatan Versi

## Implementasi fondasi dan aplikasi turunan — TASK-021

Versi fondasi, cetak biru dan skema berbeda. Saat konsolidasi: 1.0.0 / 1.0.2 / 13. Metadata skema sebelumnya 1 dikoreksi ke baseline 13 migrasi yang sudah ada; tidak ada migrasi baru pada TASK-021. Angka ini bukan jumlah tabel dan bukan instruksi memigrasikan ulang. Perubahan skema berikutnya harus ditinjau bersama migrasi, baseline kode ApplicationVersion dan manifest, bukan diperbarui otomatis dari database.

1. Catat commit/versi asal dan tujuan serta perubahan khusus aplikasi. Baca changelog, kontrak, matriks kompatibilitas dan risiko versi.
2. Jalankan about dan doctor hanya baca; selidiki kegagalan. doctor sebelum migrasi tujuan dapat menolak skema tertunda: ini pemblokiran yang diharapkan dan tidak memicu perbaikan otomatis. Jangan sekadar mengubah nomor agar lulus.
3. Tinjau diff/lockfile, BR/CT/ADR dan migrasi pada lingkungan uji. Gabungkan commit secara manual; pertahankan merek, modul dan kode khusus pelanggan. Jangan menyalin .env, storage runtime atau identitas/demo workspace. Jangan composer update atau npm update sebagai bagian peningkatan otomatis.
4. Buat cadangan DB/media dan simpan APP_KEY/konfigurasi secara privat. Uji pemulihan ke target terpisah, cocokkan data/media lalu uji aplikasi. Cadangan harus dapat dibaca dengan alat/kunci yang disimpan terpisah.
5. Setelah persetujuan jendela pemeliharaan, pasang versi terkunci, jalankan hanya migrasi yang telah ditinjau dan bangun aset bila berubah. Catat versi yang diterapkan. Muat ulang hanya layanan milik aplikasi dan periksa SSR/antrean/penjadwal.
6. Jalankan doctor dan pengujian integrasi/otorisasi yang terdampak. Gunakan bukti lama yang masih sah. Jika gagal, hentikan pengiriman; pulihkan kode/aset dan data menurut rencana yang telah dilatih. Jangan melakukan rollback schema pada data aktif tanpa kajian keamanan data.

Prosedur ini manual dan tidak menyediakan tombol/perintah pembaruan kode pelanggan. Penerapan produksi, penggantian versi PostgreSQL dan reset/retensi data memerlukan persetujuan terpisah. Detail [operasional](implementation/OPERATIONS.md).

## Riwayat peningkatan dokumen cetak biru

## v1.0.1 → v1.0.2

Perubahan berfokus pada bahasa dokumentasi melalui A03. Identitas BR/NFR, CT, ADR, VS, dan keputusan teknis tetap. Tidak memerlukan migrasi basis data atau perubahan kode sumber aplikasi. Tinjau `CHANGELOG.md`, `AGENTS_NusaCore.md`, serta `AMENDMENT-A03.md`. Gabungkan pembaruan dokumentasi secara selektif tanpa menimpa penyesuaian produk turunan.

## v1.0.0 → v1.0.1

A02 menambahkan lima kapabilitas operasional. Aplikasi yang sudah berjalan harus merencanakan perubahan media, fitur, dan pemasangan awal melalui PLAN tersendiri serta mengujinya di lingkungan nonproduksi. Rilis dokumen tidak otomatis memodifikasi kode sumber aplikasi.

## Pemeliharaan v1.0.2 — 8 Desember 2026

Gunakan paket aktif yang telah memulihkan rincian kontrak. Bandingkan kunci izin, kolom/pengaturan, kontrak CT/UI, serta keputusan tertunda sebelum menggabungkan perubahan ke produk turunan. Pemulihan rincian bukan perubahan keputusan bisnis; ID dan operasi API tetap. Penyeragaman label laporan menjadi `Gerbang penerimaan G01–G09:` harus diterapkan bersama perubahan `agent/scripts/check-report`. Nama kolom mesin lain dipertahankan.

Dua folder versi lama dihapus dari proyek setelah dibandingkan dan dicadangkan sesuai persetujuan pengguna. Catatan perbandingan dan bukti ada pada `implementation/tasks/TASK-001/`; salinan pemulihan lokal berada di luar repositori. Tidak ada migrasi atau aplikasi yang dijalankan oleh pemeliharaan ini.

## Pemusatan dokumentasi — 9 Desember 2026

Dokumentasi utama, `blueprint`, `agent`, dan `implementation` kini berada di `docsNusacore`. Mulai dari [indeks dokumentasi](INDEX.md). Jalankan validator dari akar proyek melalui `bash docsNusacore/agent/scripts/check-plan DIREKTORI_TUGAS` dan `bash docsNusacore/agent/scripts/check-report DIREKTORI_TUGAS`. Lokasi lama dalam laporan/metadata pemulihan merupakan rekaman historis; jangan membuat kembali folder dokumentasi di akar. Pemindahan ini tidak mengubah versi atau kontrak mesin pada `nusacore.json`.

## Aplikasi turunan

Baseline akun/email TASK-034 menggunakan skema 15; angka 13 di rekaman konsolidasi adalah keadaan sebelumnya. [Panduan integrasi](implementation/PROJECT_INTEGRATION.md) menjelaskan pembaruan melalui remote nusacore, konflik perubahan lokal, migrasi bisnis dan kecocokan manifest/skema total. Catat revisi fondasi asal secara terpisah; jangan memulihkan arsip lama ke kode baru yang tidak cocok.
