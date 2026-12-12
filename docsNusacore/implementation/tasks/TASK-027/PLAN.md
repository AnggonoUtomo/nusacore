# PLAN — Penerimaan terpadu akhir Web dan API

Task ID: TASK-027
Vertical Slice: VS-016
Status: DISETUJUI melalui instruksi pengguna 13 Desember 2026.

Pengguna meminta “commit/push dulu bro dan selesaikan penerimaan terpadu vs-016”. Bagian pertama sudah dipenuhi: TASK-022–026 dikirim ke origin/main melalui 5d94c8aaac93eddcf5594007cdae385012541425; HEAD lokal/remote sama dan worktree bersih. Tugas ini melaksanakan penerimaan terpadu sesudah pengiriman tersebut. Tidak meminta persetujuan ulang atas cakupan yang sudah jelas.

Pemetaan: BR-005/010/019/027/029/030/044/065/066/067/069/073/074/075/105/113/114/115/126/127/128/129/130; NFR-001/002/003/008/010/012/013/014/015/016/018/019/020/023/024/027/028; CT-007/008/009/010/013/014/022/024/027, ADR-018/019/020/023/028 dan G01–G09. Laporan TASK-021 untuk Web dan TASK-022–026 untuk API menjadi dasar; matriks 130 BR/28 NFR mengindeks bukti, bukan130+28 tes baru.

Cakupan: cocokkan bukti dengan sumber akhir; lengkapi paling banyak5 skenario integrasi yang belum dibuktikan (mutasi Web→API dan pencabutan akses, pengaturan Web→API tersaring, mutasi API→audit Web/API, isolasi Bearer dari impersonasi Web, serta batas permintaan lintas operasi/token). Gunakan kernel Laravel dan DB nusacore_testing dengan transaksi, tanpa kredensial/token/data runtime baru. Jika ada temuan nyata, reproduksi dan perbaiki terbatas dalam tugas ini; ulang hanya kasus yang gagal/terdampak. Jangan membuat kegagalan buatan untuk penerimaan perilaku yang sudah tersedia.

Berkas: tests/Feature/IntegratedAcceptanceTest.php bila diperlukan, artefak tugas ini, CONSOLIDATION/STATUS/NEXT_TASK/SESSION_HANDOFF/TASK_INDEX/IMPLEMENTATION_TRACEABILITY serta indeks/riwayat dokumentasi. Kode produk hanya bila temuan integrasi terbukti. Tidak menambah endpoint/kemampuan, dependensi, migrasi atau perubahan antarmuka.

Verifikasi: gunakan kembali22 kasus baru dan 5 regresi API, build/tipe/browser token, OpenAPI/cache rute, audit/otorisasi/SSR/pemulihan Web yang masih sesuai. Bekukan waktu pada fixture batas permintaan agar tidak melintasi menit. Jalankan hanya skenario integrasi baru; pemeriksaan about/doctor satu kali untuk integrasi manifest akhir dan keadaan layanan. Sumber frontend tidak berubah sehingga tidak build/browser ulang sebagai ritual. Layanan tidak dihentikan kecuali ada gangguan nyata, dan pemilik absolut wajib diperiksa. Bandingkan data/konfigurasi sebelum/sesudah; pembacaan DB hanya menghasilkan jumlah/sidik tanpa rahasia.

Risiko: sesi guard tersimpan dapat mengacaukan fixture multi-permintaan; ikuti cookie/guard helper pengujian yang sudah ada. Jangan mengubah sistem produksi untuk membuat doctor sehat; peringatan penjadwal/HTTPS/dukungan PostgreSQL dilaporkan jujur. Cadangan privat tidak dikirim atau dipulihkan ulang ke sumber. Jangan menyentuh port 13714, reset/rotasi/seed penuh, retensi apply atau penghapusan log/media.

Penerimaan: tutup G01–G09 untuk fondasi lokal bila bukti terpadu lulus, seluruh API sesuai matriks, tidak ada temuan penghalang dalam cakupan, data lama cocok, REPORT/check-report dan serah terima selesai. VS-016 COMPLETE adalah penerimaan aplikasi lokal, bukan rilis versi atau produksi siap. Target p95/data besar yang masih usulan, 2FA/passkeys dan penerapan produksi tidak diperluas oleh instruksi ini. Pengiriman hasil penerimaan akhir tidak diasumsikan dari perintah commit/push dulu; catat terpisah dari commit API yang sudah dikirim.

Pemulihan: pengujian dibatalkan melalui transaksi; hapus/pulihkan hanya artefak atau perubahan kode baru secara selektif terhadap 5d94c8a bila diperlukan. Tidak ada rollback skema. Simpan hasil awal/gagal, sumber bukti lulus, batas dan titik lanjut sebelum serah terima.

## Temuan batas historis API

Penelusuran pengujian menemukan dua kasus Web lama pada AccessControlTest dan ModuleHealthTest yang masih mewajibkan404 untuk GET API yang kini sudah diterapkan A08. Ini celah kompatibilitas bukti, bukan alasan mengubah API kembali. Reproduksi hanya kedua kasus; sesuaikan menjadi 401 tanpa Bearer dan405 untuk POST peran yang tidak diekspos, lalu ulang kedua kasus tersebut saja. Perubahan kontrak yang disetujui membatalkan asersi historis ini; bukti lain tetap dipakai.
