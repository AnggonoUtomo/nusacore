# Kontrak Pemasangan dan Diagnostik — A02

## CT-023 Menjalankan Pemasangan Awal

- **Jalur:** CLI `php artisan nusacore:setup`; opsi `--check` hanya melakukan pemeriksaan tanpa perubahan berkas/basis data.
- **Prasyarat:** akses administrator lokal, konfigurasi dasar tersedia, pengamanan produksi diperiksa. Akun super-admin pertama hanya dibuat ketika kondisi penyiapan awal memang terpenuhi.
- **Validasi:** versi lingkungan eksekusi dan ekstensi, koneksi PostgreSQL, izin penyimpanan, kunci aplikasi, SSR, dan penjadwal. Jangan menampilkan kata sandi, kunci, atau kredensial basis data.
- **Langkah yang mengubah data:** hanya setelah konfirmasi tegas; migrasi aman, pembuatan admin pertama melalui masukan rahasia, laporan tahap yang berhasil dan tindakan manual yang tersisa. Tidak memasang paket OS/lingkungan eksekusi atau mereset basis data otomatis.
- **Pengulangan:** deteksi migrasi/admin yang sudah ada; tidak membuat duplikasi atau menimpa konfigurasi, dan kegagalan parsial dapat dilanjutkan secara aman.
- **Uji:** instalasi baru, pengulangan, mode `--check`, pembatalan, gagal migrasi, larangan membuka rahasia.

## CT-024 Menjalankan Diagnostik Sistem

- **Jalur:** CLI `nusacore:doctor` dan ruang kerja Web dengan izin khusus; API `/health` tetap memberi informasi minimum yang sudah disetujui.
- **Pemeriksaan:** lingkungan eksekusi/versi, PostgreSQL, SSR, antrean, sinyal berkala penjadwal, penyimpanan/cakram, cadangan terakhir **terverifikasi**, dan konfigurasi keamanan dasar.
- **Hasil:** `healthy`, `warning`, atau `critical` beserta waktu, alasan aman, dan anjuran tindak lanjut. Kondisi tanpa bukti tidak boleh dilabeli sehat.
- **Keamanan:** hanya-baca, tidak memperbaiki otomatis, pemeriksaan mahal dibatasi atau disimpan dalam tembolok, rahasia tidak ditampilkan.
- **Uji:** layanan sehat/gagal, bukti cadangan hilang, hak akses ditolak, tidak ada rahasia dalam keluaran.

Ruang kerja memakai `NusaPageHeader`, `NusaStatCard`, `NusaStatusBadge`, tombol penyegaran, dan rincian yang disaring sesuai izin operator.

## Rincian kontrak yang dipertahankan

Nama kontrak teknis: `InitializeApplicationSetup` (CT-023) dan `RunSystemDiagnostics` (CT-024). Kondisi awal super-admin hanya terpenuhi bila belum ada administrator valid. Tahap konfigurasi metadata aplikasi, migrasi, serta pembuatan akun dilakukan hanya sesuai persetujuan; migrasi produksi memerlukan kondisi pemeliharaan/cadangan yang aman. Kesalahan lingkungan tidak cocok, basis data tidak terjangkau, administrator sudah ada, pembatalan/migrasi gagal, dan SSR terganggu dilaporkan per tahap. Uji pula pengamanan produksi dan kelanjutan setelah gagal sebagian; jangan mengklaim berhasil tanpa bukti.

Status mesin `healthy`, `warning`, `critical` ditampilkan sebagai sehat, peringatan, kritis. Bukti tidak tersedia berarti belum diketahui/peringatan, bukan sehat. Cadangan menampilkan waktu verifikasi, bukan jadwal pekerjaan. Pemeriksaan tidak boleh memasang, membersihkan, memulai ulang, atau memperbaiki layanan otomatis. Batasi permintaan dan simpan hasil mahal dalam tembolok berjangka pendek yang jelas.
