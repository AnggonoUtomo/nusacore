# EVIDENCE — Panduan dan Linimasa

## Hasil aktual terarah

| Perintah | Hasil |
|---|---|
| `php artisan test --compact tests/Feature/ActivityTimelineTest.php` | Tiga tes awal/40 asersi lulus, 889 ms. Sebelumnya merah karena props activity/kueri belum tersedia. |
| Perintah yang sama, `--filter=demo_permission` | Satu tes/6 asersi lulus, 625 ms. Pengisi dua kali, hak akun biasa/kredensial/audit tetap dan penolakan produksi. |
| Perintah yang sama, `--filter=known_changes` | Satu tes/8 asersi lulus, 461 ms. Tanpa izin tidak membaca audit; daftar kosong dan perubahan CSV/baca/cabut disaring. |
| `php artisan test --compact tests/Feature/UiAuthorizationTest.php` | Empat regresi/32 asersi lulus, 922 ms; relevan karena sumber izin menambah manifest AuditLog. |
| `php artisan test --compact tests/Feature/FoundationDatabaseTest.php --filter=initial_role` | Satu regresi/2 asersi lulus, 617 ms; relevan karena DatabaseSeeder bertambah. |
| `node --test tests/Unit/GuidesAndTimeline.test.mjs` | Tiga tes lulus, 541,9318 ms: registri panduan/izin, SSR dua aktor/teks aman dan semua keadaan linimasa. |
| `npm run typecheck` | Lulus pada sumber UI akhir. |
| `npm run build` | Lulus: klien 1.050 ms/2.923 modul; SSR 496 ms/44 modul. Tidak ada sumber UI berubah sesudahnya. |
| Pint pada AuditLog, ShellController, UiAuthorization, tiga seeder dan tes baru | Lulus; perbaikan hanya gaya tes, lalu pemeriksaan akhir lulus. |
| `php docsNusacore/implementation/tasks/TASK-012/verify_demo_seed.php` | Lokal nusacore: pengisi dua kali, satu izin audit, hash pengguna/preferensi/notifikasi/audit/log masuk/token/.env tetap dan tidak membuat audit palsu. |

Total bukti baru PHP: **5 tes/54 asersi**, bukan klaim satu pemanggilan suite akhir. Regresi terdampak **5 tes/34 asersi**. Tidak mengulang seluruh ekspor/antrean/Fortify/rotasi/migrasi yang sumber dan bukti lulusnya tetap.

Tes dua aktor membuat baris testing transaksional: operator sebagai aktor asli dan pemilik sebagai efektif dengan konteks sesi. Hanya baris yang melibatkan pemilik dikirim; baris akun asing dan jenis kejadian tak terdaftar hilang. Nilai PRIVATE_* pada password/token/kemampuan/context/snapshot tidak masuk representasi. Ini tidak mengaktifkan atau membuktikan alur impersonasi VS-014. Tes lain membuktikan batas sepuluh/urutan, muatan historis salah tipe, akun nonaktif/terhapus serta izin dicabut pada respons parsial.

## Browser dan gambar

Koneksi plugin tidak memiliki browser terhubung. Helper Chrome lokal terisolasi memakai masukan native, inspeksi DOM hanya-baca dan intersepsi respons untuk simulasi tertentu; kata sandi demo hanya dibaca di memori dari .env. Profil sementara hanya dibersihkan setelah pemeriksaan jalur/pemilik, bukan profil Chrome pengguna.

- `capture_guides.mjs`: pemanggilan akhir exit 0, lima pemeriksaan lulus dalam CAPTURE_VERIFICATION. Empat gambar nyata aman di public/guides ditinjau. Tidak membuka formulir/rahasia token; akun yang dipakai demo lokal. Gambar beranda diperluas agar panel aktivitas ikut terlihat dan lebar pengambilan disesuaikan agar kartu tidak terpotong.
- `browser_verification.mjs` awal: enam pemeriksaan linimasa lulus dalam BROWSER_GUIDES_INITIAL_PROGRESS; SSR nyata, kedua label aktor/WIB, perubahan details, memuat dengan data lama, koneksi putus/coba lagi. Lalu helper mencoba membuka panduan sebelum dokumen/hidrasi baru siap. Perintah awal tidak exit 0; bukti enam pemeriksaan disimpan, tidak diulang setelah sumber produk tetap.
- `browser_verification.mjs guide-panels`: exit 0, **22 pemeriksaan lulus**, BROWSER_GUIDE-PANELS. Empat panduan/gambar/langkah, Escape/fokus, pintasan N dari registri, gambar gagal dan coba lagi, izin pada respons parsial menyembunyikan linimasa lama dan langkah panduan, terang/gelap/320 piksel, logout portal dan tidak ada galat JS/CSP/hidrasi/500.

Helper kini menunggu kejadian load dokumen baru, penanda riwayat privat, pembersihan data-page serta pemicu panduan yang telah terpasang. Penolakan UI disimulasikan dengan mengurangi izin pada auth dalam respons browser; data/izin DB lokal tidak dicabut. Penolakan server dibuktikan melalui testing, bukan simulasi itu.

Gambar gagal diuji dengan membatalkan permintaan profil.png, lalu mengizinkannya dan menekan Coba muat gambar. Langkah tetap tersedia; gambar pulih. Kegagalan jaringan linimasa diuji lewat keadaan offline dan pemulihan online. Console/CSP tidak memuat galat; tidak ada respons server 500.

Tangkapan ditinjau: panduan-light.png, panduan-320.png, linimasa-dark.png; panduan-dark/linimasa-light juga tersimpan sebagai bukti. Lebar dokumen tidak melampaui 320 piksel. Panduan dapat digulir mandiri dan kepala/tutup tetap tersedia; tidak menguji seluruh mesin browser atau semua teknologi bantu.

## Kegagalan perlengkapan yang dipertahankan

CAPTURE_INITIAL_PROGRESS memuat dua pemeriksaan lulus sebelum penanda nama akun pada body tidak ditemukan di notifikasi. Nama memang tidak ditampilkan pada isi halaman; helper diperbaiki membaca label menu akun. Tidak ada kata sandi/rahasia yang ditemukan atau dicetak. Berkas sebenarnya bernama BROWSER_CAPTURE_INITIAL_PROGRESS.json.

Uji penolakan seeder produksi awal masuk ke konfirmasi bawaan Artisan sebelum mencapai guard seeder. Tes diperbaiki memanggil run seeder langsung pada lingkungan produksi testing sehingga penolakan khusus aplikasi dibuktikan, tanpa melewati konfirmasi pada sistem produksi nyata. Jumlah fixture audit awal diperbaiki dari empat menjadi tiga sebelum hasil PHP hijau; tidak mengubah skema atau data aplikasi untuk menyesuaikan tes.

## Pelestarian dan operasi

WORKTREE_BEFORE mencatat sumber HEAD 3086be8 sebelum kode. Tidak ada migrasi/dependensi/API baru. Pengisi hanya menambahkan izin audit/penugasan yang diizinkan; audit tetap 22, akun 1, peran 2, notifikasi 26. Snapshot akhir DATABASE_AFTER: izin 6, view/token/media/jobs/failed_jobs 0, log masuk 106 dari interaksi nyata; testing kosong. Tema akhir light/default/tidak terlipat. Data baca/preferensi tidak dipaksa kembali ke snapshot lama, kredensial/.env/APP_KEY tidak diubah dan log tidak dihapus.

SSR NusaCore 13715 dimuat ulang setelah build dengan pemeriksaan pemilik proses. Port 13714 tidak disentuh. Verifikasi proses lokal tidak berarti layanan OS/penjadwal/produksi otomatis. PRESERVED_WORK_VERIFICATION membuktikan 524 berkas identik, termasuk 333 berkas terlindung, tanpa berkas hilang; 19 berkas lama berubah sesuai cakupan. PRIVATE_VERIFICATION memeriksa 532 berkas calon Git tanpa kecocokan nilai rahasia; gambar ditinjau terpisah. DOCUMENTATION_VERIFICATION memeriksa 16 dokumen tanpa tautan lokal rusak. Check-report dan git diff --check lulus. Pengiriman belum diizinkan untuk hasil baru.
