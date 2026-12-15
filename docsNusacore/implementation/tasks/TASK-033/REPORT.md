# TASK-033 — Proporsi UI dan jarak checklist

15 Desember 2026. Permintaan pengguna: telusuri seluruh UI modul dan sesuaikan proporsi komponen/huruf, terutama checkbox yang terlalu dekat dengan keterangannya. Perubahan lokal; belum dikomit/push.

Aturan `.field label` dan `.field input` sebelumnya ikut menata label pilihan dan checkbox seperti isian teks. Selector dasar kini membatasi label judul dan isian teks, sementara checklist memiliki ukuran dan tata letak sendiri. Implementasi menggunakan token dan komponen bersama yang sudah ada.

- Checkbox 18 × 18 px, jarak keterangan 12 px; label pilihan dan sel pilihan tabel menyediakan area klik minimal 44 px. Keterangan panjang membungkus, tidak menghimpit checkbox. Penugasan peran menempatkan nama dan deskripsi pada satu kolom.
- Teks utama 14 px, pendukung 13 px dan metadata isi 12 px. Isian formulir 16 px; tombol utama, penyaring dan navigasi tabel minimal 44 px. Hierarki judul, status, dialog, kartu dan menu mengikuti skala bersama.
- Kolom tabel mempertahankan lebar minimum yang terbaca, termasuk email. Pada layar kecil, isi tabel dapat digulir mendatar di dalam region yang sudah mendukung keyboard. Halaman tidak melebar.
- Judul tindakan pada matriks izin sejajar dengan checkbox. Label checkbox profil, login, token dan tampilan pribadi memakai pembungkus teks konsisten. Tiga teks rusak pada halaman token diperbaiki.

Cakupan penelusuran: dasbor, pengguna (daftar/buat/detail/edit), peran/matriks/penugasan, izin, akses efektif, profil, token, notifikasi, seluruh enam kelompok pengaturan termasuk backup, log audit/detail, log masuk/detail, impersonasi, registri modul dan kesehatan sistem. Kerangka, menu kolom, pilihan aksen, palet perintah, panduan, dialog konfirmasi, login dan halaman awal ikut diperiksa.

## Verifikasi

- `npm run typecheck` dan build client + SSR lulus. Kesalahan penutup JSX saat penyuntingan awal telah diperbaiki sebelum hasil akhir.
- Browser Chrome terisolasi melalui Playwright lokal, karena Chrome DevTools MCP tidak tersedia. Tidak memasang dependensi baru. Tampilan diperiksa pada 1440, 390 dan 320 px; animasi sidebar/dialog diselesaikan sebelum pengukuran.
- 138 pemeriksaan interaksi/geometri lulus: enam kelompok pengaturan, klik label, keyboard Space, pembatalan pilihan tabel, dialog dan menu, tampilan terang/gelap serta halaman tamu. Tidak ada error JavaScript/konsol. Pilihan tema diuji lewat UI dan dikembalikan; hanya dua PATCH preferensi, tanpa menyimpan formulir bisnis, penugasan, token atau menjalankan backup/restore.
- Inventaris halaman akhir dan hasil geometrinya ada di [BROWSER.json](BROWSER.json). Bukti screenshot/script rinci tetap privat di `storage/app/private/task033/`.
- Hash 26 berkas backend/config/test/runtime TASK-032 tetap cocok dengan snapshot sebelumnya. Bukti backend yang tidak terdampak dipertahankan; tidak mengulang suite PHP untuk perubahan presentasi ini. [Sumber akhir](SOURCE.json) memisahkan perubahan UI dari pekerjaan backup yang sudah ada.

Review dengan `frontend-ui-engineering` dan `code-review-and-quality`: tidak menambah paket, migrasi, API atau abstraksi komponen baru; callback, izin, nilai formulir dan alur konfirmasi dipertahankan. Bukti ini berlaku pada aplikasi lokal dan ukuran layar yang diperiksa, bukan pengujian semua browser/perangkat. TASK-032 tetap menunggu commit/push bersama perubahan lokal lainnya.

Pengiriman Git disetujui pengguna 15 Desember 2026 melalui instruksi "commit/push dulu bro"; perubahan disertakan dalam commit penutupan TASK-032/033. Status belum dikomit/push dan hash manifest di atas adalah snapshot sebelum pengiriman.
