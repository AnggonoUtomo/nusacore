# NEXT_TASK — Tugas Berikutnya

**Kandidat, belum dikerjakan: TASK-008 / VS-005 — Formulir.**

VS-001/002/003/004 selesai untuk pengembangan lokal; revisi autentikasi VS-002 menggunakan Fortify selesai melalui TASK-007. TASK-005 telah dikirim melalui 49f0a7d; TASK-006 dan TASK-007 selesai di workspace, belum dikomit/dikirim. Baca [integrasi Fortify](AUTHENTICATION.md) dan [laporan revisi autentikasi](tasks/TASK-007/REPORT.md). Baca [STATUS](STATUS.md), [serah terima](SESSION_HANDOFF.md), [laporan komponen/media](tasks/TASK-006/REPORT.md), [komponen dasar](UI_COMPONENTS.md) dan [fondasi media](CORE_MEDIA.md).

Susun PLAN/APPROVAL untuk tepat satu VS-005 sesuai NC-UI-002/003/010, kebutuhan validasi/perubahan belum disimpan dan G01–G09. Pakai ulang NusaConfirmDialog yang sudah dipakai pada pencabutan token, token desain, kepala, kartu, lencana, keadaan kosong dan avatar. Cakupan formulir memilih halaman/panel/dialog menurut kompleksitas serta perlindungan penutupan/navigasi; jangan membuat komponen paralel atau membuka CRUD pengguna VS-009 lebih awal.

Preferensi sidebar/tema/aksen tetap langsung melalui UiPreferencesProvider di akar React, dengan antrean per akun 150 ms dan satu PATCH asinkron/parsial ui. Pertahankan kontrol aktif, pilihan terakhir, pemulihan/coba lagi dan keadaan saat navigasi. Tanpa progress bar/toast preferensi; nama aksen Inggris mengikuti pengecualian A03. Palet/panduan awal tidak menyelesaikan VS-007/008.

Core Media siap sebagai kontrak internal, tanpa titik akhir media. Policy pemilik viewMedia/updateMedia wajib; koleksi avatar tanpa singleFile, cakram privat, transaksi/kompensasi dan pembersihan terarah. Avatar/profil tulis pengguna serta jalur unduh berizin tetap VS-009. Jangan memakai getUrl privat atau perintah media-library:clean/clear sebagai pengganti prosedur NusaCore.

Jangan mulai kode/dependensi/migrasi sebelum instruksi nyata sesuai cakupan dan check-plan. Jangan melanjutkan beberapa VS. Pengiriman TASK-006/007 dan implementasi TASK-008 menunggu instruksi pengguna berikutnya.

Pertahankan siklus token/flash sekali, CSP nonce, sesi terenkripsi, Bearer API/kemampuan DAN izin, kepemilikan dan log kritis. Keputusan token Web + API terautentikasi sudah disetujui; jangan ditanyakan ulang. Jangan migrate:fresh, mengganti APP_KEY, mereset data/log, atau menyentuh SSR proyek lain pada 13714. NusaCore memakai 13715. Dokumentasi tetap di docsNusacore. Layanan OS/produksi, cadangan dan target kinerja yang belum diputuskan tetap tertunda.
