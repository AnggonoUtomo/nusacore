# Spesifikasi Ruang Kerja

Nama pada kolom pengenal modul adalah nama teknis. Judul dan petunjuk yang ditampilkan kepada pengguna menggunakan bahasa Indonesia.

| Ruang kerja | Pengenal modul | Kartu informasi adaptif | Isi utama dan interaksi |
|---|---|---|---|
| Dasbor | `Application Shell` | Pengguna aktif, peran, aktivitas keamanan, tren masuk | Ringkasan operasional, linimasa, pusat notifikasi, pintasan |
| Pengguna | `UserManagement` | Total, aktif, nonaktif, terhapus | Tabel, foto/inisial, formulir halaman/panel/dialog, tindakan massal, ekspor, tampilan tersimpan, sorotan baris, perlindungan perubahan |
| Role & permission | `AccessControl` | Jumlah peran dan izin | Tabel peran, matriks izin, pratinjau efektif, peringatan peran terlindungi, otorisasi server |
| Pengaturan Global | `GlobalSettings` | Kelompok dan perubahan pengaturan | Formulir menurut tipe, pratinjau aksen/pencarian/paginasi, penanda fitur terdaftar A02 dan kartu jumlah aktif/nonaktif |
| Impersonasi | `Impersonation` | Sesi aktif dan kedaluwarsa | Alasan, pemilihan target, riwayat, spanduk tetap, hitung mundur durasi, tombol berhenti |
| Log Audit | `AuditLog` | Kejadian harian dan perubahan keamanan | Tabel hanya-baca, pencarian/penyaring, linimasa dua aktor, penyamaran data, ekspor berizin tersendiri |
| Log Masuk | `LoginLog` | Masuk berhasil/gagal | Tabel hanya-baca, penyaring, identitas tersamar, rincian aman |
| Registri Modul | `ModuleRegistry` | Modul aktif dan dependensi | Tabel manifest, pemeriksaan dependensi, navigasi menurut izin |
| Kesehatan Sistem | `SystemHealth` | Versi, basis data, SSR, antrean, penjadwal, penyimpanan/cakram, cadangan terverifikasi, keamanan | Diagnostik hanya-baca, sehat/peringatan/kritis, rincian menurut izin, waktu pemeriksaan dan tombol segarkan |

Semua ruang kerja memakai bilah atas/kepala bilah samping yang melekat, efek kaca saat digulir, tema terang/gelap, sebelas aksen, panduan bergambar, dan pintasan sesuai konteks. Bilah samping menggulir secara mandiri; bilah gulir tersembunyi tetap berfungsi. Pencarian/paginasi di server membaca pengaturan global bertipe. Notifikasi singkat Sonner dan petunjuk mengambang mengikuti aksen; status semantik mempertahankan warnanya.

Penanda fitur dikelola dalam Pengaturan Global dan memerlukan izin, audit, serta penegakan sisi server. Fondasi Media tidak mempunyai ruang kerja pengelola media umum pada v1.0.2.
