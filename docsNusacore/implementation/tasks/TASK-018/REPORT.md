# REPORT — Log Audit Web

Task ID: TASK-018
Vertical Slice: VS-013
Status: PARTIAL

12 Desember 2026 (Asia/Jakarta). **Bagian Web selesai lokal. API ditunda A07.** Penutupan TASK-017 dikomit dan dikirim `b243595` sesuai instruksi pengguna, kemudian hanya TASK-018 dikerjakan. Hasil TASK-018 belum dikomit/dikirim dan TASK-019 tidak dimulai.

Pemetaan BR-065–069/071/073–076/084/088–095; NFR-001–009/011/013/015/018–020; CT-013/017/020; ADR-001–004/012/014–019/021/023; A02/A03/A07. PLAN dan persetujuan nyata tersedia; check-plan lulus.

## Hasil

Ruang kerja Log Audit menyediakan tiga ringkasan 30 hari, tabel baca saja, pencarian metadata aman/dua aktor, penyaring berjangka maksimum 365 hari, pengurutan waktu, paginasi dan tampilan pribadi. Dialog Lihat perubahan mengikuti mockup yang dibuka langsung melalui Chrome DevTools. Dialog mempertahankan konteks dan fokus, menampilkan dua aktor serta perubahan aman. Tidak ada jalur mutasi catatan; model menolak simpan/hapus biasa. Linimasa akun sendiri tetap terbatas dan ikut tertutup saat modul audit nonaktif.

Izin baca dan ekspor terpisah, modul/dependensi/akun/fitur diperiksa server, termasuk permintaan parsial, pekerja dan unduh. JSON mentah, kata sandi/token, konteks bebas dan metadata asing tidak diserialisasi. CSV memakai penyaring/kolom yang sama, WIB pada halaman dan UTC pada CSV, privat/pelindung formula/batas ukuran dan antrean yang sudah tersedia. Tidak menambah API, kemampuan token atau dependensi.

Retensi biasa 365 hari dari pengaturan global, jadwal/CLI bawaan hanya simulasi. Hanya dua kejadian operasional terdaftar dengan critical JSON false eksplisit, aktor sama tersedia dan tanpa sesi impersonasi yang dapat memenuhi retensi. Catatan kritis/akses/keamanan/impersonasi/tidak dikenal selalu dilindungi, sekalipun ditandai false. Batch maksimal 1.000, transaksi/kunci/audit kritis dan rollback saat audit gagal. Apply hanya diuji pada nusacore_testing; runtime hanya simulasi dan tidak menghapus catatan.

Perintah pengujian dan hasil aktual: 10 skenario fitur unik AuditLog lulus. Sembilan lulus pada percobaan utama; satu kasus kepemilikan semula memakai masukan definisi kosong sehingga validasi mendahului pemeriksaan kepemilikan. Masukan tes diperbaiki dan hanya kasus itu diulang, lulus 16 asersi. Tinjauan akhir memperkuat ID huruf kecil serta modul linimasa; dua kasus terdampak lulus 86 asersi. Delapan regresi relevan lulus (linimasa 2/17 asersi, ekspor Log Masuk 2/18, otorisasi UI 4/32); dua regresi linimasa diulang setelah Policy terkait berubah. Satu tes panduan baru lulus, pemeriksaan tipe lulus, Pint berkas PHP terdampak lulus. Build klien 6,53 detik/SSR 957 ms dan render SSR daftar/konteks detail lulus. Tidak menjalankan suite keseluruhan atau mengulang build pada sumber yang tidak berubah.

Browser membuktikan dua penyaring cepat, pencarian aktor efektif (dua baris), dialog dua aktor/perubahan Nonaktif → Aktif, Escape/fokus kembali, palet dan eksekusi papan ketik, pintasan /, E dan ?, gambar panduan dimuat, pemicu mengambang, keadaan tanpa hasil, tema gelap serta lebar 320/768/1440. Pada 320: dokumen 305 piksel, wadah tabel 269/726 piksel dan dialog 304 piksel tanpa isi meluber. CSV tersaring dua baris/305 bita sesuai dua aktor, unduhan HTTP 200. Konsol akhir bersih. Satu peringatan keamanan Chrome pada unduhan HTTP lokal dicatat; tidak mengklaim seluruh rangkaian tanpa peringatan.

Gerbang penerimaan G01–G09: G01 modular/Inertia/Ziggy lulus; G02 indeks aditif dan up/down/up terpisah, seed idempoten/preservasi lulus; G03 izin/parsial/modul/fitur/pekerja-unduh lulus; G04 kueri/dialog/CSV/retensi lulus; G05 mockup/responsif/keyboard/panduan lulus; G06 build/render SSR/hidrasi nyata lulus; G07 dua aktor/penyamaran/retensi kritis/audit rollback lulus; G08 rencana/persetujuan/laporan/bukti/serah terima tersedia, check-report tetap menolak status PARTIAL; G09 ditunda pengguna sesuai A07. Status COMPLETE tidak dipalsukan untuk meloloskan validator.

## Preservasi dan pengoperasian

Runtime akhir: 12 migrasi, 15 pengguna, 4 peran, 26 izin, 15 pengaturan, 1 preferensi, 26 notifikasi, 1 media, 69 audit, 130 Log Masuk; antrean/gagal/token/tampilan tersimpan kosong. Tambahan audit: satu sinkronisasi izin, 12 contoh dan satu ekspor. Seluruh log lama, .env, akun/kredensial demo dan notifikasi terjaga. Nilai preferensi kembali light/quartz/tidak terlipat; digest metadata berubah karena uji tema menyimpan waktu pembaruan. Basis data pengujian kosong setelah transaksi. Tidak reset, rotasi, pengisian ulang keseluruhan atau penghapusan log/media.

SSR NusaCore port 13715 PID 11336 dan pekerja ekspor PID 7504 berjalan tersembunyi; pemilik absolut diperiksa sebelum penghentian/muat ulang. Port 13714 proyek lain tidak disentuh. Browser ditinggalkan pada /system/audit-logs, 1440 piksel, light/quartz, penyaring bawaan, panduan tertutup. Pemulihan kode/indeks selektif; jangan menghapus data audit untuk membatalkan fitur.

[Panduan implementasi](../../AUDIT_LOGS.md), [bukti](EVIDENCE.md), [persetujuan](APPROVAL.md).
