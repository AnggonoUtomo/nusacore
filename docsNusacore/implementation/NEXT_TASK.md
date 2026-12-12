# NEXT_TASK — Tugas Berikutnya

Diperbarui: 12 Desember 2026 (Asia/Jakarta).

Selesaikan penerimaan Web **TASK-017 / VS-012 Log Masuk**. Implementasi server/UI, pemasangan lokal, tes terarah, tipe/Pint/build dan render server sudah selesai; [REPORT](tasks/TASK-017/REPORT.md) tetap PARTIAL karena visual/hidrasi/panduan bergambar belum dibuktikan serta API ditunda A07. Jangan memulai VS berikutnya atau menambah endpoint/kemampuan token.

Saat Chrome DevTools atau browser resmi kembali terhubung, periksa Log Masuk terhadap mockup yang sudah dibaca pada PLAN. Buktikan lihat/saring/detail/kembali/CSV/palet/panduan/keyboard pada320/768/1440 dan mode gelap, periksa hidrasi/konsol, simpan gambar aplikasi nyata public/guides/log-masuk.png dan log-masuk-detail.png. Pengguna sudah mengonfirmasi ekstensi aktif; sesi ini tidak mengekspos alat DevTools lama dan registry browser baru kosong. Jangan meminta login ulang atau menyatakan autentikasi mockup gagal tanpa bukti.

Gunakan SOURCE_FINAL.json dan bukti yang sudah lulus. Ulang hanya bagian yang sumbernya berubah atau risikonya terdampak, bukan suite keseluruhan. Setelah visual selesai, perbarui laporan/panduan/status; VS keseluruhan tetap PARTIAL untuk API sesuai A07. TASK-017 belum diizinkan otomatis commit/push.

Data lokal terakhir11migrasi/15pengguna/4peran/25izin/14pengaturan/26notifikasi/1media/audit54/login129, testing kosong; digest data lama terjaga. Jangan reset, seed keseluruhan, rotasi atau hapus log runtime/media. Retensi runtime hanya simulasi. SSR hanya13715 dan listener10308, periksa pemilik absolut aktual sebelum tindakan;13714 tidak disentuh. TASK-016 sudah dikirim4a260af dan973c9de.


Tindak lanjut 12 Desember 2026 — jendela CMD berulang: pengguna melaporkan jendela terbuka/tutup otomatis. Listener ekspor PID10308 milik agen diverifikasi dengan jalur artisan absolut NusaCore; antrean table-exports kosong. queue:listen membuat proses queue:work baru berulang, selaras dengan gejala Windows. Hanya pohon proses listener tersebut dihentikan. Diganti queue:work database --queue=table-exports --sleep=2 --tries=1 --timeout=60 yang dijalankan tersembunyi, PID10160. Pemeriksaan setelah 4,5 detik menunjukkan satu proses pekerja tanpa proses anak, listener lama sudah tidak ada. Tidak mengklaim observasi langsung monitor pengguna. Worker ini memuat kode saat mulai; setelah perubahan kode yang memengaruhi ekspor, hentikan/mulai ulang hanya setelah memeriksa pemilik dan antrean. Ini menggantikan acuan listener10308 pada rekaman sebelumnya. Tidak ada perubahan kode produk/data atau pengulangan tes/build.


## Instruksi pengiriman dan diskusi — 12 Desember 2026

Pengguna: “commit push dulu bro. setelah itu kita diskusi. jangan coding dulu”. Pengiriman hasil TASK-017 saat ini disetujui, termasuk catatan perbaikan pekerja ekspor. Status tetap PARTIAL: penerimaan visual/hidrasi dan gambar panduan belum selesai; API tetap ditunda A07. Setelah commit/push, berhenti mengubah kode dan tunggu diskusi pengguna. Instruksi ini menggantikan pernyataan historis bahwa TASK-017 belum diizinkan untuk dikirim; tidak mengizinkan melanjutkan implementasi atau VS berikutnya.
