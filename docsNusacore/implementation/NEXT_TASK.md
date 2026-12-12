# NEXT_TASK — Setelah penutupan base Web

12 Desember 2026 (Asia/Jakarta). **Bagian Web TASK-021 selesai**; keseluruhan VS-016 tetap PARTIAL karena API/penerimaan terpadu ditunda A07. [Laporan akhir](tasks/TASK-021/REPORT.md) dan [bukti](tasks/TASK-021/EVIDENCE.md) adalah acuan aktif.

Pengguna sudah mengizinkan penutupan lalu commit/push; hasil TASK-021 disertakan pada commit penutupan ke main. Tidak ada izin untuk langsung memulai fase API pada instruksi ini.

## Kandidat berikutnya

Susun satu rencana fase API sesuai matriks eksposur dan kontrak yang dibekukan, dengan cakupan pertama Role & permission (VS-010). Cakupan lain yang masih tertunda: Pengaturan Global (VS-011), Log Masuk (VS-012), Log Audit (VS-013), serta Registri Modul/Kesehatan Sistem (VS-015). Tetapkan kemampuan token, kontrak/OpenAPI, representasi dan pengujian yang benar-benar diperlukan pada rencana yang disetujui; jangan memperluas endpoint/kemampuan sebelum itu. Setelah cakupan API selesai, lakukan penerimaan terpadu Web+API.

## Bukti dan data yang dipertahankan

Laravel 13.46.0 dan Activitylog 5.1.7 sudah terintegrasi/terverifikasi; tidak menunggu persetujuan lagi. Bukti lulus di EVIDENCE.md digunakan ulang selama sumber/lingkungan terkait tetap cocok. Pemformatan penutup tidak mengubah perilaku. Tidak menjalankan suite, build/tipe atau latihan pemulihan berulang sebagai pembukaan tugas.

SSR 13715/worker table-exports dipulihkan; periksa pemilik proses absolut sebelum operasi karena PID historis bisa berubah. Doctor penutup12 sehat/2 peringatan/0 kritis; penjadwal OS serta konfigurasi produksi tetap belum dibuktikan. Data/log/media lama terjaga, testing kosong. Jangan reset, rotasi, seed penuh, menerapkan retensi, memulihkan ke DB sumber atau menyentuh port13714.

Penerapan produksi merupakan pekerjaan terpisah: HTTPS, pengelola layanan/penjadwal OS, cadangan di luar server, pemulihan pada server tujuan, dukungan versi PostgreSQL dan target beban. Jangan menyatakan fondasi produksi siap hanya karena Web selesai.
