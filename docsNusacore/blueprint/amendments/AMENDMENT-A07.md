# Amendemen A07 — Selesaikan Base Web Sebelum API

Status: DISETUJUI pengguna dalam percakapan, 10 Desember 2026 (Asia/Jakarta).

Instruksi nyata:

> ok, tahan semua API dulu. kita akan kerjakan base web, baru setelah itu API kita kerjakan. commit/push hasil task 16 lalu kerjakan step berikutnya

Pekerjaan pengembangan seluruh API ditunda sampai base Web selesai. API yang sudah tersedia dipertahankan; instruksi ini tidak meminta mematikan layanan atau mengubah kontrak autentikasi/token yang sudah berjalan. Tidak menambah endpoint, kemampuan token atau memperluas daftar izin API pada tahap Web. Usulan settings:read/batas9 dan roles:read/permissions:read tetap tidak diterapkan dan tidak ditanyakan ulang sebelum fase API.

Tahap Web diteruskan satu VS pada satu waktu mengikuti katalog. Setelah Web sebuah VS selesai dan bukti relevannya terpenuhi, Web VS berikutnya boleh dimulai atas instruksi pengguna, meskipun API VS sebelumnya masih tercatat tertunda. Status keseluruhan VS tetap PARTIAL sampai API yang dipersyaratkan selesai pada fase API. Pisahkan status Web selesai dari VS keseluruhan; jangan mengklaim G09 lulus atau memalsukan check-report yang mengharuskan COMPLETE. Kontrak bisnis, arsitektur dan batas keamanan tetap berlaku.

Instruksi ini mengizinkan commit/push TASK-016 lalu satu langkah Web berikutnya, TASK-017 / VS-012 Log Masuk. Hasil tugas baru tidak otomatis dikirim. Tidak mengizinkan reset data, penghapusan log runtime atau pembaruan dependensi di luar kebutuhan yang sudah disetujui. Implementasi/pengujian retensi memakai dry-run dan DB pengujian; pembersihan runtime memerlukan instruksi terpisah.
