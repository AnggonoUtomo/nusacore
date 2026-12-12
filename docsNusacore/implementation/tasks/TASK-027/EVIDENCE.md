# Bukti TASK-027 — Penerimaan terpadu akhir

Tanggal: 13 Desember 2026 (Asia/Jakarta); basis 5d94c8a. PHP 8.4.16, Laravel 13.46.0, Node 24.12.0, PostgreSQL 14.5. Perintah PHP memakai executable absolut C:/laragon/bin/php/php-8.4.16-Win32-vs17-x64/php.exe.

| Lingkup | Perintah/artefak | Hasil aktual |
|---|---|---|
| Pengiriman API lebih dahulu | git push origin main; git ls-remote origin refs/heads/main; SHIPMENT.json | Sukses5d94c8a, HEAD lokal/remote sama, worktree bersih sebelum tugas ini. |
| PLAN/persetujuan | Git Bash check-plan TASK-027; CHECK_PLAN dan CHECK_PLAN_REFINED | Keduanya lulus struktur; revisi menjelaskan dua batas API historis yang ditemukan. |
| Pemakaian ulang sumber | REUSED_SOURCE.json dan pemeriksaan SOURCE_FINAL TASK-026 | 307 berkas lama tetap vs base Web; 134 sidik penutupan API cocok sebelum perubahan catatan penerimaan. Tidak ada perubahan produk setelah pengujian integrasi. |
| Lima integrasi baru | php vendor/phpunit/phpunit/phpunit tests/Feature/IntegratedAcceptanceTest.php; INTEGRATION_INITIAL.txt |5 kasus/188 asersi lulus pada eksekusi pertama. Tidak membuat kegagalan buatan atau mengubah produk. |
| Batas lama sebelum koreksi | PHPUnit AccessControlTest dan ModuleHealthTest --filter='test_tables_views_demo_and_api_boundaries_remain_safe\|test_health_is_read_only_permission_checked_on_partial_and_doctor_shares_checks'; LEGACY_BOUNDARIES_RED.txt |2 kasus gagal pada 404 lama, respons aktual401 sesuai API yang kini tersedia. |
| Batas lama sesudah koreksi | Perintah filter sama; LEGACY_BOUNDARIES_GREEN.txt |2 kasus/41 asersi lulus. Empat asersi diselaraskan ke 401/405; tidak memperlemah kemampuan/Policy. |
| Format | Pint empat berkas terdampak; PINT.txt | Lulus; tidak ada perubahan format lanjutan atau perilaku produk. |
| Integrasi metadata/lingkungan | php artisan nusacore:about --json; ABOUT.json |1.0.0/1.0.2/skema 13, tanpa perubahan sistem bisnis. |
| Diagnostik | php artisan nusacore:doctor --json; DOCTOR.json |12 sehat/2 peringatan/0 kritis. SSR/worker/cache/cadangan dan lima kompatibilitas sehat; penjadwal/keamanan lokal masih peringatan. |
| Data | php docsNusacore/implementation/tasks/TASK-027/runtime_snapshot.php before/after; DATA_BEFORE/AFTER | Jumlah data tetap; enam sidik pelestarian true, sembilan tabel pengujian 0, token runtime 0. |
| Tata kelola akhir | check-report; CHECK_REPORT.txt, CLOSEOUT_CHECKS.json, SOURCE_FINAL.json | Struktur laporan, tautan/sidik/sumber/paket dan keterlacakan diperiksa sebelum serah terima. |

Total pemeriksaan perilaku baru pada tugas ini:7 kasus berbeda,229 asersi lulus. Keluaran gagal tidak dibuang. Lima integrasi mencakup:
1. Web membuat/menetapkan/mengubah peran; token yang sudah ada dan pratinjau Web mengikuti izin baru.
2. Web mengubah pengaturan publik/privat; API membaca hasil publik saja dan pembacaan tidak membuat audit.
3. API membuat pengguna, Web mengubah pengguna, audit dua sumber/dua aktor dibaca identik dan aman oleh kedua antarmuka.
4. Web sedang mengimpersonasi target sementara Bearer tetap memakai identitas integrasi lain; cookie-only ditolak dan sesi Web tetap sah sampai stop.
5. Dua token satu akun bergantian memakai operasi API lama/baru; permintaan 61 ditolak 429 dengan Retry-After, akun lain tetap dapat membaca.

Bukti yang digunakan kembali: TASK-026 mencakup 22 kasus baru dan 5 regresi API, kontrak 20 operasi, validasi OpenAPI, token 15, build klien/SSR, tipe, browser desktop/320 serta cache rute terisolasi. TASK-021 mencakup kompatibilitas, Spatie/audit dan pemulihan lokal 23 tabel/2 berkas/1 media. Bukti Web/UI/SSR/fitur/media/otorisasi dan penolakan lain pada tugas pemilik tetap sesuai karena sumbernya tidak berubah. Tidak menjalankan seluruh suite, build, lint global, browser seluruh modul, pemulihan DB atau audit dependensi ulang sebagai ritual.

Data sebelum/sesudah:13 migrasi/15 pengguna/4 peran/29 izin/15 pengaturan/73 audit/134 Log Masuk/26 notifikasi/1 media/1 preferensi/1 sesi impersonasi lama selesai; token/view/jobs/failed 0. Tidak ada login browser baru pada tugas ini; fixture pengujian dibatalkan melalui transaksi. Tidak reset/rotasi/seed penuh/retensi apply/hapus log-media atau membuat token runtime.

[Gerbang G01–G09](GATES.md) memisahkan bukti baru, bukti yang dipertahankan dan batas produksi. Tidak ada klaim semua 158 kebutuhan diuji ulang atau seluruh aplikasi telah diuji beban. Doctor merujuk waktu UTC 12 Desember 18:52 yang setara13 Desember 01:52 WIB.

## Pengiriman penutupan

13 Desember 2026: pengguna secara tegas meminta “commit/push dulu bro” untuk hasil TASK-027. Seluruh426 sidik sumber/bukti cocok sebelum perubahan catatan pengiriman, sehingga7 kasus/229 asersi dan bukti lain tetap digunakan tanpa pengujian ulang. Sumber perilaku tidak diubah. Persetujuan diperbarui, calon berkas/diff/rahasia yang diketahui diperiksa, lalu commit/push ke origin/main; hasil aktual dilaporkan sesudah Git memverifikasi HEAD lokal/remote.
