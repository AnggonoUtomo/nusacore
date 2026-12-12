# NEXT_TASK — Tugas Berikutnya

Diperbarui:12 Desember 2026 (Asia/Jakarta).

**TASK-019 / VS-014 Impersonasi Web selesai lokal.** [Laporan](tasks/TASK-019/REPORT.md) COMPLETE karena kontraknya tanpa API; [bukti](tasks/TASK-019/EVIDENCE.md), [panduan](IMPERSONATION.md). TASK-018 sudah dikirim 2300c3e. Pengembangan API tetap ditahan A07; VS-010/011/012/013 tidak diubah menjadi COMPLETE.

Instruksi pengguna hanya mengizinkan satu langkah setelah pengiriman TASK-018; TASK-019 sudah dipenuhi. Tunggu arahan pengguna sebelum mengirim TASK-019 atau memulai TASK-020 / VS-015. Jangan menambah API/kemampuan token atau menanyakan ulang perluasan API.

Lima belas kasus fitur unik,11 regresi relevan,1 tes panduan, tipe/Pint, build klien-SSR/render dan browser lulus. Ulang hanya cakupan gagal/berubah atau lingkungan relevan yang membatalkannya; pertahankan bukti lulus pada SOURCE_FINAL.json. Rincian koreksi cookie fixture, offset tanggal, endpoint tes, narasi, kueri izin dan formulir POST terdapat di EVIDENCE.md.

Browser Chrome DevTools ditinggalkan pada /system/impersonation,1440 x 1000,light/quartz, operator Raka Pratama, form kosong/panduan tertutup. Satu sesi nyata sudah selesai; tidak ada impersonasi aktif. public/guides/impersonasi.png adalah gambar aplikasi nyata dan sudah dimuat di panduan. Tulis terkontrol diuji pada testing, notifikasi runtime tetap.

Data akhir 13 migrasi/15 pengguna/4 peran/27 izin/15 pengaturan/72 audit/131 Log Masuk/26 notifikasi/1 media;1 sesi impersonasi selesai, token/tampilan/jobs/failed 0, testing kosong. Semua enam digest preservasi sama. Jangan reset/rotasi/seed keseluruhan atau menghapus log/media/sesi sebagai pembersihan. Penjadwal penutupan tersedia, layanan OS produksi belum dipasang.

SSR port 13715 dan queue:work database --queue=table-exports --sleep=2 --tries=1 --timeout=60 berjalan tersembunyi. RUNTIME.json menyimpan PID sesi ini; periksa pemilik absolut proses aktual sebelum menghentikan/memuat ulang. Port 13714 milik proyek lain. Jangan mengganti queue:work menjadi queue:listen yang memunculkan CMD berulang. Pekerja perlu dimuat ulang bila kode ekspor berubah.
