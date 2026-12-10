# NEXT_TASK — Tugas Berikutnya

Diperbarui: 10 Desember 2026 (Asia/Jakarta).

**TASK-015 revisi VS-009 selesai lokal**, menindaklanjuti instruksi evaluasi pemula: menu Role & permission, istilah Email/email, dan tambah/lihat/edit pengguna berupa halaman biasa. [Laporan](tasks/TASK-015/REPORT.md), [bukti](tasks/TASK-015/EVIDENCE.md), [panduan](USER_MANAGEMENT.md). Browser berada di /system/users untuk evaluasi pengguna. Hasil dikomit/dikirim **e3ec4fe** ke origin/main sesuai instruksi terbaru.

Pengguna menginstruksikan melanjutkan langkah berikutnya setelah pengiriman. Periksa dan siapkan TASK-016 / VS-011 Pengaturan Global, termasuk batas API/kontrak, sebelum implementasi. VS-010 Web telah dikirim7d2174b dengan catatan83baec9; API tetap ditunda sesuai pilihan “Kerjakan Web dulu, tunda perluasan API”. Jangan menanyakan ulang A06 atau menerapkan roles:read/permissions:read/batas sepuluh tanpa instruksi baru.

Halaman pengguna /create, /{user}, /{user}/edit menggantikan popup sebelumnya. UserEditor berbagi bidang dan crop dengan profil dialog; Policy, avatar privat, versi, draf nonrahasia dan guard tetap. Konteks daftar hanya menuju rute lokal; query konteks tidak masuk atribut mutasi. A03/A05/AGENTS kini memuat istilah dan pengecualian pola terbaru. Periksa mockup sebelum pekerjaan UI, dengan instruksi terbaru pengguna sebagai acuan utama bila berbeda.

Bukti delapan PHP/114 asersi, lima Node, tipe/build/Pint dan browser terarah sudah lulus; jangan ulang sebagai ritual. Data9 migrasi/15 pengguna/4 peran/19 izin/26 notifikasi/1 media/audit46/login116, token/view/jobs/failed0, testing kosong. Akun contoh dipulihkan identitasnya dan tetap nonaktif tanpa peran. Jangan reset DB/APP_KEY/kredensial/notifikasi/log/media atau seed ulang. SSR13715 dan metadata privat diverifikasi sebelum restart; jangan sentuh13714. Pekerja ekspor tidak perlu restart tanpa perubahan relevan. Produksi/p95/seluruh konkurensi belum diklaim.
