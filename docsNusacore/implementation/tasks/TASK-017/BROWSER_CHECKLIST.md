# Penutupan browser TASK-017

Status: seluruh langkah penutupan Web selesai; bukti pada CLOSURE_BROWSER.json dan EVIDENCE.md.

12 Desember 2026. Lingkup hanya bukti yang masih terbuka; tes server dan build tetap memakai bukti sebelumnya selama sumbernya tidak berubah.

1. Buka aplikasi nyata pada `/system/login-logs`: pastikan HTML awal terisi, hidrasi berhasil, tiga statistik dan tabel muncul tanpa galat konsol. Cocokkan susunan dengan mockup menu Login Log yang sudah dicatat pada PLAN.
2. Saring Gagal dan periode 7 hari, gunakan pencarian, buka rincian melalui waktu, lalu kembali. Pastikan penyaring tetap, detail berupa halaman biasa dan identitas gagal tersamar.
3. Gunakan papan ketik untuk pencarian `/`, palet `Ctrl+K`, ekspor `E` dan panduan `?`; pastikan fokus pulih setelah panel ditutup. Ekspor satu CSV sesuai penyaring/kolom melalui UI; jangan menambah data massal untuk mengulang bukti antrean yang sudah lulus.
4. Periksa daftar/detail pada lebar 1440, 768 dan 320 piksel serta satu pemeriksaan mode gelap. Dokumen tidak boleh meluber; tabel dapat menggulir di wadahnya. Simpan pilihan tema dan penyaring semula jika diubah untuk pemeriksaan.
5. Simpan dua tangkapan layar aplikasi nyata pada `public/guides/log-masuk.png` dan `public/guides/log-masuk-detail.png`. Tinjau hasil gambar dan buka panduan untuk membuktikan gambar dimuat. Jangan mengganti gambar dengan ilustrasi rekaan atau menyalin rahasia.
6. Catat hasil aktual beserta batasnya; perbarui REPORT/EVIDENCE/STATUS/NEXT_TASK/SESSION_HANDOFF/TASK_INDEX. Web hanya dinyatakan selesai sesudah bukti ini terpenuhi. VS keseluruhan tetap PARTIAL karena API ditunda A07.

Riwayat ketika daftar ini disiapkan (sudah dipulihkan): alat Chrome DevTools lama tidak tersedia; browser resmi melaporkan Chrome belum tersedia. Pengguna sudah mengonfirmasi ekstensi aktif. Pertanyaan diagnostik sekarang dibatasi kecocokan ID ekstensi yang dibutuhkan penghubung baru, bukan meminta izin implementasi ulang.
