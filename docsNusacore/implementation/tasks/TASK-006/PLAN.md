# PLAN — Komponen Dasar dan Fondasi Media

Status: DISETUJUI MELALUI INSTRUKSI PENGGUNA
Task ID: TASK-006
Vertical Slice: VS-004
Versi: 1, 9 Desember 2026 (Asia/Jakarta).

## Tujuan dan pemetaan

Menyelesaikan tepat VS-004 setelah TASK-005 dikirim melalui 49f0a7d. Instruksi pengguna mengizinkan commit/push dahulu lalu proses berikutnya; NEXT_TASK menetapkan TASK-006. [APPROVAL](APPROVAL.md) merekam instruksi tersebut, bukan persetujuan agen sendiri.

BR-036/076/082/095 pada komponen dasar; BR-116/117/118 dan bagian keamanan BR-120; NFR-001/003/004/006/007/008/009/017/018/019/020/025/028. CT-025, ADR-001/002/003/004/014/017/018/021/022/023/026, A02/A03. NC-UI-003/004/005/011/012/015 sesuai kebutuhan VS-004. Tidak mengklaim seluruh VS-005/007/008/009 selesai.

## Hasil dan berkas

1. Token desain dasar bersama untuk jarak, sudut, permukaan, fokus, status dan dialog, mempertahankan sebelas aksen serta geometri kerangka rujukan. NusaStatusBadge, NusaEmptyState, NusaStatCard dan NusaConfirmDialog dipakai langsung pada dasbor/token/profil/notifikasi. NusaPageHeader mendukung jejak navigasi serta pintasan kontekstual. NusaAvatar tetap mendukung foto media yang diberikan pemilik dan cadangan inisial/gambar gagal.
2. Dialog konfirmasi pencabutan token memakai Radix AlertDialog yang sudah terpasang: fokus awal Batal, judul/deskripsi, Escape, fokus kembali ke pemicu, menunggu/nonaktif, galat setempat dan konfirmasi tegas. Tetap memakai rute Web bernama serta aturan server TASK-004. Tidak menampilkan rahasia token dalam dialog atau bukti.
3. Kontrak internal ManageMediaAttachment dalam Core/Media membungkus Spatie: lampirkan unggahan, ganti, hapus, metadata aman dan respons unduh privat. Pemilik harus berupa model HasMedia; Policy pemilik wajib menyediakan viewMedia/updateMedia. Aktor/pemilik aktif diperiksa; media selalu dicari melalui relasi pemilik. Tidak ada rute media umum/Web/API baru pada VS-004.
4. Koleksi pertama terbatas avatar: JPEG/PNG/WebP, maksimum 2 MiB dan 4096×4096 piksel; ekstensi harus sesuai MIME/isi gambar. Nama penyimpanan acak, tanpa nama/path masukan. Ini batas teknis awal layanan, bukan perubahan kontrak beku. Tidak menerima SVG/URL jarak jauh. Model konsumen mendaftarkan koleksi avatar tanpa singleFile agar paket tidak menghapus berkas lama terlalu awal. Integrasi pengguna dan unggah avatar UI tetap VS-009.
5. Media privat berada pada cakram khusus di storage/app/private/media, tidak mempunyai URL publik/serve. Tabel media mengikuti skema Spatie dengan model_id ULID, kunci utama bigint internal tetap. Jalur UUID terisolasi dan penanda kepemilikan memungkinkan kompensasi saat penyimpanan gagal. Penggantian baru dikonfirmasi transaksi sebelum media lama dibersihkan; pemulihan transaksi luar tidak menghapus berkas lama. Pembersihan yatim hanya direktori milik layanan, melewati masa aman 24 jam dan pemeriksaan referensi ulang. Perintah simulasi/laporan tersedia; eksekusi membutuhkan opsi tegas dan konfirmasi, produksi ditolak. Penjadwal hanya melakukan simulasi, tidak mengklaim layanan OS berjalan.

Berkas: resources/js/Components/Nusa*, Pages/Dashboard dan Account/{Tokens,Profile,Notifications}, resources/css/{app,shell,components}.css; app/Core/Media/**, penyedia fondasi, config/{filesystems,media-library}.php, composer.json/lock, satu migrasi media, tests terkait dan docsNusacore. Tidak membuat direktori kosong, halaman katalog komponen, komponen ke-16 atau pengelola media.

## Dependensi, migrasi dan pemulihan

Pasang tepat spatie/laravel-medialibrary 11.23.16 beserta kebutuhan transitifnya melalui Composer tanpa skrip/plugin; tinjau perubahan lock agar paket lama tidak dinaikkan tanpa kebutuhan. Jalankan discovery secara eksplisit setelah pemasangan, audit dan pemeriksaan platform. Dependensi Node tidak berubah. Wayfinder/Boost dilarang dan konflik Composer tetap dipertahankan.

Periksa target/jumlah data hanya-baca terlebih dahulu. Tambahkan tepat satu migrasi create_media_table. Uji migrasi, rollback satu langkah dan migrasi ulang pada nusacore_testing sebelum mengisi data uji; terapkan migrasi tambahan pada nusacore tanpa reset. Tidak memakai migrate:fresh atau menghapus log. Data layanan diuji dengan pemilik ULID dan cakram palsu dalam transaksi; tidak mengunggah berkas privat ke akun nyata hanya untuk demo. Data demo kerangka yang ada tetap dipakai dan seed lama tidak diulang tanpa kebutuhan.

Pemulihan kode selektif terhadap 49f0a7d; jangan reset worktree. Rollback lokal setelah terdapat media memerlukan izin/salinan tersendiri. Tidak mengganti APP_KEY, kredensial, porta SSR atau data proyek lain.

## Bukti yang direncanakan

- PHP: relasi pemilik ULID/metadata, berkas sah dan MIME/ekstensi/isi/ukuran salah, akses pemilik lain, aktor/pemilik nonaktif/terhapus, privat/tanpa URL umum, penggantian gagal, transaksi luar dibatalkan, hapus dan simulasi/eksekusi pembersihan dengan pelindung direktori aktif/tidak dimiliki/terlalu baru. Gunakan target testing dan file palsu.
- Regresi bagian token/kerangka terdampak, TypeScript, Pint, build klien/SSR dan audit Composer yang berubah. Pertahankan bukti enam tes antrean preferensi serta bagian lain yang sumbernya tidak berubah.
- Browser Chrome DevTools: bandingkan kerangka rujukan, kartu/status/kosong, dialog konfirmasi Batal/Escape/fokus/menunggu/sukses, tema terang/gelap, aksen, 320/768/1024/1440 piksel, SSR/hidrasi tanpa galat. Token pengujian dicabut melalui alur resmi; jangan menyimpan token rahasia dalam artefak.
- check-plan sebelum kode/paket/migrasi; REPORT/check-report, pemeriksaan dokumen/kerahasiaan dan pembaruan STATUS/NEXT_TASK/SESSION_HANDOFF/TASK_INDEX setelah hasil nyata.

## Batas dan risiko

Tidak ada REST baru atau perubahan OpenAPI. Core Media belum mengotorisasi sumber daya bisnis secara umum: Policy pemilik wajib tersedia, tanpa Policy selalu ditolak. Tidak menerapkan profil tulis/avatar pengguna, tabel/formulir penuh, izin/registri/linimasa masa depan, S3/MinIO, konversi gambar/antrean atau pemindai virus. Konsumen VS-009 harus memakai layanan internal dan jalur unduh berizin miliknya sendiri; jangan mengambil getUrl privat dari paket.

Penggantian sistem berkas bukan transaksi PostgreSQL: kompensasi langsung dan pembersihan yatim terarah menjadi bukti wajib. Transaksi luar dapat meninggalkan berkas baru yatim sampai pembersihan, tetapi media lama harus tetap dapat dipakai. Perintah pembersihan tidak menyapu direktori tanpa penanda kepemilikan. Tidak mengklaim pemantauan/cadangan/penjadwal produksi siap.

## Sumber resmi

- [Spatie: pemasangan](https://spatie.be/docs/laravel-medialibrary/v11/installation-setup), [persyaratan](https://spatie.be/docs/laravel-medialibrary/v11/requirements), [lampiran berkas](https://spatie.be/docs/laravel-medialibrary/v11/basic-usage/associating-files), [jalur khusus](https://spatie.be/docs/laravel-medialibrary/v11/advanced-usage/using-a-custom-directory-structure).
- [Radix AlertDialog](https://www.radix-ui.com/primitives/docs/components/alert-dialog), sumber/types Radix dan Laravel yang terpasang sebagai verifikasi tanda tangan aktual.
