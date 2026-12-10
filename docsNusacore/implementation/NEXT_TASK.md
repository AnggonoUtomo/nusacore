# NEXT_TASK — Tugas Berikutnya

Catatan pengiriman 10 Desember 2026: hasil Web TASK-013 termasuk revisi popup/gambar telah dikomit melalui **3d7a7db** dan berhasil dikirim ke origin/main sesuai instruksi “ok, commit/push dulu, lalu lanjut ke task 13”. Bukti pengujian lama dipertahankan tanpa pengulangan; tidak ada perubahan kode/data saat pengiriman. Kelanjutan tetap API TASK-013 setelah keputusan A04; pertanyaan konkret telah dikirim ulang. Rincian pada [catatan pengiriman](tasks/TASK-013/SHIPMENT.md). Catatan belum dikirim di bawah merupakan riwayat sebelum pengiriman ini.

Catatan revisi 2 yang berlaku: tambah/lihat/edit pengguna dan edit profil kini popup tengah, dengan crop/pratinjau gambar dan kompresi WebP melalui Spatie Media Library 11.23.16/Core-Media bersama. [A05](../blueprint/amendments/AMENDMENT-A05.md) disetujui sesuai instruksi langsung; [bukti revisi 2](tasks/TASK-013/R2_EVIDENCE.md) memuat 14 PHP/95 asersi, dua Node dan 24 pengamatan browser lulus. Data akhir 15 pengguna (satu perlengkapan baru nonaktif), audit 35/login 113, media kembali 0; data/kredensial/log lama terjaga. R2_RUNTIME_FINAL berisi proses; SSR tetap 13715. Bagian API/A04 tetap menunggu keputusan terpisah, hasil belum dikomit/dikirim. Tampilan panel/halaman detail pada catatan sebelumnya merupakan riwayat.

Diperbarui: 10 Desember 2026 (Asia/Jakarta).

**Tetap TASK-013 / VS-009 — Manajemen Pengguna. Bagian Web selesai lokal; API menunggu keputusan nyata A04. Jangan pindah ke TASK-014/VS-010.**

TASK-012 sudah dikomit/dikirim melalui 6ac04b1/03e5021 sesuai instruksi “commit push lalu lanjut task berikutnya.” Instruksi yang sama mengizinkan implementasi TASK-013; tidak perlu meminta izin kelanjutan Web yang sama lagi. Hasil baru belum dikomit/dikirim dan tidak otomatis diizinkan untuk dikirim.

Baca [panduan pengguna](USER_MANAGEMENT.md), [PLAN](tasks/TASK-013/PLAN.md), [APPROVAL](tasks/TASK-013/APPROVAL.md), [REPORT](tasks/TASK-013/REPORT.md), [EVIDENCE](tasks/TASK-013/EVIDENCE.md), [STATUS](STATUS.md) dan [serah terima](SESSION_HANDOFF.md). Tabel, formulir, profil/avatar, CSV/tampilan/bulk parsial, perlindungan admin terakhir/diri sendiri/versi data, izin/audit/panduan/pintasan sudah dibuktikan pada Web. Pertahankan bukti lulus selama sumber/lingkungan terkait tidak berubah.

Langkah yang masih bergantung pada keputusan: [A04](../blueprint/amendments/AMENDMENT-A04-DRAFT.md) menambah profile:write, users:read, users:create, users:update dan maksimum delapan kemampuan token. API-AUTH-001 yang dibekukan baru menerima empat kemampuan lama. Pertanyaan pengguna asinkron sudah dikirim; diam/belum menjawab bukan persetujuan. Token lama tidak boleh mendapat hak baru otomatis. Jangan menggunakan profile:read untuk mutasi/admin.

Jika disetujui: catat kutipan nyata, sahkan amendemen dan kontrak/OpenAPI, perbarui PLAN/APPROVAL/check-plan, implementasikan hanya PATCH /api/v1/me, GET/POST /api/v1/users, GET/PATCH /api/v1/users/{user}. Gunakan aksi/Policy bersama, Bearer kemampuan DAN izin terkini, batas turunan token dan versi konflik. Uji hanya risiko API/kemampuan/kontrak yang berubah, lalu tuntaskan G09, REPORT/check-report/status. Tidak ada API hapus/pulih/massal/avatar/penugasan peran. Jika pengguna memilih tunda API, catat batas baru secara nyata; jangan mengubah status menjadi COMPLETE tanpa menyelesaikan atau menyepakati cakupan yang berubah.

Jangan reset DB/APP_KEY/kredensial/notifikasi/log, migrate:fresh, menambah Wayfinder/Boost, atau mengulang rotasi demo. Saat ini ada 12 contoh nonaktif .test dan satu perlengkapan browser nonaktif; jangan menghapus pengguna lain. Sembilan migrasi/tabel fondasi tetap, testing kosong. Proses SSR 13715 dan pekerja database/table-exports harus diverifikasi terhadap command line/CreationDate/ISO mentah; ConvertFrom-Json dapat mengubah tanggal sebelum parse. Jangan sentuh 13714.

Kelak VS-010 harus memakai urutan kunci peran super-admin lalu target yang sama ketika mengubah peran, agar perlindungan super-admin aktif terakhir tetap berlaku. Alur impersonasi/organisasi audit/pengaturan lengkap mengikuti VS masing-masing dan belum dimulai.
