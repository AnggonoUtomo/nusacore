# NEXT_TASK — Tugas Berikutnya

Diperbarui: 12 Desember 2026 (Asia/Jakarta).

**TASK-018 / VS-013 Log Audit: bagian Web selesai lokal.** Status keseluruhan PARTIAL karena API ditunda A07. [Laporan](tasks/TASK-018/REPORT.md), [bukti](tasks/TASK-018/EVIDENCE.md), [panduan](AUDIT_LOGS.md). Penutupan TASK-017 sudah dikirim b243595.

Instruksi terbaru mengizinkan satu langkah setelah pengiriman TASK-017; TASK-018 sudah dipenuhi. Tunggu arahan pengguna sebelum mengirim hasil TASK-018 atau memulai TASK-019 / VS-014 Impersonasi Web. Jangan menambah API, kemampuan token atau menanyakan ulang perluasan API selama A07.

Bukti 10 kasus audit, 8 regresi terdampak, 1 tes panduan, tipe, Pint, build klien/SSR, render dan browser tersedia. SOURCE_FINAL.json mengikat sumber akhir. Pertahankan bukti lulus; ulang hanya kasus yang berubah/gagal atau lingkungan relevan yang membatalkannya. Kekurangan lama TASK-017 sudah ditutup dan tidak perlu diuji ulang sebagai pembukaan sesi.

Browser Chrome DevTools tersambung pada /system/audit-logs, 1440 piksel, light/quartz, pilihan tabel bawaan dan panduan tertutup. Mockup Audit Log memakai dialog Lihat perubahan. Gambar aplikasi nyata public/guides/log-audit.png sudah dimuat melalui panduan.

Data akhir 12 migrasi/15 pengguna/4 peran/26 izin/15 pengaturan/69 audit/130 Log Masuk/26 notifikasi/1 media; basis data pengujian kosong. Konfigurasi, akun/kredensial dan log lama terjaga. Preferensi bernilai sama; metadata waktu simpan berubah sah setelah uji tema. Tidak reset/rotasi/seed keseluruhan/penghapusan runtime. Retensi audit dan Log Masuk terjadwal hanya simulasi.

SSR port 13715 PID 11336 dan pekerja queue:work database/table-exports PID 7504 berjalan tersembunyi. Periksa pemilik absolut proses aktual sebelum menghentikan/memuat ulang; port 13714 milik proyek lain. Worker perlu dimuat ulang terarah bila kode ekspor berubah. HTTP lokal memicu peringatan unduhan Chrome, meskipun unduhan 200; jangan mengklaim HTTPS produksi.
