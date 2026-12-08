# Gerbang Penerimaan G01–G09

| Gerbang | Bukti yang wajib tersedia |
|---|---|
| G01 — Arsitektur | Batas modul, larangan Wayfinder/Boost, Inertia tidak memakai REST internal, pemasangan awal tanpa instalasi tersembunyi |
| G02 — Basis data | Migrasi dan pemulihan perubahan, relasi ULID/Spatie, indeks, pengisi data awal berulang, penggantian media aman |
| G03 — Otorisasi | Uji akses ditolak, RBAC dan kemampuan token, perlindungan super-admin, impersonasi, penanda fitur dan media privat |
| G04 — Fungsional | Prasyarat/masukan/transaksi/kesalahan CT, idempotensi, diagnostik dan pemasangan awal aman |
| G05 — UI/UX | 15 komponen, seluruh keadaan tampilan, 11 aksen, kontras, perangkat seluler, papan ketik, dan pratinjau |
| G06 — SSR | Perenderan server, hidrasi, tidak mengakses API peramban saat perenderan, prosedur pemulihan layanan |
| G07 — Audit | Dua aktor, hasil masuk, penyamaran, larangan edit, retensi kritis |
| G08 — Tata kelola | PLAN disetujui, validator, REPORT, serah terima, kompatibilitas dan peningkatan versi manual |
| G09 — REST API | OpenAPI sesuai matriks, JSON, token dan RBAC, penolakan 401/403/422/429 |

**Format bukti:** perintah, versi lingkungan, hasil yang diharapkan, hasil aktual, status, lokasi log/artefak, serta ID BR/CT/VS. Kegagalan satu gerbang membuat VS tetap terbuka. Laporan A02 juga harus memuat BR-106–130 dan NFR-021–028 sesuai modul terdampak.
