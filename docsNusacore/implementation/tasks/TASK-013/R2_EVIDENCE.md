# Bukti Revisi 2 — Popup dan Pengolahan Gambar

Task ID: TASK-013 · Vertical Slice: VS-009. Revisi popup/crop/pratinjau/kompresi SELESAI LOKAL, sedangkan VS-009 keseluruhan tetap PARTIAL karena A04/API. Instruksi aktual pada APPROVAL revisi 2; check-plan lulus sebelum kode. R2_WORKTREE_BEFORE merekam sumber worktree yang sudah berisi hasil awal TASK-013, tanpa membuang pekerjaan sebelumnya. Tidak ada izin commit/push baru.

## Dasar dan implementasi

Composer memuat spatie/laravel-medialibrary ^11.23.16 dan lock 11.23.16. User implements HasMedia dan memakai InteractsWithMedia. SpatieMediaAttachments tetap satu pelaksana attach/replace/remove/metadata/download. OptimizeImageUpload memvalidasi sumber, menyandikan ulang GD ke WebP 80/max512/no-upscale/alpha, memverifikasi keluaran dan membersihkan berkas sementara; penyimpanan/metadata/penggantian tetap Spatie. Tidak ada tabel media/paket/migrasi baru. GD/WebP tersedia (CLI PHP 8.4.16, memory_limit 512M) dan penyimpanan melalui Apache terbukti di browser.

NusaFormSheet mendapat varian dialog aditif dan mode baca; 15 pengenal komponen tetap menurut A05. Index/detail langsung berada pada komponen Inertia Users/Index, dengan selectedUser berizin. Tidak ada titik akhir REST internal. Popup bersarang untuk edit mengembalikan fokus, E hanya pada dialog baca, Enter mode baca tidak mengirim mutasi. Gambar menggunakan bagian formulir ImageUploadField dan helper crop; kompresi kanonis ada di layanan server bersama untuk semua konsumen gambar saat ini (pengguna/profil). Tidak mengonversi media lama.

## Perintah dan hasil aktual

| Perintah | Hasil |
|---|---|
| php artisan test --compact --filter=UserImagesAndDialogsTest sebelum kode | MERAH: 4 belum lulus; 2 kegagalan MIME/komponen detail dan 2 kelas optimizer belum tersedia; 8 asersi, 1.004 ms |
| Filter yang sama sesudah implementasi | LULUS 4 tes/30 asersi, 1.261 ms |
| Filter MediaFoundationTest / UserImagesAndDialogsTest / test_profile_avatar_is_private | LULUS 14 tes/95 asersi, 2.458 ms; regresi layanan media dan avatar yang benar-benar berubah |
| node --test tests/Unit/ImageUpload.test.mjs sebelum helper | MERAH karena helper belum tersedia |
| Perintah Node yang sama sesudah helper | LULUS 2 tes, 279,6401 ms; perhitungan crop/batas sumber/pembesaran/posisi serta MIME/ekstensi/ukuran |
| npm run typecheck | LULUS akhir; sempat gagal pada EventTarget milik Link ketika menambah pemulihan fokus, lalu diperbaiki dengan pemeriksaan instanceof HTMLElement |
| npm run build | LULUS klien/SSR, SSR terakhir 494 ms. Build ulang hanya setelah sumber berubah; TypeScript bukan bagian otomatis build Vite sehingga hasil keduanya dipisahkan |
| Pint pada enam berkas PHP berubah | LULUS/dirapikan; tanpa mengulang pengujian yang tidak terdampak |

Pengujian baru membuktikan WebP aktual 512×341 untuk sumber 1200×800, jumlah byte lebih kecil pada perlengkapan tersebut, ukuran metadata benar, cakram privat, sumber asli tidak menjadi media, transparansi/ukuran kecil dipertahankan dan penanda metadata sumber tidak disalin. Berkas sementara hilang ketika callback penyimpanan gagal. Detail langsung menyajikan tabel/popup terotorisasi dan menolak hak view yang dicabut. Regresi juga membuktikan sumber ilegal/akses asing/rollback/penggantian tetap aman. Dua ekspektasi MIME tes lama diperbarui dari MIME sumber menjadi WebP sesuai A05; tidak mengubah kontrak masukan atau melonggarkan validasi.

## Browser nyata dan visual

Chrome terisolasi melalui CDP lokal dan masukan native; Chrome DevTools MCP tidak tersedia dalam alat sesi. Rahasia demo dibaca hanya dalam memori, tidak disimpan pada log/progres/screenshot. Profil sementara dibersihkan setelah pemeriksaan jalur/prefiks dan bukan tautan simbolis.

R2_BROWSER_POPUP.json: **19 pemeriksaan lulus, exit 0**. Tambah popup tengah/tabel latar/fokus; draf/konfirmasi; crop/pembesaran/posisi dan pratinjau; buat nyata tanpa password DOM/riwayat; lihat popup; gambar respons MIME image/webp dan dimensi 431×431 sama dengan potongan yang ditinjau; E membuka popup edit bersarang; perubahan menyegarkan detail; Tutup memulihkan fokus pada tautan; URL langsung memakai SSR; gambar rusak ditolak dan Simpan nonaktif; profil menggunakan komponen yang sama; tema/320 piksel tanpa luapan; perlengkapan dilepas avatarnya lalu dinonaktifkan. Tidak ada galat JS/CSP/hidrasi/HTTP 500.

Sesudah pemeriksaan visual, lebar pratinjau desktop serta tombol sekunder dipadatkan melalui CSS saja. R2_BROWSER_VISUAL.json: **5 pemeriksaan lulus, exit 0** untuk batas popup/crop 1440 dan 320 piksel serta tangkapan tanpa rahasia/konsol bersih. Tidak mengulang CRUD/media yang tetap berlaku. Bundel SSR app.js sebelum/sesudah perubahan CSS mempunyai hash identik; tidak me-restart SSR lagi tanpa alasan. Dua puluh empat pengamatan lulus total, dengan tangkapan final desktop/seluler ditinjau. Ilustrasi detail pada public/guides diperbarui dari popup demo; aset hanya berisi akun .test dan tidak ada rahasia.

Sumber crop perlengkapan adalah ilustrasi profil demo, bukan gambar pribadi atau data produksi. Pemilihan/pengaturan pada profil demo dibuang tanpa disimpan. Satu pengguna baru uji.popup.r2@nusacore.test dibuat untuk alur nyata, tidak diberi peran/izin, kemudian avatarnya dilepas melalui layanan dan akunnya dinonaktifkan. Tidak mereset/menghapus data lain. Screenshot hanya diambil saat kolom password kosong/tidak ada.

## Data, proses, batas

R2_DATA_BEFORE: 9 migrasi/14 pengguna/2 peran/13 izin/26 notifikasi, audit 31/login 111; media/view/token/jobs/failed 0. R2_DATA_AFTER: 9 migrasi/15 pengguna/2 peran/13 izin/26 notifikasi, audit 35/login 113; media/view/token/jobs/failed 0; testing kosong. Hash .env/akun demo/notifikasi/prefix audit/login lama sama. Hash keseluruhan preferensi berbeda karena updated_at saat uji tema; nilai akhirnya light/default/tidak terlipat. Tidak ada rotasi kredensial atau pembersihan log.

SSR 13715 dimuat ulang hanya sesudah verifikasi pemilik command line/listener; port 13714 tidak disentuh. Pekerja tabel tidak diulang karena sumber ekspornya tidak berubah. R2_RUNTIME_FINAL merekam proses yang diverifikasi. Tidak ada klaim p95/seluruh konkurensi/TLS/cadangan/operasi produksi. Gambar sangat kecil tidak dijanjikan selalu lebih kecil dalam byte, dan kompresi baru tidak berlaku surut pada berkas lama.

Ruang lingkup ini selesai tanpa mengaktifkan A04. API-AUTH-001/TokenCapabilities/IssueToken/OpenAPI tetap pada kontrak lama; pertanyaan A04 belum dijawab. REPORT keseluruhan tetap PARTIAL dan check-report tetap menolak COMPLETE sampai G09 yang terpisah diselesaikan. Jangan mengulang rangkaian lama sebagai ritual, mengirim hasil tanpa izin, atau melanjutkan VS berikutnya.
