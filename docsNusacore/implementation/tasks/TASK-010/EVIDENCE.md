# Bukti TASK-010

- [PLAN](PLAN.md), [persetujuan nyata](APPROVAL.md), [laporan](REPORT.md), [panduan tabel](../../TABLES.md).
- Migrasi: [testing](MIGRATION_TESTING.json) dan [lokal](MIGRATION_LOCAL.json); pengisian ulang [idempoten](SEED_VERIFICATION.json), [snapshot akhir](DATABASE_AFTER.json).
- [Hasil perintah](TEST_RESULTS.json), tes PHP TableInfrastructureTest/TableExportTest dan Node TableComponents.test.mjs pada direktori tests proyek.
- Browser [awal sebagian](BROWSER_QUERY_INITIAL.json), [kontrol](BROWSER_CONTROLS.json), [respons lama/jaringan](BROWSER_RACE.json), [tampilan](BROWSER_VIEWS.json), [tindakan/unduhan](BROWSER_ACTIONS.json), [antrean UI](BROWSER_QUEUE.json), [regresi formulir/logout/Back](BROWSER_FORM-REGRESSION.json). Skenario dapat dijalankan melalui browser_verification.mjs dengan nama kelompok; tidak perlu mengulang yang masih berlaku.
- [Layout penyebab](LAYOUT_CAUSE.json), [sebelum](LAYOUT_320_BEFORE.json), [sesudah](LAYOUT_320.json); MOBILE_PROGRESS/FAILURE mencatat hasil parsial secara jujur sebelum penutupan formulir terpisah. PNG desktop akhir gelap dan seluler terang tersedia tanpa rahasia.
- [Pekerja CLI](QUEUE_VERIFICATION.json), [pekerja dan status UI](QUEUE_UI_VERIFICATION.json), [pemrosesan otomatis lokal](QUEUE_AUTO_VERIFICATION.json). [Perlengkapan bulk akhir](BROWSER_FIXTURE.json) dan percobaan awal dipertahankan; hanya notifikasi sementara terverifikasi yang dibersihkan.
- Pemeriksaan akhir dokumentasi, nilai privat dan sumber yang dipertahankan tercatat pada DOCUMENTATION_VERIFICATION/PRIVATE_VERIFICATION/PRESERVED_WORK_VERIFICATION. Tidak menyatakan log akses Apache lama bebas kata sandi lama; rotasi TASK-009 menonaktifkannya tanpa menghapus log.

QUERY/CONTROLS merekam snapshot awal 26 notifikasi/16 belum dibaca. Data aktif dapat berubah; jangan mereset status pengguna untuk mengulang bukti historis ini. Skenario ACTIONS sengaja memerlukan perlengkapan sementara baru dan pembersihan eksplisit, bukan skrip yang diputar ulang sebagai ritual.
