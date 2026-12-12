# Log Masuk

Web dan API selesai untuk cakupan ini. API TASK-024 ditutup 13 Desember 2026 sesuai A08; [laporan](tasks/TASK-024/REPORT.md), [kontrak](../blueprint/contracts/API-SYSTEM-001.md). GET /login-logs dan /login-logs/{log}, kemampuan login-logs:read serta izin system.login_logs.view. IP/peramban hanya dengan izin tambahan dan tetap tersamar. Seluruh API memerlukan Bearer nyata, kemampuan DAN izin terkini serta modul aktif. Token lama tidak diperluas. Tidak ada API mutasi/ekspor baru.

Buka menu Sistem → Log Masuk (/system/login-logs). Tiga statistik menghitung 30 hari terakhir, termasuk percobaan diblokir sebagai kegagalan. Statistik tidak mengikuti penyaring tabel. Cari nama pengguna yang berhasil masuk/keluar, atau identitas tersamar; IP tersamar dapat dicari bila berizin. Pilih hasil, periode, pengguna dan sumber, atur kolom/paginasi, atau simpan tampilan pribadi. Periode bawaan 30 hari, pilihan sampai 365 hari. Klik waktu untuk membuka detail halaman biasa; Kembali mempertahankan konteks daftar.

Izin system.login_logs.view wajib pada server dan UI. system.login_logs.view_sensitive menampilkan IP tersamar dan keluarga peramban; kedua field tidak disertakan dalam props/CSV tanpa izin tersebut. Percobaan gagal/diblokir tidak memperlihatkan nama maupun ID akun. Tidak ada edit/hapus/bulk atau context mentah. Modul dan akun harus aktif. Writer Fortify mencatat empat hasil dengan identitas tersamar, IP anonim, peramban terbatas dan waktu UTC eksplisit; log historis tidak ditulis ulang.

Ekspor memerlukan system.login_logs.export serta penanda fitur login_logs.export. Pilih Ekspor → CSV atau tekan E; / memfokuskan pencarian, ? membuka panduan. Ekspor mengikuti penyaring dan kolom terlihat; lebih dari 500 baris melalui antrean table-exports, maksimal 10.000 baris/15 MiB. Berkas privat berlaku satu jam dan hanya dapat diunduh pemilik yang masih berizin. Pencabutan izin kolom sensitif memblokir unduhan lama. Waktu halaman memakai WIB, CSV berlabel UTC. Nilai berpotensi formula diberi pelindung.

Retensi mengikuti logs.login.retention_days, bawaan 180 hari. Perintah berikut hanya simulasi:

```bash
php artisan nusacore:login-logs-prune --dry-run
```

Jadwal bawaan harian juga hanya simulasi. Penghapusan nyata membutuhkan --apply dan --confirm=HAPUS_LOG_MASUK_NONKRITIS, tanpa --dry-run, serta persetujuan operasional pengguna. Hanya critical:false JSON eksplisit dan lebih tua dari batas yang memenuhi syarat; klasifikasi lain dilindungi. Per proses maksimal 1.000 baris dengan kunci/transaksi/audit; audit gagal membatalkan penghapusan. Pencatatan autentikasi tetap critical:true. Jangan menjalankan apply runtime berdasarkan tugas ini.

Seeder LoginLogDemoSeeder hanya lokal/pengujian, menambah 12 contoh stabil, tiga izin dan satu penanda global tanpa mengganti identitas/kata sandi atau log lama. Penggunaan umum tidak memerlukan seed ulang. Migrasi 2026_12_10_000010 hanya menambah dua indeks; jangan melakukan reset atau rollback isi log.

[Laporan dan batas bukti](tasks/TASK-017/REPORT.md), [bukti terarah](tasks/TASK-017/EVIDENCE.md).
