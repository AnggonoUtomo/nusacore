# Kontrak Peningkatan Versi dan Kompatibilitas — A02

## CT-027 Memeriksa Kompatibilitas

Perintah CLI `php artisan nusacore:about` dan `php artisan nusacore:doctor` bersifat **hanya-baca**. `about` menampilkan produk, versi fondasi, versi cetak biru, dan versi skema. `doctor` memeriksa lingkungan eksekusi, ekstensi, dependensi, basis data, SSR, dan kesiapan layanan tanpa melakukan perbaikan atau migrasi otomatis.

## Manifest versi

```json
{
  "product": "NusaCore",
  "version": "1.0.0",
  "blueprint_version": "1.0.2",
  "schema_version": 1
}
```

Contoh ini menunjukkan versi fondasi awal dan versi cetak biru dokumen. Nomor skema harus diperbarui jika implementasi nyata mengubahnya. Matriks kompatibilitas hanya boleh menyatakan kombinasi versi telah teruji bila ada bukti pemeriksaan pada VS terkait.

## Aturan peningkatan

- Gunakan penomoran semantik `MAJOR.MINOR.PATCH`, dengan versi fondasi dan dokumen yang dapat berbeda.
- Catat penambahan, perubahan, perbaikan, risiko kompatibilitas, migrasi, serta prosedur pemulihan pada `CHANGELOG.md` dan `UPGRADE.md`.
- Sebelum menerapkan perubahan, bandingkan versi, periksa berkas penguncian dependensi, telaah migrasi, buat cadangan, uji pada salinan/lingkungan uji, dan dapatkan persetujuan.
- **Jangan menjalankan pembaruan kode sumber otomatis** yang dapat menimpa kode khusus aplikasi turunan.
- Kompatibilitas yang gagal harus menghasilkan laporan dan langkah manual yang aman, bukan pembenahan destruktif.
- Wayfinder, Laravel Boost, dan kewajiban Docker tetap dilarang saat peningkatan versi.

## Kelengkapan rilis dan kondisi gagal

Nama kontrak teknis CT-027 adalah `CheckApplicationCompatibility`. Versi fondasi, versi dokumen, versi skema, dan versi aplikasi turunan dapat berbeda; manifest contoh tidak membuktikan aplikasi sudah dibuat. Setiap rilis membawa `CHANGELOG.md`, `UPGRADE.md`, `COMPATIBILITY_MATRIX.md`, `RELEASE_POLICY.md`, manifest versi, serta rujukan ADR terdampak.

Penggabungan dilakukan manual melalui pemilihan commit atau penggabungan perubahan yang ditinjau. Sebelum menerapkan perubahan, cocokkan BR/CT/VS dan gerbang terkait. Ketidakcocokan fondasi/lingkungan/skema menggagalkan `doctor` dan menghentikan kelanjutan otomatis dengan petunjuk aman; pemeriksaan tidak memasang paket, menjalankan migrasi, atau memperbaiki secara destruktif.
