# NEXT_TASK — Tugas Berikutnya

Diperbarui: 12 Desember 2026 (Asia/Jakarta).

**TASK-020 / VS-015 Registri/Kesehatan: bagian Web selesai lokal.** [Laporan](tasks/TASK-020/REPORT.md) PARTIAL hanya karena API ditunda A07. [Bukti](tasks/TASK-020/EVIDENCE.md), [panduan](MODULES_AND_HEALTH.md). TASK-019 sudah dikirim 28477aa.

Pengguna menyetujui commit/push TASK-020 pada 12 Desember 2026 dan meminta penjelasan sisa pekerjaan. Pengiriman disertakan dalam commit ini. Tunggu instruksi pengguna sebelum memulai TASK-021 / VS-016 Konsolidasi. Jangan otomatis memulai API, menambah kemampuan token atau menanyakan ulang penundaan API.

Pertahankan bukti 15 kasus fitur unik, 10 regresi, dua Node, tipe/Pint/build klien-SSR/render/cache rute dan browser. SOURCE_FINAL.json mencatat sumber; ulang hanya kegagalan/perubahan sumber atau lingkungan relevan. Bukti mentah mempertahankan koreksi cache izin, urutan middleware/rute, fake HTTP/version fixture, Node Symfony, koneksi antrean, stop/logout, path cache Windows dan CSS header seluler. Tidak menjalankan suite keseluruhan.

Registri menemukan sembilan manifest System dan dua Core. Kesehatan Web 5/4/0, CLI 6/3/0 dengan Node 24.12.0. Versi Node pada Web memang belum diperiksa; Web tidak memulai proses OS. Worker aktual memberi sinyal, sedangkan penjadwal/cadangan dan pengamanan produksi belum memenuhi pemeriksaan. Jangan membuat bukti palsu atau menjalankan perbaikan otomatis.

Data akhir 13 migrasi/15 pengguna/4 peran/29 izin/15 pengaturan/73 audit/132 Log Masuk/26 notifikasi/1 media/1 sesi lama selesai; token/tampilan/jobs/failed 0, testing kosong. Konfigurasi/akun-kredensial/notifikasi/log lama sama. Nilai preferensi light/quartz/tidak terlipat; metadata waktu berubah karena uji tema. Jangan reset/rotasi/seed keseluruhan/hapus log-media-sesi.

SSR 13715 PID 9012 dan queue:work database --queue=table-exports --sleep=2 --tries=1 --timeout=60 PID 9076 berjalan tersembunyi. Metadata privat diperbarui; RUNTIME.json menjadi bukti sesi ini, bukan jaminan proses tetap hidup setelah interupsi. Periksa pemilik absolut sebelum menghentikan/memuat ulang. Port 13714 proyek lain tidak disentuh; jangan gunakan queue:listen yang membuka CMD berulang.

Browser Chrome DevTools ditinggalkan pada /system/health,1440x1000,light/quartz sebagai Raka Pratama, panduan tertutup. Dua gambar aplikasi nyata telah dimuat di panduan. Cache rute hanya diuji pada artefak tersendiri yang sudah dibersihkan; tidak meninggalkan cache runtime baru.
