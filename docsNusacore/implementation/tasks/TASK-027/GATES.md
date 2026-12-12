# Penerimaan terpadu G01–G09 — 13 Desember 2026

Batas penerimaan: fondasi aplikasi pada lingkungan lokal yang terdokumentasi. Gerbang tidak menyatakan penerapan produksi, target p95 yang belum ditetapkan, atau pengujian ulang158 kebutuhan. Pemetaan 130 BR/28 NFR tetap lengkap. Laporan lama yang PARTIAL mencatat keadaan saat Web/API dipisah; penutupan akhir berada pada TASK-027.

| Gerbang | Bukti yang dipakai | Keputusan dan batas |
|---|---|---|
| G01 Arsitektur | REUSED_SOURCE.json:307 berkas lama tetap;35 jalur aditif API; about/doctor14 pemeriksaan; TASK-026 REVIEW/CLOSEOUT_CHECKS | PASS. Controller Web tetap Inertia, aksi/kueri/Policy bersama; paket terlarang tidak terpasang. Tidak ada perubahan kode produk pada TASK-027. |
| G02 Basis data | TASK-003/006/013 bukti migrasi/ULID/media; TASK-021 BACKUP_RESTORE; DATA_BEFORE/AFTER | PASS. Tidak ada migrasi; 13 migrasi sesuai metadata. Bukti pemulihan lokal 23 tabel dan 2 berkas/1 media digunakan kembali karena skema/media tidak berubah. Enam sidik lama cocok, testing kosong. |
| G03 Otorisasi | IntegratedAcceptanceTest kasus perubahan peran dan identitas Bearer; TASK-014/016/019 serta API 22–26 | PASS. Perubahan Web langsung membatasi token lama dan Web. Bearer aktor lain tidak memakai target impersonasi; cookie saja tidak cukup. Proteksi admin, media, modul/fitur dan penolakan lama digunakan kembali. |
| G04 Fungsional | Lima kasus integrasi 188 asersi; dua regresi 41 asersi; about/doctor; bukti CT sebelumnya | PASS. Peran, pengaturan, mutasi pengguna, pembacaan audit serta pembatasan lintas operasi terhubung. Hasil diagnostik jujur, tanpa perbaikan otomatis. |
| G05 UI/UX | TASK-005/008/010–020 UI/komponen/panduan/tema; TASK-026 BROWSER.md | PASS. Tampilan tidak berubah pada TASK-027. Formulir15 kemampuan desktop/320 telah diterima; bukti keadaan, papan ketik dan tema Web dipertahankan. Bukan klaim semua halaman dikunjungi ulang. |
| G06 SSR | TASK-026 TYPECHECK/BUILD/RUNTIME/BROWSER; DOCTOR.json SSR sehat; respons Inertia pada integrasi | PASS. Build final masih cocok, SSR dan heartbeat worker sehat. Bukti hidrasi/fallback/pemulihan tetap digunakan; tidak build atau restart tanpa alasan. |
| G07 Audit | Integrasi mutasi API→Web→pembacaan audit kedua jalur; TASK-021 Spatie/audit; TASK-017/018/019 retensi/dua aktor | PASS. Dua aktor/sumber benar, detail Web/API sama dan tersaring; pembacaan tidak menciptakan audit mutasi. Bukti retensi/rollback tetap berlaku; tidak membersihkan log. |
| G08 Tata kelola | PLAN/APPROVAL/CHECK_PLAN, REPORT/CHECK_REPORT, SHIPMENT.json, keterlacakan/panduan/status dan kompatibilitas | PASS. Persetujuan pengguna nyata; API dikirim 5d94c8a sebelum penerimaan. Kontrak/versi/skema/lock tidak diubah untuk membuat pemeriksaan sehat. Bukti pemulihan produksi tidak diklaim. |
| G09 API | TASK-026 kontrak 20 operasi, OpenAPI 1.2.0, token 15 dan privasi; integrasi 60 permintaan lama/baru/dua token→429; pengguna lain tetap 200 | PASS. Kemampuan+RBAC,401/403/422/429 dan batas parameter tersedia. Dua asersi404 historis diperbaiki menjadi 401/405 sesuai A08; tidak mengubah implementasi. |

Doctor mutakhir 12 sehat/2 peringatan/0 kritis. Peringatan penjadwal OS dan keamanan lokal dipertahankan. PostgreSQL 14.5 adalah lingkungan referensi lokal; dukungan vendor/server tujuan dan pemulihan produksi tetap pekerjaan penerapan terpisah.
