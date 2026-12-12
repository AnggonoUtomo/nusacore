# Log Audit Web

Web dan API selesai untuk cakupan ini. API TASK-025 ditutup 13 Desember 2026 sesuai A08; [laporan](tasks/TASK-025/REPORT.md), [kontrak](../blueprint/contracts/API-SYSTEM-001.md). GET /audit-logs dan /audit-logs/{log}, kemampuan audit-logs:read serta izin system.audit.view. Detail berisi perubahan yang disaring, tanpa JSON mentah. Seluruh API memerlukan Bearer nyata, kemampuan DAN izin terkini serta modul aktif. Token lama tidak diperluas. Tidak ada API mutasi/ekspor baru.

Tiga kartu menampilkan aktivitas, perubahan data dan tindakan sensitif dalam 30 hari terakhir. Statistik tidak mengikuti penyaring tabel. Tindakan sensitif mencakup catatan yang dilindungi dari retensi otomatis, termasuk klasifikasi yang belum dikenal.

Tabel menggunakan `system.audit_logs`, pencarian literal, urutan waktu, paginasi dan tampilan tersimpan pribadi. Penyaring modul, periode, aktor, kejadian dan subjek diperiksa server. Periode bawaan 30 hari, maksimum 365 hari; pilihan aktor dibatasi 100 akun yang terkait audit. Nama aktor efektif ikut dicari. Subjek bebas dan JSON mentah tidak menjadi bahan pencarian atau respons. Metadata modul/kejadian/subjek yang belum dikenal ditampilkan dengan label aman.

Sesuai mockup, **Lihat perubahan** membuka dialog baca saja. Parameter `detail` wajib ULID; permintaan Inertia parsial tetap memerlukan izin. Dialog mempertahankan penyaring dan mengembalikan fokus ke pemicu ketika ditutup. Dua aktor, waktu, sumber, subjek aman dan referensi sesi yang sah ditampilkan. Catatan dua aktor demo bukan sesi impersonasi aktif. Catatan tidak memiliki rute edit/hapus; model menolak penyuntingan catatan tersimpan dan penghapusan biasa.

`system.audit.view` memerlukan akun aktif dan modul/dependensi aktif. `system.audit.export` terpisah, dengan penanda `audit_logs.export`. Penanda tidak memberikan izin. Linimasa akun sendiri tetap dibatasi keterlibatan akun; modul audit yang nonaktif juga menutup linimasa itu. Rincian hanya memuat perubahan yang masuk daftar izin berdasarkan kejadian. Status aktif dan angka ekspor ditampilkan secara bertipe; nilai pribadi, daftar bebas, pengaturan serta rahasia tetap disamarkan. Tidak ada izin untuk membuka JSON mentah.

CSV memakai penyaring, kolom dan kueri aman yang sama. Waktu halaman WIB; header CSV UTC. Batas bersama 10.000 baris/15 MiB, antrean di atas 500 baris, penyimpanan privat dan tautan maksimal satu jam. Izin diperiksa saat meminta, membangun dan mengunduh; formula spreadsheet dilindungi. Pekerja memakai `queue:work database --queue=table-exports --sleep=2 --tries=1 --timeout=60` tersembunyi. Muat ulang pekerja secara terarah setelah kode ekspor berubah. HTTP lokal menghasilkan peringatan unduhan Chrome; penerapan produksi memerlukan HTTPS sesuai runbook.

## Retensi dan data

`php artisan nusacore:audit-logs-prune` dan `--dry-run` hanya simulasi. Jadwal harian pukul 02.30 juga hanya simulasi. Retensi membaca `logs.audit.retention_days`, bawaan 365 hari. Penghapusan memerlukan opsi apply dan konfirmasi `HAPUS_LOG_AUDIT_NONKRITIS`; pengoperasian runtime harus disetujui terpisah.

Hanya kejadian `notifications.marked_read` atau `tables.exported` dari `ApplicationShell`, `context.critical` bernilai JSON false secara eksplisit, aktor asli/efektif sama dan tersedia, tanpa referensi impersonasi, serta lebih tua dari batas yang memenuhi syarat. True/null/hilang/tipe asing, akses, keamanan, impersonasi dan kejadian tidak dikenal selalu dilindungi. Maksimal 1.000 catatan per proses, kunci/transaksi dan audit kritis hasil pembersihan; kegagalan audit membatalkan penghapusan. Tidak ada penghapusan runtime pada TASK-018.

Migrasi hanya menambah indeks `(created_at,id)` di samping dua indeks kontrak yang sudah ada. `AuditLogDemoSeeder` khusus lokal/pengujian menambahkan 12 contoh berpenanda stabil dan tidak menimpa log lama, akun, password atau media. Izin ekspor dan satu pengaturan penanda ditambahkan secara aditif. Jangan memakai seed keseluruhan untuk menerima perubahan ini.

Panduan mengambang bergambar, palet Ctrl+K, pencarian `/`, ekspor `E` dan panduan `?` mengikuti izin server. Gambar aplikasi nyata tersedia di `public/guides/log-audit.png`.

[Rencana](tasks/TASK-018/PLAN.md), [persetujuan](tasks/TASK-018/APPROVAL.md), [laporan](tasks/TASK-018/REPORT.md), [bukti](tasks/TASK-018/EVIDENCE.md).

## Integrasi Spatie Activitylog — TASK-021

Penulisan audit kini melalui RecordAudit dan SpatieAuditAction dengan spatie/laravel-activitylog5.1.7. Adaptor memetakan payload yang sudah disaring ke audit_logs yang sama, mempertahankan ULID, dua aktor, JSON aman dan log lama; tidak ada activity_log kedua atau migrasi data. Penyimpanan wajib sinkron pada transaksi yang sama meskipun buffering paket diubah; logging gagal/nonaktif membatalkan perubahan domain. activitylog:clean serta aksi pembersihan generik paket ditolak agar tidak melewati retensi kritis. Pembersih terarah yang dijelaskan di atas tetap memerlukan persetujuan penerapan. [Laporan dan bukti](tasks/TASK-021/REPORT.md).
