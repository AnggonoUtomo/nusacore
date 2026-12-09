# NEXT_TASK — Tugas Berikutnya

**Kandidat, belum dikerjakan: TASK-006 / VS-004 — Komponen Dasar.**

VS-001/002/003 selesai lokal. TASK-004 telah dikirim 60905e1; TASK-005 selesai di workspace dan belum dikomit/dikirim. Baca [STATUS](STATUS.md), [serah terima](SESSION_HANDOFF.md), serta [laporan kerangka](tasks/TASK-005/REPORT.md). Jangan menganggap TASK-005 sudah ada pada remote.

Susun PLAN/APPROVAL untuk tepat satu VS-004 sesuai kontrak komponen, A02/A03, CT/ADR media dan batas arsitektur. Cakupan kandidat adalah token desain/komponen dasar dan kontrak Core Media/Spatie. Periksa kembali komponen kepala/avatar/palet/panduan yang sudah dipakai VS-003 agar tidak dibuat paralel. Integrasi awal palet/panduan atas instruksi pengguna tidak menyelesaikan VS-007/008 atau linimasa. Pengguna meminta label aksen Inggris dan perubahan preferensi tanpa progress bar/toast; pertahankan keputusan ini. Preferensi kini langsung berubah dengan antrean per akun pada akar React dan penyimpanan Web asinkron parsial ui. Pertahankan kontrol aktif, pilihan terakhir, pemulihan/coba lagi dan keadaan saat navigasi; jangan mengembalikan alur yang menunggu respons server. Lihat [perbaikan kinerja](tasks/TASK-005/PERFORMANCE.md).

Jangan mulai kode/dependensi/migrasi sebelum persetujuan nyata yang sesuai dan check-plan. Unggah/ganti avatar atau profil tulis harus mengikuti kontrak media dan VS-009; jangan membuat API media generik. Tidak ada izin melanjutkan beberapa VS sekaligus.

Pertahankan siklus token, flash sekali di luar riwayat, CSP nonce, sesi terenkripsi, Bearer API, Policy server serta kepemilikan notifikasi/preferensi. Keputusan token Web + API terautentikasi sudah disetujui; jangan ditanyakan ulang. Admin nyata belum dibuat, kata sandi demo hanya pada lingkungan privat.

Jangan menjalankan migrate:fresh, mengganti APP_KEY, menghapus log kritis atau menghentikan SSR proyek lain pada 13714. NusaCore memakai 13715. Dokumentasi baru tetap di docsNusacore; pengiriman TASK-005 dan pelaksanaan TASK-006 menunggu instruksi pengguna berikutnya.
