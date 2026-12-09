# Perbaikan Respons Preferensi — Revisi 3

Tanggal: 9 Desember 2026 (Asia/Jakarta). Instruksi pengguna dan cakupan tercatat dalam [APPROVAL](APPROVAL.md) dan [PLAN](PLAN.md).

Masalah berasal dari alur tampilan: lipatan, tema dan aksen baru diterapkan sesudah PATCH Web beserta pengalihan selesai. Selama itu kontrol preferensi dikunci bersama. Pada Slow 3G, satu rangkaian membutuhkan 4.183,8 ms dan UI masih belum berubah ketika permintaan berjalan. Tidak ada bukti bahwa masalah ini membutuhkan perubahan basis data, paket, atau konfigurasi mesin.

Keadaan UI sekarang langsung memakai pilihan terbaru. Satu antrean bersama pada akar React menggabungkan masukan selama 150 ms dan mengirim paling banyak satu penulisan berjalan. Respons lama tidak mengganti pilihan terbaru, antrean bertahan ketika berpindah halaman, dan dibatalkan ketika akun berganti. Permintaan memakai rute Web bernama yang sama melalui Inertia asinkron dan respons parsial ui; Gate, validasi dan transaksi CT-018 tetap berlaku. Tidak menambah REST, migrasi, dependensi atau penanda akses.

Jika penyimpanan gagal, tampilan kembali ke pilihan terakhir yang telah terkonfirmasi. Pesan setempat dan tombol Coba lagi mempertahankan niat pilihan terakhir untuk dikirim ulang. Tidak ada toast, bilah kemajuan atau penguncian kontrol hanya karena jaringan lambat.

| Pengamatan lokal | Sebelum | Sesudah |
|---|---|---|
| Respons pilihan terhadap klik, Slow 3G | Menunggu penyimpanan sekitar 4,2 detik | Atribut berubah 3,3–4,6 ms; bingkai berikutnya 7,2–13,5 ms pada lima interaksi |
| Kontrol saat menyimpan | Dikunci bersama | Tetap dapat dipakai |
| Isi respons pada halaman profil | 2.775 bita | 1.377 bita, turun 50,38% |
| Durasi jaringan Slow 3G | 4.183,8 ms | Sekitar 4.204 ms; tidak diklaim lebih cepat |
| Perubahan cepat / respons lama | Pengguna harus menunggu | Pilihan terbaru dipertahankan, penulisan berurutan |

Kondisi pembanding: Chrome DevTools MCP, halaman profil, 1440×980, Slow 3G, tanpa pelambatan CPU. Pengamat mencatat perubahan atribut sejak klik dan requestAnimationFrame berikutnya; tidak mengubah UI atau permintaan. Ini mengukur respons pilihan. Animasi lebar bilah samping tetap 180 ms. Hasil rinci ada pada [PERFORMANCE_VERIFICATION.json](PERFORMANCE_VERIFICATION.json); tidak menetapkan SLA produksi atau mengesahkan target daftar pengguna yang masih berupa usulan.

## Percobaan dan keputusan

| Perubahan | Bukti | Keputusan |
|---|---|---|
| UI langsung, antrean berurutan dan kontrol tetap aktif | Pilihan terlihat sebelum POST dimulai; lima interaksi dalam 7,2–13,5 ms ke bingkai berikutnya; pilihan Plum bertahan sesudah respons lama | Dipertahankan |
| Muat ulang parsial ui | Respons berkurang 50,38%, data navigasi/aksen tetap utuh | Dipertahankan untuk mengurangi data; bukan klaim percepatan jaringan |
| Tembolok/indeks/konfigurasi server baru | Tidak ada bukti yang membenarkannya pada masalah ini | Tidak diterapkan |

## Bukti fungsi dan batas

Enam tes Node memeriksa pembaruan sebelum jaringan, penggabungan masukan, satu permintaan berjalan, respons lama, rollback/coba lagi, sinkronisasi server dan pembatalan akun. Sepuluh tes PHP kerangka / 145 asersi lulus, termasuk respons parsial tanpa profil/auth/Ziggy berulang serta uji validasi dan kepemilikan yang telah ada. TypeScript, build klien/SSR dan Pint lulus. Pengujian bagian lain yang tidak berubah dipertahankan dari bukti sebelumnya.

Browser membuktikan tiga atribut dapat diubah ketika jaringan lambat, menu tetap terbuka, fokus radio bertahan, tanpa toast/progress. Pemutusan jaringan sengaja dilakukan: pilihan Ruby dipulihkan ke Plum yang telah tersimpan, pesan Coba lagi muncul tanpa modal galat mentah, lalu pengulangan saat online berhasil. Berpindah profil ke dasbor saat penyimpanan tidak mengembalikan halaman atau pilihan lama. Muat ulang akhir memberi SSR aktif dan light/grey/tidak terlipat, sama dengan pilihan awal yang dipulihkan melalui UI. Konsol akhir bersih; galat jaringan simulasi dicatat sebagai hasil yang diharapkan.

Kesalahan pemeriksaan yang diperbaiki: tes HTTP parsial awal mendapat 409 karena belum mengirim versi aset Inertia; tes kini mengirim versi aktual, tanpa melemahkan pemeriksaan versi aplikasi. Pint merapikan impor pengujian serta skrip pemeriksaan data. Tidak mengubah pengaman server atau data bisnis agar tes lulus.

Penyimpanan latar belakang tetap memerlukan konfirmasi server; penutupan peramban sebelum konfirmasi bukan bukti pilihan telah tersimpan. Sesi SSR NusaCore pada 13715 dimulai ulang sesudah build dan metadata pemiliknya diperbarui. Proyek lain, kunci, log kritis dan skema tidak berubah. Pada saat bukti kinerja dibuat TASK-005 belum dikomit/dikirim; kemudian pengguna mengizinkan dan TASK-005 dikirim melalui 49f0a7d sebelum TASK-006.
