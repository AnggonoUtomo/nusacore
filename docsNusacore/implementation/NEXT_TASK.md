# NEXT_TASK — Tugas Berikutnya

Diperbarui: 10 Desember 2026 (Asia/Jakarta).

**TASK-014/VS-010: Web selesai lokal, keseluruhan PARTIAL karena API ditunda atas pilihan pengguna.** [Laporan](tasks/TASK-014/REPORT.md), [bukti](tasks/TASK-014/EVIDENCE.md), [pengendalian akses](ACCESS_CONTROL.md). Pengguna memilih “Kerjakan Web dulu, tunda perluasan API”; jangan menanyakan ulang, menerapkan A06 atau menambah kemampuan/rute API secara otomatis. Batas delapan dan sembilan operasi tetap. TASK-013 API telah dikirim df71f67; Web TASK-014 telah dikomit dan dikirim 7d2174b ke origin/main.

Belum ada instruksi melanjutkan VS lain. Tindakan berikutnya mengikuti arahan pengguna; hasil Web sudah dikirim sesuai instruksi “commit/push dulu bro”. Bila API VS-010 hendak dikerjakan kelak, rumuskan keputusan kontrak secara tegas lebih dahulu; jangan memakai users:read sebagai izin sumber daya lain.

UI berikutnya wajib memeriksa menu pada mockup yang ditautkan di AGENTS. Peran dan izin mengikuti pratinjau atas/daftar kiri/matriks kanan; dialog tambah nama saja, tanpa popup detail/edit peran. Instruksi terbaru pengguna mengesampingkan rancangan popup sebelumnya untuk menu ini.

Bukti sebelas tes fitur baru, delapan regresi, Node/tipe/build/Pint dan browser terarah telah selesai. Jangan ulang suite atau seed/reset sebagai ritual. Perbaikan baru hanya mengulang risiko yang terpengaruh. Peran uji browser sudah dibersihkan, akun contoh kembali tanpa peran dan tetap nonaktif. Data akhir 9 migrasi/15 pengguna/4 peran/19 izin/26 notifikasi/1 media/audit44/login116, testing kosong. Status akun lain yang berubah selama sesi bersama dipertahankan.

Jangan reset DB/APP_KEY/kredensial/notifikasi/log/media, menambah Wayfinder/Boost, atau mengulang rotasi demo. SSR13715 dan metadata privat diverifikasi terhadap command line sebelum restart; jangan sentuh13714. Pekerja ekspor tidak perlu restart tanpa perubahan relevan. Produksi/p95/seluruh konkurensi tetap belum diklaim.
