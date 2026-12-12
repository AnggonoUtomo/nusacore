# Panduan Penerapan dan Pengoperasian

Dokumen ini menjelaskan standar pengoperasian, **bukan catatan instalasi yang telah dijalankan**. Versi PHP, Composer, Node, Laravel, Spatie, Sanctum, dan Inertia harus diperiksa terhadap persyaratan resmi pada saat implementasi, kemudian dikunci dan diuji.

## Pengembangan lokal

Gunakan PHP/Composer/Node/PostgreSQL secara langsung pada sistem operasi tanpa Docker. Siapkan kunci aplikasi, koneksi basis data, email, sesi, tembolok, antrean/penjadwal, dan proses SSR. Jalankan migrasi sesuai versi paket serta pengisi data awal demo hanya pada lingkungan lokal yang disetujui. Pastikan Wayfinder/Boost tidak masuk ke manifest atau berkas penguncian dependensi. Uji halaman Inertia SSR, hidrasi React, dan autentikasi API.

Setelah dikembangkan pada VS-001, jalankan `nusacore:setup --check` sebelum mode pemasangan awal interaktif. Perintah pemasangan awal meminta konfirmasi sebelum migrasi/admin pertama, aman diulang, serta tidak menyimpan kata sandi atau rahasia. `nusacore:about` melaporkan versi; `nusacore:doctor` memeriksa kesehatan dan kompatibilitas tanpa perbaikan otomatis.

## Penerapan pada server pelanggan/VPS

Sediakan web server HTTPS, pengelola proses PHP, PostgreSQL dengan akun terbatas, layanan Node SSR yang dikelola, penjadwal, dan pekerja antrean bila diperlukan. Lindungi variabel rahasia, izin berkas, pencatatan log, pemantauan, serta cadangan basis data dan media. Jalankan migrasi pada waktu pemeliharaan yang disetujui, dengan prosedur pemulihan yang telah disiapkan.

Uji perenderan awal SSR, kesehatan sistem, sesi Web, token API, dan koneksi basis data. Gangguan SSR harus terdeteksi. Jangan mengklaim perpindahan otomatis ke perenderan peramban jika belum diuji.

## Cadangan dan pemulihan

Tentukan penanggung jawab, jadwal, retensi, enkripsi, dan lokasi penyimpanan cadangan PostgreSQL serta berkas/media. Lakukan uji pemulihan pada lingkungan nonproduksi. Status cadangan sehat berarti **berhasil diverifikasi**, bukan sekadar pernah dijadwalkan.

## Diagnostik dan insiden

Pantau Web, SSR, PostgreSQL, antrean, penjadwal, kapasitas cakram, dan penyimpanan. Diagnostik harus hanya-baca, berizin, serta menyamarkan rahasia. Siapkan prosedur mulai ulang SSR, pencabutan token yang bocor, pemulihan basis data, dan perlindungan log forensik. Penanda fitur tidak boleh melewati otorisasi sisi server; peristiwa audit kritis tidak dibersihkan otomatis.

## Catatan implementasi

Prosedur yang sesuai workspace saat ini, batas bukti lokal, pemilik proses Windows, pekerja ekspor, cadangan/pemulihan serta acuan server berada pada [panduan operasional](../../implementation/OPERATIONS.md). Pemeriksaan dan arsip TASK-021 tidak sama dengan penerapan produksi.
