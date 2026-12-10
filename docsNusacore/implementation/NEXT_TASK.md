# NEXT_TASK — Tugas Berikutnya

Diperbarui: 10 Desember 2026 (Asia/Jakarta).

**TASK-013 / VS-009 selesai untuk pengembangan lokal**, termasuk API setelah persetujuan A04. [REPORT](tasks/TASK-013/REPORT.md), [R3_EVIDENCE](tasks/TASK-013/R3_EVIDENCE.md), [panduan pengguna](USER_MANAGEMENT.md). Hasil Web/revisi popup-gambar sudah dikirim 3d7a7db/3b4e55a; API revisi 3 belum dikomit/dikirim. Tidak ada penundaan A04 lagi.

Kandidat berikutnya **TASK-014 / VS-010 — Pengendalian Akses**, belum disetujui dan belum dimulai. Cakupan rujukan: manajemen peran/penugasan izin, pivot ULID, pratinjau izin efektif, perlindungan peran/admin aktif terakhir dan API baca yang diizinkan. Sebelum kode, baca CT-006/007/008/009 serta VS terkait, susun PLAN/APPROVAL/check-plan sesuai instruksi pengguna. Kemampuan token untuk API peran/izin harus dirumuskan secara tegas melalui keputusan kontrak jika belum tersedia; jangan memakai users:read sebagai kewenangan otomatis untuk sumber daya lain.

Pertahankan aksi/kueri/Policy bersama Web/API. Mutasi penetapan peran wajib mengikuti urutan kunci peran super-admin lalu target seperti MutateUser agar perlindungan admin terakhir tetap berlaku saat serentak. Jangan menambah API mutasi peran di luar matriks. Fitur Fortify tambahan, impersonasi, modul bisnis dan VS lain tetap di luar cakupan.

Bukti revisi 3 mencakup 21 tes unik risiko API/kemampuan/kontrak, dua regresi Web terdampak, satu build dan pemeriksaan tipe, serta enam pemeriksaan aplikasi browser. Hasil hijau Web/popup/crop/media/tabel/tema/privasi yang tidak berubah tetap berlaku. Ulang hanya jika perubahan terkait, kegagalan atau temuan baru membatalkan bukti; jangan menjalankan suite penuh untuk pembukaan/penutupan sesi.

Jangan reset DB/APP_KEY/kredensial/notifikasi/log, migrate:fresh, menghapus media/data yang sudah ada, menambah Wayfinder/Boost, atau mengulang rotasi demo. R3_DATA_BEFORE/AFTER memuat kondisi aktual: 9 migrasi/15 pengguna/2 peran/13 izin/26 notifikasi/1 media/audit 36/login 114; testing kosong. SSR NusaCore 13715 dan metadata privat harus diverifikasi terhadap command line sebelum restart, jangan sentuh 13714. Pekerja ekspor tidak perlu restart tanpa perubahan sumber yang relevan.
