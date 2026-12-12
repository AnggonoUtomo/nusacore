# REPORT — Log Masuk Web

Task ID: TASK-017
Vertical Slice: VS-012
Status: PARTIAL

Diperbarui: 12 Desember 2026 (Asia/Jakarta).
Implementasi Web, pemasangan lokal dan pemeriksaan server selesai. Penerimaan visual/hidrasi serta dua tangkapan layar panduan masih tertunda karena Chrome DevTools yang digunakan sebelumnya tidak tersedia pada daftar alat sesi lanjutan, sementara penghubung browser pengganti belum terhubung. Pengguna sudah mengonfirmasi ekstensi terpasang/aktif; jangan menyimpulkan browser pengguna rusak. API ditunda sesuai A07. Web belum dinyatakan diterima penuh dan VS tidak diklaim COMPLETE.

Pemetaan BR-061/062/063/072–076/084/088–095; NFR-001–009/011/013/015/018–020; CT-001/014/017/020; ADR-001–004/012/014–019/021/023; A02/A03/A07. Mockup menu Login Log dibaca sebelum antarmuka pada awal tugas, sebagaimana PLAN. TASK-016 telah dikirim melalui 4a260af dan catatan keputusan 973c9de.

Halaman /system/login-logs menampilkan tiga statistik 30 hari, tabel baca saja dengan pencarian, periode/hasil/pengguna/sumber, pengurutan, paginasi dan tampilan pribadi. Tautan waktu membuka detail halaman biasa; kembali mempertahankan konteks lokal. Izin baca, data sensitif dan ekspor terpisah; modul/akun/fitur/Policy diperiksa server. Percobaan gagal/diblokir tidak memperlihatkan nama maupun ID akun, tidak dapat dicari melalui nama; context/kredensial tidak diserialisasi. IP disamarkan, agen dibatasi keluarga peramban. Writer Fortify tetap dan waktu baru memakai UTC ISO8601 eksplisit, tanpa mengubah log lama.

Ekspor CSV memakai kueri/kolom yang sama, perlindungan formula, antrean di atas 500 baris, batas 10.000 baris/15 MiB, berkas privat dan pemeriksaan izin saat pekerja/unduh. Waktu CSV berlabel UTC; halaman WIB. Penanda login_logs.export ditambah ke registri pengaturan. Panduan teks, tombol panduan dan perintah pencarian/ekspor terintegrasi. Berkas gambar log-masuk.png dan log-masuk-detail.png belum dibuat; komponen panduan bersama menyediakan pesan bila gambar tidak tersedia, bukan ilustrasi palsu.

Retensi membaca pengaturan global. Bawaan perintah dan jadwal harian hanya simulasi. Penghapusan eksplisit memerlukan --apply serta --confirm=HAPUS_LOG_MASUK_NONKRITIS, maksimal 1.000 baris dengan kunci/transaksi/audit kritis. Hanya JSON critical:false yang lebih tua dari batas dapat dihapus; true/null/hilang/jenis lain dilindungi. Jalur apply hanya diuji pada nusacore_testing dalam transaksi; tidak dijalankan di runtime.

Perintah pengujian dan hasil aktual: 10 tes Log Masuk unik dibuktikan melalui satu tes awal, sembilan tes tambahan (enam langsung lulus) dan ulang hanya tiga kasus tes yang diperbaiki, 3 tes/67 asersi lulus; 6 regresi autentikasi/ekspor/62 asersi lulus. Satu tes Node panduan baru, TypeScript, Pint 26 berkas, build klien 17,37 detik/SSR 1,54 detik lulus. Migrasi baru up/down/up di DB pengujian eksplisit sudah lulus dan tidak diulang. Render server indeks/detail aktual melalui SSR 13715 lulus; bukan bukti hidrasi atau tampilan browser. Rincian, kegagalan awal dan perintah ada di EVIDENCE.md.

Gerbang penerimaan G01–G09: G01 lapisan modular dan Inertia/Ziggy langsung; G02 indeks aditif/ULID/seed idempoten/preservasi data lulus; G03 penolakan izin/kolom sensitif/modul/fitur/ekspor lulus; G04 kueri/tampilan/detail/CSV/antrean/retensi lulus terarah; G05 OPEN untuk penerimaan visual/keyboard/responsif/panduan bergambar; G06 build dan render server lulus, hidrasi browser OPEN; G07 critical dan pembatalan transaksi bila audit gagal lulus, log lama terjaga; G08 PLAN/persetujuan/laporan/serah terima tersedia, check-report menolak PARTIAL secara jujur; G09 ditunda pengguna menurut A07. Tidak melanjutkan VS lain sebelum penerimaan Web selesai.

Data lokal sesudah pemasangan: 11 migrasi, 15 pengguna, 4 peran, 25 izin, 14 pengaturan, 1 preferensi, 26 notifikasi, 1 media, 54 audit dan 129 log masuk; token/tampilan/antrean/gagal nol. Baseline log masuk 116, seeder menambah 12 contoh; satu catatan tambahan muncul selama sesi bersama dan dipertahankan. Seluruh digest konfigurasi/akun demo/preferensi/notifikasi/prefix log lama sama; DB pengujian kosong setelah transaksi. Tidak ada reset, seed keseluruhan, rotasi rahasia, dependensi baru atau hapus log runtime/media.

Layanan SSR sebelumnya sudah tidak hidup/porta 13715 bebas. Dimulai kembali dengan artisan absolut dan --no-stop-before-start; proses Node 6784 diverifikasi menunjuk bootstrap/ssr/app.js NusaCore, induk 10052. Listener ekspor sebelumnya juga tidak hidup; listener baru 10308 diverifikasi dengan artisan absolut NusaCore/koneksi database/antrean table-exports. Tidak menghentikan proses lain atau menyentuh 13714. Metadata privat diperbarui; PID wajib diverifikasi ulang pada kelanjutan.

Hasil TASK-017 belum dikomit/dikirim. Selesaikan penerimaan browser dan dua gambar panduan saat alat terhubung, tanpa mengulang bukti hijau yang sumbernya tetap sama. Perubahan yang tersisa bersifat UI/bukti; API tetap ditunda. Pemulihan kode/indeks selektif, tidak mengembalikan atau menghapus isi log runtime.

[Panduan](../../LOGIN_LOGS.md), [bukti](EVIDENCE.md), [rencana](PLAN.md), [persetujuan](APPROVAL.md).


Tindak lanjut 12 Desember 2026 — jendela CMD berulang: pengguna melaporkan jendela terbuka/tutup otomatis. Listener ekspor PID10308 milik agen diverifikasi dengan jalur artisan absolut NusaCore; antrean table-exports kosong. queue:listen membuat proses queue:work baru berulang, selaras dengan gejala Windows. Hanya pohon proses listener tersebut dihentikan. Diganti queue:work database --queue=table-exports --sleep=2 --tries=1 --timeout=60 yang dijalankan tersembunyi, PID10160. Pemeriksaan setelah 4,5 detik menunjukkan satu proses pekerja tanpa proses anak, listener lama sudah tidak ada. Tidak mengklaim observasi langsung monitor pengguna. Worker ini memuat kode saat mulai; setelah perubahan kode yang memengaruhi ekspor, hentikan/mulai ulang hanya setelah memeriksa pemilik dan antrean. Ini menggantikan acuan listener10308 pada rekaman sebelumnya. Tidak ada perubahan kode produk/data atau pengulangan tes/build.


## Instruksi pengiriman dan diskusi — 12 Desember 2026

Pengguna: “commit push dulu bro. setelah itu kita diskusi. jangan coding dulu”. Pengiriman hasil TASK-017 saat ini disetujui, termasuk catatan perbaikan pekerja ekspor. Status tetap PARTIAL: penerimaan visual/hidrasi dan gambar panduan belum selesai; API tetap ditunda A07. Setelah commit/push, berhenti mengubah kode dan tunggu diskusi pengguna. Instruksi ini menggantikan pernyataan historis bahwa TASK-017 belum diizinkan untuk dikirim; tidak mengizinkan melanjutkan implementasi atau VS berikutnya.
