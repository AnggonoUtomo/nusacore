# Penggunaan Fondasi Media

Implementasi CT-025 / VS-004 berada pada `app/Core/Media`. [Laporan TASK-006](tasks/TASK-006/REPORT.md) memuat hasil pengujian dan batasnya. TASK-013 mengintegrasikan avatar/profil tulis dengan rute Web privat. Revisi 2 mengikuti [A05](../blueprint/amendments/AMENDMENT-A05.md) untuk crop/pratinjau/kompresi; API media generik tetap tidak tersedia.

## Kontrak konsumen

Panggil `ManageMediaAttachment` melalui lapisan aplikasi. Aktor adalah model User NusaCore; pemilik merupakan model Eloquent yang menerapkan `Spatie\MediaLibrary\HasMedia` dan memakai `InteractsWithMedia`. Daftarkan alias relasi polimorfis pemilik serta Policy-nya pada penyedia modul. Kolom pemilik pada tabel media mendukung ULID; ID media sendiri tetap bigint internal Spatie.

Policy pemilik wajib menyediakan `viewMedia(User $actor, Owner $owner)` dan `updateMedia(User $actor, Owner $owner)`. Definisikan aturan sumber daya yang sebenarnya; tanpa Policy/kemampuan yang sesuai layanan menolak akses. Layanan memuat ulang aktor/pemilik, menolak aktor nonaktif/terhapus serta pemilik yang terhapus/nonaktif, dan mencari ID media melalui relasi pemilik. UI bukan pemberi izin.

Daftarkan koleksi `avatar` pada model pemilik:

```php
public function registerMediaCollections(): void
{
    $this->addMediaCollection('avatar')
        ->useDisk('media_private')
        ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
}
```

Jangan memakai `singleFile()` atau batas jumlah otomatis: paket dapat menghapus berkas lama sebelum transaksi penggantian dikonfirmasi. Gunakan operasi `replace` layanan. Konsumen pertama tetap avatar; koleksi umum, impor URL dan penyimpanan publik belum didukung; pengkodean ulang gambar baru mengikuti A05.

| Operasi | Perilaku |
|---|---|
| `attach($actor, $owner, $uploadedFile)` | Validasi dan lampirkan gambar baru; mengembalikan MediaData |
| `replace($actor, $owner, $id, $uploadedFile)` | Kunci pemilik, simpan baru, tandai lama, bersihkan lama sesudah transaksi terluar dikonfirmasi |
| `remove($actor, $owner, $id)` | Periksa hak ubah; tandai untuk dihapus sesudah konfirmasi transaksi |
| `metadata($actor, $owner, $id)` | Periksa hak baca; hanya id, name, mimeType dan size |
| `download($actor, $owner, $id)` | Periksa hak baca; respons aliran privat, no-store dan nosniff |

MediaData tidak mengandung URL atau lokasi cakram. Saat VS-009 menambah jalur foto milik sumber daya, kembalikan respons `download` dari pengendali Web terautentikasi dan berikan URL rute tersebut kepada `NusaAvatar`. Jangan memakai `getUrl()`/URL penyimpanan langsung: pembangkit URL privat sengaja menolaknya. Token API tidak otomatis boleh mengunduh atau mengunggah; matriks API/kontrak profil tetap berlaku.

## Validasi dan transaksi

Avatar menerima JPEG/PNG/WebP maksimum 2 MiB, dimensi maksimum 4096×4096 piksel. Pemeriksaan mencakup unggahan sah, tipe MIME hasil pemeriksaan berkas, isi gambar, ekstensi yang sesuai, ukuran dan dimensi. SVG serta berkas program yang disamarkan ditolak. Sumber asli divalidasi dahulu, kemudian OptimizeImageUpload menyandikan ulang piksel menjadi WebP kualitas 80, maksimal 512 piksel tanpa pembesaran, dengan transparansi. Nama media UUID acak berekstensi .webp; MediaData memuat MIME/ukuran keluaran aktual. Metadata sumber tidak disalin ke keluaran. Ini bukan pemindaian virus; gambar lama tidak diubah massal.

Penyimpanan bawaan khusus `media_private` berada di `storage/app/private/media`, tanpa URL/serve publik. Satu direktori UUID per media dilengkapi penanda `.nusacore-media` yang dibuat server. Lokasi kanonis, UUID dan penanda diperiksa sebelum pembersihan direktori; direktori aktif atau tanpa bukti kepemilikan tidak disapu.

Penggantian memakai transaksi PostgreSQL, `afterCommit` untuk menghapus lama dan `afterRollBack` untuk kompensasi berkas baru. Pembatalan transaksi pemilik di luar layanan juga mempertahankan berkas lama dan membersihkan berkas baru. Bila proses mati atau cakram gagal saat kompensasi, penanda memungkinkan pemeriksaan yatim berikutnya; kegagalan pembersihan dicatat tanpa nama/path unggahan atau rahasia. Berkas lama yang sudah ditandai tidak dapat dibaca lagi melalui layanan. Transaksi sistem berkas bukan transaksi basis data.

## Crop/pratinjau dan kompresi bersama — A05

Spatie Laravel Media Library 11.23.16 tetap mengelola model media/relasi ULID, cakram privat serta penyimpanan/penggantian/penghapusan. Tidak mengganti paket atau membuat tabel media paralel. OptimizeImageUpload berada di jalur attach/replace bersama; GD dengan dukungan WebP diperlukan dan telah dibuktikan pada CLI serta alur Apache lokal. Berkas sementara disiapkan hanya setelah validasi/otorisasi dan selalu dihapus melalui finally, termasuk saat penyimpanan gagal.

ImageUploadField dan Support/ImageUpload dipakai oleh pengguna/profil, yaitu seluruh formulir gambar yang saat ini tersedia. Formulir gambar modul berikutnya wajib memakai bagian bersama ini dan layanan ManageMediaAttachment. Crop persegi memakai pembesaran/posisi mendatar/tegak, drag pointer dan masukan range berlabel untuk papan ketik. Canvas menampilkan potongan serta pratinjau avatar. Satu tombol Simpan menyiapkan PNG sementara <=512 piksel tanpa pembesaran untuk menghindari kompresi lossy berulang, kemudian server menyimpan WebP. Gambar sangat kecil/sederhana tidak dijanjikan selalu berukuran byte lebih kecil.

Sumber File/URL blob/pengaturan crop tidak dimasukkan ke remember/history. URL lokal dibebaskan saat ganti gambar/tutup/unmount, dan persiapan asinkron dibatalkan saat sesi berakhir. CSP hanya menambah blob: pada img-src, tanpa melonggarkan script-src/style-src. Gambar ilegal/rusak/besar/di luar dimensi ditolak dan pengiriman ditahan. Mencabut pilihan unggahan mempertahankan avatar lama; penggantian dan rollback memakai transaksi fondasi yang sama.

Pola potongan mengikuti [Canvas drawImage](https://developer.mozilla.org/en-US/docs/Web/API/CanvasRenderingContext2D/drawImage). Pengkodean WebP mengikuti [PHP imagewebp](https://www.php.net/manual/en/function.imagewebp.php), termasuk pemeriksaan berkas hasil karena nilai balik true tidak selalu menjamin keluaran tersedia. Bukti [revisi 2 TASK-013](tasks/TASK-013/R2_EVIDENCE.md) mencakup kompresi/transparansi/berkas sementara/rollback dan peramban nyata.

## Pemeriksaan dan pemulihan

```bash
php artisan nusacore:media-cleanup --dry-run
```

Tanpa opsi, perintah juga hanya simulasi. Laporan menyebut direktori yang diperiksa, kandidat yatim/media lama, jumlah dihapus dan gagal. Direktori ditelusuri secara bertahap; baris media lama diproses per 100. Tidak berhenti pada seribu direktori aktif lalu memberi kesan pemeriksaan selesai. Media/direktori harus berumur sedikitnya 24 jam, mempunyai penanda sah dan lulus pemeriksaan referensi ulang sebelum dihapus.

`--execute` memerlukan konfirmasi interaktif dan hanya diizinkan pada local/testing. Produksi, noninteraktif dan kombinasi `--execute --dry-run` ditolak. Tidak pernah menghapus akar cakram, direktori tidak dimiliki atau data aktif. Perintah Spatie `media-library:clean/clear` bukan prosedur pemeliharaan NusaCore; jangan menjalankannya untuk menggantikan pemeriksaan ini.

Penjadwal Laravel mendaftarkan simulasi harian dengan laporan `storage/logs/media-cleanup.log`. Layanan penjadwal sistem operasi belum dipasang/diverifikasi. Tidak ada pembersihan produksi otomatis atau klaim cadangan siap. Rollback tabel lokal setelah digunakan memerlukan persetujuan dan salinan pemulihan tersendiri.

## Sumber

Pola dasar mengikuti [Spatie Media Library](https://spatie.be/docs/laravel-medialibrary/v11/basic-usage/associating-files) dan [jalur khusus](https://spatie.be/docs/laravel-medialibrary/v11/advanced-usage/using-a-custom-directory-structure); tanda tangan transaksi diperiksa pada sumber Laravel 13.45 yang terpasang. Lock memakai Media Library 11.23.16. S3/MinIO, konversi dan layanan antivirus belum diuji atau dipasang.
