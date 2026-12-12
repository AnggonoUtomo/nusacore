# REPORT — Konsolidasi base Web

## Pembaruan laporan — 12 Desember 2026

Pembaruan Laravel 13.46.0 selesai dan integrasi Spatie Activitylog 5.1.7 sudah tersedia. Lihat [laporan pembaruan](LARAVEL_UPDATE_REPORT.md), [pelestarian data](LARAVEL_PRESERVATION.json) dan [pemulihan Codex](CODEX_RECOVERY.md). Hanya Laravel berubah versi pada pemulihan ini. Tujuh kasus framework dan enam regresi aplikasi memiliki bukti lulus kumulatif; audit bawaan Composer tanpa advisori dan manifest/platform lulus. Tidak ada migrasi, perubahan API/frontend atau pengiriman. Status keseluruhan VS tetap PARTIAL; laporan awal di bawah merupakan rekaman tahap sebelum integrasi audit dan pembaruan Laravel, sehingga pernyataan menunggu persetujuan serta lock tidak berubah sudah digantikan catatan ini.

---

Task ID: TASK-021
Vertical Slice: VS-016
Status: PARTIAL

12 Desember 2026 (Asia/Jakarta). Pengguna mengizinkan pelaksanaan satu tugas setelah TASK-020 yang sudah dikirim 511b92d. Hasil konsolidasi kompatibilitas, operasional, latihan cadangan/pemulihan dan indeks bukti selesai lokal. Penutupan base Web masih menunggu keputusan cakupan koreksi Spatie Activitylog yang ditemukan pada audit. G09/penerimaan terpadu tetap ditunda A07. Tidak memulai task lain atau mengirim hasil ini.

ID kebutuhan dan CT yang dikerjakan: BR-005/008/010/105/126/127/128/129/130; NFR-003/010/016/017/018/019/020/027/028; CT-027, ADR-002/006/018/019/020/023/028. [PLAN](PLAN.md), [persetujuan](APPROVAL.md). Matriks implementasi memetakan seluruh 130 BR dan 28 NFR satu per satu; rujukan bukan klaim seluruh kasus diuji ulang.

Berkas yang diubah dan migrasi: ApplicationVersion/CheckCompatibility/AboutCommand baru, registrasi fondasi dan DoctorCommand/provider SystemHealth diperbarui. Manifest skema 1→13 sesuai baseline migrasi yang sudah ada. Dokumen README/INDEX/kompatibilitas/upgrade/rilis/changelog/runbook/keterlacakan dan panduan konsolidasi/operasional dimutakhirkan. Tidak ada migrasi baru, dependensi/lock atau sumber frontend yang berubah.

Perintah pengujian dan hasil aktual: php vendor/phpunit/phpunit/phpunit tests/Feature/CompatibilityTest.php melalui filter terdampak: 7 kasus fitur unik baru lulus kumulatif, 1 kasus awal gagal karena about belum ada lalu dikoreksi. Satu regresi ModuleHealthTest::test_health_is_read_only_permission_checked_on_partial_and_doctor_shares_checks lulus 18 asersi; diulang hanya sesudah registrasi provider berubah. Tinjauan paket transitif/dev/metadata dan batas Node menyebabkan pengulangan 5 kasus lalu 1 kasus yang memang terpengaruh. Pint hanya 10 PHP terdampak, lulus setelah 7 koreksi format. Bukti mentah tetap tersedia pada [EVIDENCE](EVIDENCE.md).

Bukti kompatibilitas nyata: about mengembalikan NusaCore/1.0.0/1.0.2/13. doctor akhir 12 sehat/2 peringatan/0 kritis; lima pemeriksaan kompatibilitas lulus. Peringatan penjadwal dan keamanan lokal dipertahankan. Pemeriksaan ketidakcocokan tidak menginstal/memperbaiki/memigrasikan otomatis; bukan audit advisori keamanan terkini. Pemeriksaan npm mencakup paket langsung/lock dan engine Vite, bukan resolver semua dependensi transitif.

Bukti cadangan/pemulihan: snapshot DB lokal dipulihkan ke DB unik milik tugas; 23 tabel sama jumlah dan SHA-256 isi, dua berkas media dan satu referensi cocok. DB sementara dibersihkan sesudah verifikasi; tidak menggunakan DB pengujian atau menimpa sumber. Arsip DB dipertahankan terenkripsi, roundtrip benar, dump plaintext buatan tugas dihapus. Bukti kesehatan ditulis setelah hasil nyata lulus. Bukti bukan penerapan cadangan produksi/offsite dan bergantung pada APP_KEY asli yang tetap dijaga.

Bukti pemeriksaan visual UI/UX dan SSR: frontend tidak berubah; sidik 9 berkas frontend/gambar dalam bukti TASK-020 sama dan diff tidak berisi frontend. Bukti tipe/build/SSR/hidrasi/tema/responsivitas TASK-020 dipertahankan, tanpa build/browser ulang. Jalur fallback/pemulihan SSR mempunyai bukti historis TASK-003; halaman terbaru diuji pada TASK-020, tanpa mengklaim restart baru dilakukan pada TASK-021.

Bukti kontrak OpenAPI dan pengujian API: tidak mengubah API yang tersedia. Lima cakupan VS-010/011/012/013/015 tetap ditunda A07; tidak menambah kemampuan token atau mengklaim G09 lulus.

Bukti pemeriksaan dependensi terlarang: manifest/lock/impor tidak memuat paket/pemanggilan terlarang; conflict tetap. Lock tidak berubah, tidak menjalankan audit dependensi berulang. Bukti penolakan otorisasi Web parsial dan operasi baca saja dipertahankan lewat regresi doctor/health yang relevan.

Data akhir tetap: 13 migrasi/15 pengguna/4 peran/29 izin/15 pengaturan/73 audit/132 Log Masuk/26 notifikasi/1 media/1 sesi impersonasi lama selesai; token/view/jobs/failed kosong, testing kosong. Sidik .env, akun/kredensial, preferensi, notifikasi dan kedua log lama semuanya sama. Tidak reset, rotasi, seed penuh, retensi apply atau penghapusan data/media operasional. SSR13715 dan worker tidak dihentikan/dimulakan ulang; port13714 tidak disentuh.

Kegagalan dan penyimpangan belum disetujui: blueprint menyebut Spatie Activitylog tetapi paket belum dipasang dan audit masih ditulis melalui layanan internal. Hal ini ditemukan pada konsolidasi dan sudah ditanyakan ke pengguna; jangan menganggap keberhasilan fungsional menutup pilihan pustaka. G01 penutupan Web belum dapat dinyatakan tuntas. PostgreSQL14.5 merupakan baseline lokal lama; dokumentasi resmi versi14 menandainya tidak didukung, sehingga kesiapan produksi perlu peningkatan terpisah. Target p95/data besar masih usulan dan tidak diuji tanpa persetujuan.

Prosedur pemulihan perubahan/pemulihan: pulihkan perubahan kode/dokumen selektif terhadap 511b92d, tanpa reset keras atau mengubah data. Tidak perlu rollback DB karena tidak ada migrasi baru. Latihan pemulihan dan pengamanan arsip memiliki helper/bukti terikat TASK-021; jangan menjalankannya sebagai alat produksi generik.

Gerbang penerimaan G01–G09: G01 kompatibilitas/paket terlarang lulus, tetapi kesesuaian pustaka audit masih terbuka; G02 data tidak dimigrasi/direset dan pemulihan DB/media lokal lulus; G03 otorisasi Web/parsial relevan lulus, hak tidak diperluas; G04 CLI valid/gagal aman/tanpa mutasi lulus; G05 frontend tetap dengan bukti mutakhir TASK-020; G06 bukti SSR/hidrasi yang tidak terdampak dipertahankan; G07 keluaran aman dan log/data lama terjaga, pilihan pustaka audit belum ditutup; G08 rencana/persetujuan/bukti/dokumen tersedia, check-report tetap menolak PARTIAL; G09 ditunda A07 dan penerimaan Web+API belum selesai.

Pembaruan STATUS/NEXT_TASK/TASK_INDEX/HANDOFF: mencatat TASK-021 sebagai aktif/PARTIAL, pertahankan bukti lulus, lanjutkan hanya koreksi yang disetujui; jangan mulai API atau task lain.

Status dan izin commit/push: hasil TASK-021 belum dikomit/dikirim; instruksi pelaksanaan tugas tidak otomatis mengizinkan pengiriman.
