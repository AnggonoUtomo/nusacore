# REPORT — Registri Modul dan Kesehatan Sistem Web

Task ID: TASK-020
Vertical Slice: VS-015
Status: PARTIAL

12 Desember 2026 (Asia/Jakarta). **Bagian Web selesai lokal; API ditunda A07.** TASK-019 dikomit/dikirim 28477aa terlebih dahulu, kemudian satu langkah TASK-020 dikerjakan sesuai instruksi pengguna. Pengiriman TASK-020 disetujui pengguna pada 12 Desember 2026 dan disertakan dalam commit ini; TASK-021 tidak dimulai.

Pemetaan BR-006/007/009/096–104/111–115; NFR-001/003/005–009/011/013/018–020/023/024; CT-008/015/016/024; ADR-001–004/013/014/019/023/025 dan A02/A03/A07. PLAN, persetujuan nyata dan check-plan tersedia.

## Hasil

Penemuan 11 manifest (sembilan System/dua Core), urutan dependensi deterministik, validasi identitas/provider/izin/graf/rute/navigasi dan metadata aman menggantikan daftar modul/navigasi/izin yang tersebar. Modul/dependensi nonaktif ditolak juga pada URL langsung. Definisi izin tidak lagi memakai cache lama dalam instans yang sama. Sinkronisasi aditif tidak menghapus izin/penugasan lama. Stop impersonasi dan logout tetap dapat memulihkan identitas saat modul ditutup. Validasi rute memperhitungkan waktu pemuatan cache Laravel dan diuji terisolasi.

Registri memakai tiga ringkasan dan tabel bersama sesuai mockup. Kesehatan memakai tiga ringkasan, sembilan kartu layanan, waktu dan penyegaran dengan cache 15 detik. Ada palet/pintasan/panduan bergambar, tema dan responsivitas. Diagnostik berizin, ditutup saat impersonasi, berbagi kueri dengan CLI doctor, tidak memperbaiki layanan atau mengubah data domain. Proses Node hanya melalui CLI; Web tidak membuka proses OS. Bukti yang hilang/kedaluwarsa/salah bukan sehat.

Perintah pengujian dan hasil aktual: 15 skenario fitur unik baru lulus secara terarah, 10 regresi relevan lulus (otorisasi UI 4, sinkronisasi akses 1, penanda/modul 1, impersonasi 2, login 1, Bearer 1), dua tes Node untuk panduan/pintasan lulus. Tipe lulus, Pint39 berkas dan perbaikan sumber berikutnya lulus; build klien/SSR lulus. Setelah koreksi CSS header seluler hanya build klien diulang, tanpa pengulangan tipe/SSR yang tidak berubah. Render server dua halaman lulus dan hanya kesehatan diperiksa lagi setelah sumber diagnostik berubah. Cache rute/pemuatan aplikasi baru terisolasi lulus, artefaknya dibersihkan. Tidak menjalankan suite keseluruhan. Kegagalan serta koreksinya tersimpan dalam EVIDENCE.md dan bukti mentah.

Browser membuktikan dua menu aktual, 11 modul/29 izin, penyaring Core dua baris, pemuatan dua gambar panduan, Alt+R dengan GET200, 320/768/1440, tema terang/gelap dan konsol bersih. Temuan awal 13 piksel menu akun meluber pada judul panjang diperbaiki pada header bersama. Hasil akhir 320: lebar dokumen/client 305, akun berakhir di 287, tabel registri 269/580 dengan pengguliran internal. Kesehatan 768 dua kolom, dokumen/client 753. Tidak mengklaim semua mesin peramban atau p95/beban produksi teruji.

Gerbang penerimaan G01–G09: G01 discovery/provider/graf/rute/Inertia/Ziggy lulus; G02 tanpa migrasi, seed aditif/idempoten dan preservasi lulus; G03 izin/status modul/URL/parsial/impersonasi lulus; G04 metadata/tabel/diagnostik/TTL bukti/cache/CLI lulus; G05 mockup/kartu/tabel/panduan/responsif/pintasan lulus; G06 tipe/build klien-SSR/render/hidrasi aktual lulus; G07 tidak ada rahasia mentah atau mutasi diagnostik, audit sinkronisasi aditif terjaga; G08 rencana/persetujuan/laporan/bukti/serah terima tersedia, check-report tetap menolak PARTIAL; G09 ditunda pengguna sesuai A07, tidak dipalsukan menjadi lulus.

## Data, layanan dan batas

Akhir: 13 migrasi/15 pengguna/4 peran/29 izin/15 pengaturan/73 audit/132 Log Masuk/26 notifikasi/1 media dan satu sesi impersonasi lama yang selesai. Token/tampilan/jobs/failed kosong; testing kosong. Dua izin serta satu audit sinkronisasi ditambahkan; Log Masuk bertambah satu selama sesi berjalan dan dipertahankan. Digest konfigurasi, akun/kredensial, notifikasi dan log lama sama. Nilai preferensi kembali light/quartz/tidak terlipat; digest metadata berubah sah akibat uji tema. Tidak reset/rotasi/seed keseluruhan/menghapus log atau media.

SSR 13715 PID 9012 dan queue:work database/table-exports PID 9076 berjalan tersembunyi setelah pemilik absolut lama diverifikasi; metadata privat diperbarui. Port 13714 tidak disentuh. Worker menulis sinyal aktual; diagnostik tidak memalsukannya. Browser ditinggalkan pada /system/health,1440x1000,light/quartz sebagai operator, panduan tertutup.

Web saat penerimaan: 5 sehat/4 peringatan/0 kritis; CLI 6/3/0 dan Node 24.12.0. Peringatan Web: Node belum diverifikasi pada jalur Web, penjadwal belum terbukti baru, cadangan belum mempunyai bukti pemulihan, konfigurasi HTTP/debug lokal belum produksi. Tidak ada perbaikan produksi/penjadwal OS/cadangan yang dijalankan. Ekspor registri belum disediakan karena kontrak/izin ekspornya belum ditetapkan. API metadata/status minimum menunggu fase API. [Panduan](../../MODULES_AND_HEALTH.md).
