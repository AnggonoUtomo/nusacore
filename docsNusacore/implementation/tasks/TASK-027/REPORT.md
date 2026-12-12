# REPORT — Penerimaan terpadu akhir NusaCore

Task ID: TASK-027
Vertical Slice: VS-016
Status: COMPLETE
Tanggal: 13 Desember 2026 (Asia/Jakarta).

Penerimaan lokal Web+API selesai. Laporan ini menutup bagian akhir VS-016 yang masih PARTIAL pada TASK-021, setelah lima cakupan API TASK-022–026 dikomit/dikirim 5d94c8a sesuai urutan instruksi pengguna. Status lama dipertahankan sebagai bukti historis, bukan tugas yang belum dikerjakan. [PLAN](PLAN.md), [APPROVAL](APPROVAL.md), [bukti](EVIDENCE.md), [gerbang](GATES.md), [tinjauan](REVIEW.md).

Pemetaan: BR-005/010/019/027/029/030/044/060/064/065/066/067/069/070/073/074/075/100/104/105/113/114/115/126/127/128/129/130, NFR-001/002/003/008/010/012/013/014/015/016/018/019/020/023/024/027/028; CT-007/008/009/010/013/014/022/024/027 dan ADR-018/019/020/023/028. Matriks tetap 130 BR/28 NFR dengan pemilik, kasus dan laporan; tidak mengklaim 158 tes baru.

Perubahan: tambahkan IntegratedAcceptanceTest dengan 5 skenario lintas antarmuka; koreksi empat asersi batas API pada dua kasus AccessControlTest/ModuleHealthTest yang tidak lagi cocok sesudah A08. Tambahkan bukti/gerbang/serah terima dan selaraskan dokumentasi aktif. Tidak mengubah kode produk, UI, dependensi/lock, migrasi, endpoint atau kemampuan token.

Perintah pengujian dan hasil aktual: PHPUnit IntegratedAcceptanceTest 5 kasus/188 asersi lulus pada eksekusi pertama; dua kasus batas lama direproduksi gagal 404 vs 401, dikoreksi sesuai kontrak menjadi 401/405 lalu lulus 2 kasus/41 asersi. Total 7 kasus berbeda/229 asersi. Pint empat berkas lulus. about JSON menampilkan 1.0.0/1.0.2/skema 13; doctor 12 sehat/2 peringatan/0 kritis. Perintah, artefak dan batas lengkap pada EVIDENCE.md. Tidak ada perubahan produk yang memerlukan build/seluruh suite ulang.

Gerbang penerimaan G01–G09: seluruhnya PASS untuk fondasi lokal sesuai GATES.md; G01 arsitektur dan paket terlarang, G02 skema/data/pemulihan tersimpan, G03 izin/token/impersonasi, G04 integrasi dan diagnostik, G05 bukti UI dipertahankan, G06 build/SSR/hidrasi yang cocok, G07 audit dua jalur/dua aktor/privasi, G08 persetujuan/validator/kompatibilitas/serah terima, G09 OpenAPI 20 operasi serta 401/403/422/429 dan batas lintas token. Tidak menutupi peringatan produksi untuk meluluskan gerbang lokal.

Pemakaian ulang bukti: 307 berkas sumber lama tidak berubah dari base Web; 134 sidik akhir API cocok pada awal penerimaan. 22 kasus baru/5 regresi API, OpenAPI/cache rute, tipe/build/browser token pada TASK-026 serta UI/SSR/media/otorisasi/pemulihan pada tugas terdahulu tetap digunakan. Dua asersi historis yang terbukti tidak sesuai ditangani terarah; bukti lain tidak diulang.

Pelestarian: data sebelum/sesudah identik pada jumlah utama; enam sidik konfigurasi/akun-kredensial/preferensi/notifikasi/log lama true. Testing kosong pada sembilan tabel, token runtime 0. Tetap 13 migrasi/15 pengguna/4 peran/29 izin/15 pengaturan/73 audit/134 Log Masuk/26 notifikasi/1 media/1 sesi lama selesai. Tidak reset, rotasi, seed penuh, retensi apply atau menghapus log/media. Doctor membuktikan SSR dan worker sehat; tidak perlu menghentikan/memulai ulang proses atau menyentuh 13714.

Batas: COMPLETE berarti fondasi lokal diterima, bukan tag/rilis atau produksi siap. Penjadwal OS, HTTPS/keamanan produksi, pengelola layanan, cadangan luar server/pemulihan server tujuan dan peningkatan server PostgreSQL tetap pekerjaan penerapan. Target p95/data besar yang masih usulan serta 2FA/passkeys tidak menjadi fitur diterima melalui instruksi ini. Versi fondasi/cetak biru/skema tetap; tidak memalsukan status diagnostik.

Pemulihan: perubahan tugas ini terbatas pengujian/dokumentasi terhadap 5d94c8a dan dapat dipulihkan selektif tanpa rollback DB. Simpan seluruh keluaran gagal/lulus. Jangan memulihkan cadangan ke sumber atau mengubah data untuk kembali ke keadaan pengujian.

Status pengiriman: commit API 5d94c8aaac93eddcf5594007cdae385012541425 sudah berada di origin/main, diverifikasi sebelum TASK-027. Pengguna kemudian secara tegas mengizinkan pengiriman TASK-027 melalui instruksi “commit/push dulu bro”. Hasil penerimaan disertakan pada commit penutupan ke origin/main; keberhasilan push dan kesamaan HEAD diperiksa melalui Git sesudah commit.
