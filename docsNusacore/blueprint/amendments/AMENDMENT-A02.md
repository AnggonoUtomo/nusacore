# Amendemen A02 — Penyempurnaan Fondasi Operasional

**Status:** Disetujui pengguna; berlaku pada NusaCore v1.0.1 dan tetap dipertahankan dalam v1.0.2.

1. **Pemasangan awal:** `nusacore:setup` interaktif; `--check` hanya memeriksa prasyarat. Periksa lingkungan eksekusi, PostgreSQL, penyimpanan, SSR, penjadwal; minta konfirmasi sebelum migrasi dan pembuatan super-admin pertama. Tidak memasang OS/lingkungan eksekusi otomatis, tidak mencatat rahasia, dan aman diulang.
2. **Diagnostik lanjutan:** perluas Kesehatan Sistem dengan versi lingkungan eksekusi, basis data, SSR, antrean, penjadwal, penyimpanan/cakram, cadangan terakhir yang terverifikasi, dan konfigurasi keamanan. Gunakan status sehat/peringatan/kritis; informasi sensitif disaring dan tidak ada perbaikan otomatis.
3. **Fondasi media:** bungkus Spatie Media Library dalam kontrak `Core/Media`; validasi berkas, pengaturan privat/publik, hak unduh, metadata, penggantian aman, dan adaptor penyimpanan lokal atau S3/MinIO opsional. Avatar menjadi pemakai pertama, tanpa ruang kerja pengelola media baru.
4. **Penanda fitur:** registri kode menyimpan nama, nilai awal, izin edit, dan dependensi. Nilai pengganti disimpan pada Pengaturan Global bertipe. Fitur efektif hanya bila modul aktif **dan** fitur aktif **dan** pengguna memiliki izin. Penanda fitur tidak boleh menggantikan hak akses.
5. **Kebijakan peningkatan versi:** manifest versi fondasi/cetak biru/skema, `nusacore:about`, `nusacore:doctor`, changelog, matriks kompatibilitas, dan panduan penggabungan perubahan secara manual. Dilarang menimpa kode khusus aplikasi turunan otomatis.

**Penambahan ID:** BR-106–130; NFR-021–028; CT-023–027; ADR-024–028. **Jumlah VS tetap 16:** VS-001, 004, 009, 011, 015, dan 016 diperluas. **Komponen UI tetap 15**, dan Matriks Eksposur REST API tidak berubah.

**Bukti wajib:** pemasangan awal tanpa perubahan/aman diulang, diagnostik tidak membocorkan rahasia, media menolak berkas atau akses ilegal, URL fitur nonaktif ditolak sisi server, serta pemeriksaan peningkatan versi tidak mengubah kode sumber. Setiap risiko dan kegagalan diuji pada VS terkait.
