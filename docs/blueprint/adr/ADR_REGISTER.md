# Daftar Keputusan Arsitektur (ADR) v1.0.2

Keputusan berikut telah disetujui dan **dibekukan**. Perubahan hanya melalui usulan amendemen/ADR baru beserta dampak, pengujian, dan persetujuan manusia.

| ID | Keputusan | Alasan dan konsekuensi |
|---|---|---|
| ADR-001 | Laravel 13 dan Inertia React TypeScript | Web terintegrasi melalui pengendali Inertia |
| ADR-002 | SSR dan hidrasi | Perenderan awal di server; proses Node dan keamanan hidrasi wajib diuji |
| ADR-003 | PostgreSQL dan ULID | Identitas konsisten, termasuk relasi dan pivot |
| ADR-004 | Monolit modular dengan pemodelan domain secukupnya (`DDD-lite`) | Satu penerapan dengan batas modul yang tegas |
| ADR-005 | Satu organisasi | Tidak memakai pengenal organisasi penyewa global |
| ADR-006 | Distribusi templat proyek | Dapat diturunkan/diubah merek; panduan peningkatan versi wajib tersedia |
| ADR-007 | RBAC gabungan | Definisi izin di kode, peran dikelola lewat UI |
| ADR-008 | Akun dibuat admin | Tidak ada registrasi publik |
| ADR-009 | Penghapusan sementara pengguna | Pengguna dapat dipulihkan tanpa menghapus riwayat |
| ADR-010 | Pengaturan global bertipe | Nilai, tipe, bawaan, dan validasi melalui registri |
| ADR-011 | Impersonasi terkendali | Wajib alasan, maksimum 15 menit, tindakan tulis tercantum dalam daftar izin |
| ADR-012 | Audit dua aktor | Aktor asli dan efektif selalu terlacak |
| ADR-013 | Registri Modul berbasis kode | Manifest dan dependensi modul dapat ditemukan |
| ADR-014 | 15 komponen UI dibekukan | Kontrak tampilan dan keadaan komponen stabil |
| ADR-015 | Operasi tabel di server | Tidak memuat seluruh kumpulan data ke peramban |
| ADR-016 | Konfigurasi UI global A01 | Minimum karakter, jeda pencarian, dan paginasi bertipe |
| ADR-017 | Ziggy konvensional | Rute bernama Laravel tanpa Wayfinder |
| ADR-018 | Larangan Wayfinder/Boost | Pemeriksaan paket pada rencana dan mutu |
| ADR-019 | Pengembangan langsung pada sistem operasi tanpa Docker | Pemasangan lokal terdokumentasi |
| ADR-020 | Penerapan server pelanggan/VPS | SSR, cadangan, dan pemantauan terkelola |
| ADR-021 | Persetujuan pekerjaan Codex | PLAN dan APPROVAL wajib sebelum implementasi |
| ADR-022 | Satu VS sampai selesai | Sisi server, UI, API yang diizinkan, serta tes dikerjakan bersama |
| ADR-023 | Dua antarmuka, satu logika bisnis | Web Inertia langsung; REST API eksternal menggunakan Sanctum |
| ADR-024 | Perintah pemasangan awal Artisan | Pemeriksaan tanpa perubahan dan pemasangan dengan konfirmasi |
| ADR-025 | Diagnostik sistem lanjutan | Hanya-baca, berizin, tidak memperbaiki sistem otomatis |
| ADR-026 | Fondasi media bersama | Spatie Media Library, privat sebagai bawaan, avatar pengguna pertama |
| ADR-027 | Penanda fitur dari kode | Nilai pengganti bertipe dan pemeriksaan izin sisi server |
| ADR-028 | Peningkatan versi manual | Manifest versi, diagnostik kompatibilitas, tanpa pembaruan kode sumber otomatis |

**Prosedur perubahan:** cantumkan masalah, pilihan yang dipertimbangkan, keputusan, dampak BR/CT/VS/UI/API, kompatibilitas, migrasi, pengujian, dan persetujuan. Sampai disetujui, aturan lama tetap berlaku.
