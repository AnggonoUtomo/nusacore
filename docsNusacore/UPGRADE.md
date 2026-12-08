# Panduan Peningkatan Versi Cetak biru

## v1.0.1 → v1.0.2

Perubahan berfokus pada bahasa dokumentasi melalui A03. Identitas BR/NFR, CT, ADR, VS, dan keputusan teknis tetap. Tidak memerlukan migrasi basis data atau perubahan kode sumber aplikasi. Tinjau `CHANGELOG.md`, `AGENTS.md`, serta `AMENDMENT-A03.md`. Gabungkan pembaruan dokumentasi secara selektif tanpa menimpa penyesuaian produk turunan.

## v1.0.0 → v1.0.1

A02 menambahkan lima kapabilitas operasional. Aplikasi yang sudah berjalan harus merencanakan perubahan media, fitur, dan pemasangan awal melalui PLAN tersendiri serta mengujinya di lingkungan nonproduksi. Rilis dokumen tidak otomatis memodifikasi kode sumber aplikasi.

## Pemeliharaan v1.0.2 — 8 Desember 2026

Gunakan paket aktif yang telah memulihkan rincian kontrak. Bandingkan kunci izin, kolom/pengaturan, kontrak CT/UI, serta keputusan tertunda sebelum menggabungkan perubahan ke produk turunan. Pemulihan rincian bukan perubahan keputusan bisnis; ID dan operasi API tetap. Penyeragaman label laporan menjadi `Gerbang penerimaan G01–G09:` harus diterapkan bersama perubahan `agent/scripts/check-report`. Nama kolom mesin lain dipertahankan.

Dua folder versi lama dihapus dari proyek setelah dibandingkan dan dicadangkan sesuai persetujuan pengguna. Catatan perbandingan dan bukti ada pada `implementation/tasks/TASK-001/`; salinan pemulihan lokal berada di luar repositori. Tidak ada migrasi atau aplikasi yang dijalankan oleh pemeliharaan ini.

## Pemusatan dokumentasi — 9 Desember 2026

Dokumentasi utama, `blueprint`, `agent`, dan `implementation` kini berada di `docsNusacore`. Mulai dari [indeks dokumentasi](INDEX.md). Jalankan validator dari akar proyek melalui `bash docsNusacore/agent/scripts/check-plan DIREKTORI_TUGAS` dan `bash docsNusacore/agent/scripts/check-report DIREKTORI_TUGAS`. Lokasi lama dalam laporan/metadata pemulihan merupakan rekaman historis; jangan membuat kembali folder dokumentasi di akar. Pemindahan ini tidak mengubah versi atau kontrak mesin pada `nusacore.json`.
