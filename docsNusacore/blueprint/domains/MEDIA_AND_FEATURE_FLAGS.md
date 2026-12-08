# Kontrak Fondasi Media dan Penanda Fitur — A02

## CT-025 Mengelola Media

Layanan `Core/Media` menyediakan unggah, lampirkan, ganti, hapus, serta metadata/unduh melalui adaptor Spatie Media Library. Avatar pada UserManagement adalah pengguna pertama layanan ini.

- Validasi MIME, isi sebenarnya, ekstensi, ukuran, serta nama berkas yang aman. Penyimpanan **privat sebagai bawaan**; S3/MinIO opsional.
- Setiap akses dan perubahan media wajib melewati Policy sumber daya pemilik; URL privat harus dibatasi atau ditandatangani.
- Penggantian lama hanya boleh dibersihkan setelah penggantian baru berhasil. Berkas yatim dibersihkan terjadwal dengan simulasi dan laporan.
- Saat integrasi, uji kompatibilitas tabel/relasi polimorfis Spatie dengan model pengguna ULID. Jangan mengubah struktur paket tanpa alasan dan pengujian.
- Tidak membuat titik akhir API media generik; unggah avatar API hanya bila kontrak profil mengizinkan.
- **Uji:** berkas benar/salah, unduhan tidak berizin, penggantian gagal tetap menyimpan media sebelumnya, penyimpanan privat dan pengguna terhapus sementara.

## CT-026 Mengubah Nilai pengganti Penanda Fitur

Registri kode menetapkan kunci tetap, bawaan, editabilitas, keterangan, dan dependensi. Admin Web dengan `system.features.update` hanya boleh mengubah kunci terdaftar yang dapat disunting. Nilai pengganti disimpan sebagai pengaturan bertipe `features.<registered_key>`.

**Akses efektif = modul aktif DAN penanda fitur aktif DAN Policy/Gate mengizinkan.** Fitur nonaktif harus ditolak sisi server walaupun URL diketik langsung; UI/menu/palet perintah mengikuti statusnya. Penanda fitur tidak boleh memberikan izin yang sebelumnya ditolak, menonaktifkan audit, atau mengubah aturan tetap keamanan.

Perubahan dicatat dengan aktor/nilai lama-baru yang aman, tembolok disegarkan, dan permintaan berikutnya memakai nilai terbaru. **Uji:** URL fitur nonaktif, penanda fitur aktif tanpa izin, kunci tidak dikenal, tembolok lama, audit, serta tampilan perintah. Tidak ada titik akhir mutasi REST v1.

## Rincian integrasi yang dipertahankan

Nama kontrak teknis: `ManageMediaAttachment` (CT-025) dan `UpdateFeatureFlagOverride` (CT-026). Pemiliknya adalah layanan media inti serta modul `GlobalSettings`/`ModuleRegistry`. Panggil media dari lapisan aplikasi, bukan pengendali bebas tanpa autentikasi. Penyimpanan lokal adalah bawaan; S3/MinIO opsional. Visibilitas publik hanya bila disetujui secara tegas. Pemindaian virus merupakan kemungkinan integrasi, bukan kemampuan yang diasumsikan tersedia.

Saat nilai pengganti fitur tidak ada, gunakan nilai bawaan manifest kode. Tolak kunci tidak dikenal dan perubahan penanda yang tidak boleh disunting. Izin mengubah penanda tidak sama dengan izin sumber daya yang dilindungi. Uji manifest hilang, akses URL/API yang relevan saat fitur nonaktif, serta keadaan menu/perintah pada permintaan berikutnya.

`Core/Media/{Contracts,Services,DTOs,Rules}` dan `Core/Features/{Registry,Contracts,Support}` adalah layanan platform bersama dalam aplikasi yang sama, bukan layanan mikro terpisah. `NusaAvatar` memakai media; `NusaDataTable`, `NusaCommandPalette`, serta registri menu memakai keadaan fitur efektif dengan pemeriksaan ulang pada server. Jangan membuat `NusaFeatureGuard` atau komponen ke-16.
