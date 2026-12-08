# NEXT_TASK — Tugas Berikutnya

**Kandidat, belum diimplementasikan:** TASK-004 / VS-002 — Identitas.

VS-001 selesai melalui TASK-002/003. Baca [STATUS](STATUS.md), [serah terima](SESSION_HANDOFF.md), serta [laporan fondasi](tasks/TASK-003/REPORT.md). Hasil TASK-003 masih lokal; hanya TASK-002 yang sudah dikirim ke origin/main melalui a0f6a00.

Siapkan PLAN pada docsNusacore/implementation/tasks/TASK-004 berdasarkan CT-001/002, kontrak API-AUTH-001, kebutuhan status akun/log masuk, serta batas eksposur token. Bahas alur masuk/keluar sesi, regenerasi sesi/CSRF, penolakan akun nonaktif/terhapus, pembatasan percobaan, siklus token Sanctum yang diizinkan, data pengembangan idempoten, dan pengujian otorisasi/SSR. Jangan membuat registrasi publik atau penerbitan token anonim. Pilihan jalur penerbitan token yang masih tertunda harus diputuskan sebelum implementasi jalur yang bergantung padanya.

Pengguna belum memberikan identitas admin nyata. Jika diperlukan, minta pengguna menjalankan nusacore:setup secara interaktif untuk memasukkan identitas/kata sandi lokal; jangan meminta kata sandi ditulis dalam percakapan atau menanam kata sandi bawaan di pengisi data awal.

Gunakan model UserManagement yang sudah memakai ULID. Jangan membuat ulang App/Models/User paralel, menjalankan migrate:fresh, mengganti kunci aplikasi, atau memakai basis data selain target yang disetujui. Jangan menghentikan layanan SSR proyek lain pada 13714; NusaCore memakai 13715. Jadwal rutin/layanan saat sistem dimulai belum terpasang.

Peroleh persetujuan sesuai cakupan sebelum implementasi dan pengiriman berikutnya. Seluruh rencana/laporan tetap di docsNusacore. Keputusan kinerja, operasional cadangan, dan kontrak yang dibekukan tetap berlaku.
