# Katalog Tahapan Implementasi (VS) v1.0.2

**Aturan:** Hanya satu VS boleh aktif pada satu waktu. Selesai berarti PLAN disetujui, sisi server/UI/API yang relevan, pengisi data awal, pengujian, REPORT, validator, dan serah terima telah memenuhi gerbang mutu.

| VS | Prasyarat | Hasil yang wajib diselesaikan | Gerbang utama |
|---|---|---|---|
| VS-001 — Fondasi | Tidak ada | Laravel 13 langsung pada sistem operasi, PostgreSQL, Inertia SSR, Ziggy, Sanctum, kerangka modul, `nusacore:setup --check`, pemasangan awal awal dan manifest versi | G01/G02/G06/G09 |
| VS-002 — Identitas | 001 | Masuk/keluar sesi, siklus token API, status akun, log masuk dan data demo | G03/G04/G07/G09 |
| VS-003 — Kerangka antarmuka | 002 | Bilah samping/bilah navigasi atas lengket, lipat, sebelas aksen, profil/avatar, pusat notifikasi | G05/G06 |
| VS-004 — Komponen Dasar | 003 | Token desain, lencana, avatar, dialog, kepala, kartu, keadaan kosong, kontrak Media Inti/Spatie | G02/G05/G06 |
| VS-005 — Formulir | 004 | Pola halaman/panel samping/dialog, validasi, perlindungan perubahan belum disimpan | G04/G05 |
| VS-006 — Infrastruktur Tabel | 005 | Tabel server, search/jeda pencarian, paginasi menu tarik turun, penyaring, tampilan tersimpan, ekspor dan tindakan massal | G04/G05 |
| VS-007 — Otorisasi UI | 006 | Izin penjaga autentikasi, palet perintah berikon, pintasan yang tidak berbenturan | G03/G05 |
| VS-008 — Panduan/Linimasa | 007 | Panduan bergambar, contoh, aktivitas dua aktor | G05/G07 |
| VS-009 — Manajemen Pengguna | 008 | CRUD/restore, avatar melalui Fondasi Media, sorotan baris, audit, API yang diizinkan, pengisi data awal | G02–G09 |
| VS-010 — Pengendalian Akses | 009 | Peran/izin dengan pivot ULID, pratinjau izin, API baca terbatas, peran terlindungi | G02/G03/G09 |
| VS-011 — Pengaturan Global | 010 | Registri bertipe, konfigurasi tabel, penanda fitur dan pemeriksaan sisi server, API baca yang diizinkan | G03/G04/G05/G09 |
| VS-012 — Log Masuk | 011 | Pencatatan peristiwa, tabel/penyaring/detail, retensi, API hanya-baca | G07/G09 |
| VS-013 — Log Audit | 012 | Audit dua aktor, catatan tidak dapat diedit, retensi kritis, API hanya-baca | G07/G09 |
| VS-014 — Impersonasi | 013 | Sesi 15 menit, alasan, daftar izin, banner, stop, audit, tanpa API | G03/G07 |
| VS-015 — Registri/Kesehatan | 014 | Discovery manifest, navigasi, diagnostik lanjutan hanya-baca, API metadata/status minimum | G01/G04/G09 |
| VS-016 — Konsolidasi | 015 | Pengujian menyeluruh, panduan SSR/cadangan, kompatibilitas `about/doctor`, kebijakan peningkatan versi, audit keterlacakan | G01–G09 |

## Kriteria Selesai untuk Setiap VS

1. Hasil sesuai kebutuhan BR/NFR, CT, ADR, dan PLAN yang disetujui.
2. Migrasi dan pemulihan perubahan data aman, data demo dapat dibuat ulang secara idempoten.
3. Otorisasi sisi server, uji akses ditolak, dan keadaan UI yang relevan selesai.
4. Titik akhir API hanya dibuat jika masuk Matriks Eksposur; OpenAPI dan pengujiannya sesuai.
5. Perubahan React diuji untuk SSR, hidrasi, aksesibilitas, serta tema.
6. Tidak ada Wayfinder/Boost atau kewajiban Docker; perubahan dependensi ditinjau.
7. REPORT memuat hasil aktual, kegagalan, risiko, dan status commit/push yang disetujui.
8. `check-report` lulus dan dokumen serah terima diperbarui.

**Kandidat pertama:** VS-001 boleh direncanakan, tetapi **belum otomatis disetujui untuk diimplementasikan** hanya karena cetak biru ini dirilis.
