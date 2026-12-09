# Penggunaan Fondasi Media

Implementasi CT-025 / VS-004 berada pada `app/Core/Media`. [Laporan TASK-006](tasks/TASK-006/REPORT.md) memuat hasil pengujian dan batasnya. Layanan internal ini belum menambah rute unggah/unduh atau profil tulis; integrasi avatar pengguna mengikuti VS-009.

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

Jangan memakai `singleFile()` atau batas jumlah otomatis: paket dapat menghapus berkas lama sebelum transaksi penggantian dikonfirmasi. Gunakan operasi `replace` layanan. Konsumen pertama tetap avatar; koleksi umum, impor URL, konversi dan penyimpanan publik belum didukung.

| Operasi | Perilaku |
|---|---|
| `attach($actor, $owner, $uploadedFile)` | Validasi dan lampirkan gambar baru; mengembalikan MediaData |
| `replace($actor, $owner, $id, $uploadedFile)` | Kunci pemilik, simpan baru, tandai lama, bersihkan lama sesudah transaksi terluar dikonfirmasi |
| `remove($actor, $owner, $id)` | Periksa hak ubah; tandai untuk dihapus sesudah konfirmasi transaksi |
| `metadata($actor, $owner, $id)` | Periksa hak baca; hanya id, name, mimeType dan size |
| `download($actor, $owner, $id)` | Periksa hak baca; respons aliran privat, no-store dan nosniff |

MediaData tidak mengandung URL atau lokasi cakram. Saat VS-009 menambah jalur foto milik sumber daya, kembalikan respons `download` dari pengendali Web terautentikasi dan berikan URL rute tersebut kepada `NusaAvatar`. Jangan memakai `getUrl()`/URL penyimpanan langsung: pembangkit URL privat sengaja menolaknya. Token API tidak otomatis boleh mengunduh atau mengunggah; matriks API/kontrak profil tetap berlaku.

## Validasi dan transaksi

Avatar menerima JPEG/PNG/WebP maksimum 2 MiB, dimensi maksimum 4096×4096 piksel. Pemeriksaan mencakup unggahan sah, tipe MIME hasil pemeriksaan berkas, isi gambar, ekstensi yang sesuai, ukuran dan dimensi. SVG serta berkas program yang disamarkan ditolak. Nama yang disimpan berupa UUID acak dengan ekstensi hasil validasi. Ini bukan pemindaian virus atau penghapusan metadata EXIF; jangan mengklaim kemampuan tersebut tersedia.

Penyimpanan bawaan khusus `media_private` berada di `storage/app/private/media`, tanpa URL/serve publik. Satu direktori UUID per media dilengkapi penanda `.nusacore-media` yang dibuat server. Lokasi kanonis, UUID dan penanda diperiksa sebelum pembersihan direktori; direktori aktif atau tanpa bukti kepemilikan tidak disapu.

Penggantian memakai transaksi PostgreSQL, `afterCommit` untuk menghapus lama dan `afterRollBack` untuk kompensasi berkas baru. Pembatalan transaksi pemilik di luar layanan juga mempertahankan berkas lama dan membersihkan berkas baru. Bila proses mati atau cakram gagal saat kompensasi, penanda memungkinkan pemeriksaan yatim berikutnya; kegagalan pembersihan dicatat tanpa nama/path unggahan atau rahasia. Berkas lama yang sudah ditandai tidak dapat dibaca lagi melalui layanan. Transaksi sistem berkas bukan transaksi basis data.

## Pemeriksaan dan pemulihan

```bash
php artisan nusacore:media-cleanup --dry-run
```

Tanpa opsi, perintah juga hanya simulasi. Laporan menyebut direktori yang diperiksa, kandidat yatim/media lama, jumlah dihapus dan gagal. Direktori ditelusuri secara bertahap; baris media lama diproses per 100. Tidak berhenti pada seribu direktori aktif lalu memberi kesan pemeriksaan selesai. Media/direktori harus berumur sedikitnya 24 jam, mempunyai penanda sah dan lulus pemeriksaan referensi ulang sebelum dihapus.

`--execute` memerlukan konfirmasi interaktif dan hanya diizinkan pada local/testing. Produksi, noninteraktif dan kombinasi `--execute --dry-run` ditolak. Tidak pernah menghapus akar cakram, direktori tidak dimiliki atau data aktif. Perintah Spatie `media-library:clean/clear` bukan prosedur pemeliharaan NusaCore; jangan menjalankannya untuk menggantikan pemeriksaan ini.

Penjadwal Laravel mendaftarkan simulasi harian dengan laporan `storage/logs/media-cleanup.log`. Layanan penjadwal sistem operasi belum dipasang/diverifikasi. Tidak ada pembersihan produksi otomatis atau klaim cadangan siap. Rollback tabel lokal setelah digunakan memerlukan persetujuan dan salinan pemulihan tersendiri.

## Sumber

Pola dasar mengikuti [Spatie Media Library](https://spatie.be/docs/laravel-medialibrary/v11/basic-usage/associating-files) dan [jalur khusus](https://spatie.be/docs/laravel-medialibrary/v11/advanced-usage/using-a-custom-directory-structure); tanda tangan transaksi diperiksa pada sumber Laravel 13.45 yang terpasang. Lock memakai Media Library 11.23.16. S3/MinIO, konversi dan layanan antivirus belum diuji atau dipasang.
