# NEXT_TASK — Tugas Berikutnya

**Kandidat, belum dikerjakan:** TASK-005 / VS-003 — Kerangka antarmuka.

VS-001 dan VS-002 selesai. TASK-003 telah dikirim f491884; TASK-004 selesai lokal dan belum dikomit/dikirim. Baca [STATUS](STATUS.md), [serah terima](SESSION_HANDOFF.md) dan [laporan identitas](tasks/TASK-004/REPORT.md). Jangan menganggap perubahan TASK-004 sudah ada di remote.

Sebelum tugas berikutnya, susun PLAN/APPROVAL TASK-005 untuk tepat satu VS-003 sesuai WORKSPACE_SPEC, kontrak komponen, BR/NFR terkait serta A02/A03. Kerangka ini mencakup bilah samping/navigasi atas lengket, lipat, sebelas aksen, profil/avatar dan pusat notifikasi sesuai batas VS; rincian dependensi media harus mengikuti kontrak tanpa mengambil alih seluruh VS-004/009. Peroleh instruksi lanjut/persetujuan sesuai cakupan dan jalankan check-plan sebelum kode/dependensi/migrasi. Jangan mulai beberapa VS sekaligus.

Pertahankan IdentityLayout hanya sebagai dasar sementara identitas; alihkan kebutuhan lintas halaman ke lapisan bersama saat VS-003 dikerjakan. Alur masuk/keluar, token, flash rahasia sekali, CSP nonce, sesi terenkripsi, Bearer API dan Policy sisi server tidak boleh mengalami regresi. Pengelolaan token saat impersonasi wajib ditolak saat VS-014 diterapkan.

Pengguna telah memutuskan jalur token Web + API terautentikasi dalam TASK-004; tidak perlu menanyakan ulang keputusan itu. Sasaran kinerja/operasional cadangan tetap belum diputuskan. Admin nyata belum dibuat; jangan meminta kata sandi dalam percakapan. Akun demo lokal terbatas tersedia dengan kata sandi lingkungan privat, tanpa kata sandi bawaan publik.

Gunakan model UserManagement/AccessControl yang sudah ada, bukan model pengguna paralel. Jangan menjalankan migrate:fresh, mengganti APP_KEY, menghapus log kritis atau menghentikan SSR proyek lain pada 13714. NusaCore memakai 13715. Seluruh dokumentasi baru tetap di docsNusacore. Pengiriman berikutnya mengikuti izin tersendiri.
