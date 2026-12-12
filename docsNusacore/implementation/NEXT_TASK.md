# NEXT_TASK — Tugas Berikutnya

Diperbarui: 12 Desember 2026 (Asia/Jakarta).

**TASK-017 / VS-012 Log Masuk: bagian Web selesai lokal.** Penerimaan visual, hidrasi dan dua gambar panduan sudah dipenuhi melalui Chrome DevTools. Status keseluruhan VS tetap PARTIAL untuk API yang ditunda A07. [Laporan](tasks/TASK-017/REPORT.md), [bukti](tasks/TASK-017/EVIDENCE.md), [panduan](LOGIN_LOGS.md).

Instruksi terbaru pengguna membatasi kelanjutan pada penutupan TASK-017. Tunggu arahan sebelum pengiriman baru atau memulai TASK-018 / VS-013 Log Audit Web. API seluruh modul tetap ditunda; jangan menambah kemampuan token/endpoint atau menanyakan ulang keputusan yang sudah ditunda.

Implementasi awal sudah dikirim b35d3ec. Hasil penutupan berupa enam koreksi TSX, dua gambar asli serta dokumentasi/bukti masih lokal. SOURCE_FINAL.json memuat sidik sumber yang diperiksa. Bukti10 tes Log Masuk/6 regresi backend dan bukti migrasi sebelumnya tetap berlaku; penutupan menjalankan dua tes SSR komponen terdampak, tipe, build klien-SSR akhir dan render aktual. Jangan mengulang suite/build/browser yang masih valid sebagai ritual.

Browser aktif pada /system/login-logs, lebar 1440, light/quartz dan tabel bawaan. Pencarian/dua penyaring cepat/detail-kembali/CSV 8 baris/palet/pintasan/panduan/320–1440/gelap sudah dibuktikan. Gambar public/guides/log-masuk.png dan log-masuk-detail.png tersedia dan dimuat. Chrome DevTools sudah tersambung; pemeriksaan ID ekstensi bukan syarat dan tidak perlu diulang. Riwayat diagnosis MCP tetap disimpan sebagai bukti masalah sebelumnya.

Data terakhir 11 migrasi/15 pengguna/4 peran/25 izin/14 pengaturan/26 notifikasi/1 media/audit 55/login 130; basis data pengujian kosong. Konfigurasi/demo/notifikasi/log lama terjaga. Preferensi kembali light/quartz/tidak terlipat; waktu penyimpanan berubah secara sah setelah uji tema. Tidak reset, seed ulang, rotasi atau menghapus log/media. Retensi runtime hanya simulasi.

SSR 13715 PID 2348 dan pekerja database/table-exports queue:work PID 5156 diverifikasi menunjuk jalur absolut NusaCore, berjalan tersembunyi. Verifikasi proses aktual sebelum menghentikan atau memulai ulang; 13714 milik proyek lain. queue:work perlu dimuat ulang secara terarah jika kode ekspor berubah. HTTP lokal memberi peringatan Chrome saat unduh meskipun respons200; tidak mengklaim penerapan HTTPS produksi.
