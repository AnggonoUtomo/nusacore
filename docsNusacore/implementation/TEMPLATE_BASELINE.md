# Acuan templat NusaCore untuk aplikasi turunan

Penegasan pengguna 13 Desember 2026: NusaCore adalah basecore yang dipakai ulang untuk banyak aplikasi. Server, OS, domain dan nama basis data dipilih setiap aplikasi turunan. Tahap fondasi tidak memerlukan satu server/domain produksi. Ini penegasan tujuan templat pada MASTER_BLUEPRINT, bukan perubahan menjadi layanan banyak organisasi dalam satu instalasi.

## Baseline pengembangan Laragon

Versi berikut diperiksa langsung 13 Desember 2026 melalui executable lokal, versi server PostgreSQL dan konfigurasi aplikasi yang sudah dimuat. Inventaris ini tidak menjalankan migrasi, pengujian ulang, instalasi atau perubahan layanan.

| Bagian | Acuan yang diperiksa |
|---|---|
| Lingkungan referensi | Windows/Laragon |
| Server Web aktif | Apache 2.4.62 Win64 |
| PHP CLI | 8.4.16; batas proyek ^8.4 mengikuti composer.json |
| Laravel terkunci | 13.46.0 |
| PostgreSQL server | 14.5 |
| Node.js / npm | 24.12.0 / 11.6.4 |
| Redis server tersedia | 5.0.14.1; ekstensi PHP redis tersedia dan klien terkonfigurasi phpredis |
| Cache / sesi NusaCore saat inventaris |file / file |
| Antrean bawaan |sync; ekspor tetap memakai koneksi database/table-exports secara eksplisit |

Keberadaan Redis pada Laragon adalah fakta lingkungan. Penggunaan Redis sebagai backend cache, sesi atau antrean memerlukan konfigurasi dan bukti lingkup tersebut; inventaris ini tidak mengklaim alur Redis sudah diterima. Paket aplikasi dipasang mengikuti composer.lock/package-lock.json, bukan diperbarui bebas saat membuat turunan.

Versi referensi menunjukkan lingkungan yang sudah dipakai untuk pengembangan/penerimaan. Kompatibilitas versi/OS lain dinilai terhadap persyaratan paket dan pemeriksaan instalasi yang tersedia. Inventaris ini tidak mengubah batas versi atau mengklaim semua versi/OS telah diuji. Status dukungan vendor dan persyaratan pengoperasian tetap tercatat pada matriks kompatibilitas, terpisah dari bukti aplikasi lokal.

## Pemakaian ulang per aplikasi

Setiap aplikasi turunan mempunyai identitas aplikasi, APP_URL/domain, basis data, APP_KEY/kredensial, sesi/cache, penyimpanan dan konfigurasi layanan sendiri. Port SSR dan pekerja antrean harus diatur agar beberapa aplikasi tidak bertabrakan. Nama mesin/domain/path lokal NusaCore merupakan contoh konfigurasi lingkungan referensi.

Arah pekerjaan berikutnya adalah panduan dan pembuktian penggunaan templat: menyiapkan proyek turunan dengan identitas terpisah, memakai perintah setup/doctor yang sudah ada, serta memastikan fungsi dasar pada instalasi baru yang terisolasi. Nama server/domain produksi tidak menjadi prasyarat untuk merencanakan atau menyiapkan templat.

Penerimaan VS-016 tetap COMPLETE pada 68f4c67. Bukti lulus digunakan kembali selama sesuai. Penegasan ini hanya memperbaiki arah rencana; belum membuat aplikasi turunan, mengganti .env/paket/data, atau mengizinkan commit/push baru.

## Penyelesaian TASK-028

Panduan dan pembuktian pemasangan baru kini selesai lokal. Ikuti [TEMPLATE_REUSE](TEMPLATE_REUSE.md) dan [laporan instalasi terisolasi](tasks/TASK-028/REPORT.md). Catatan penegasan awal di atas bersifat historis; penyelesaian ini tidak menetapkan satu server/OS/domain produksi. Bukti salinan memakai revisi 9d8df03 ditambah koreksi boot yang dicatat pada laporan.
