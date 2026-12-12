# PLAN — Konsolidasi base Web

## Penutupan yang disetujui 12 Desember 2026

Instruksi “ok, lanjut penutupan, lalu commit/push dulu” mengizinkan penutupan Web dan pengiriman hasil TASK-021. Tinjau perubahan akhir pada kompatibilitas/adaptor audit/paket; cocokkan sumber dengan bukti yang sudah lulus. Jika proses SSR13715/worker database-table-exports tidak aktif, mulai ulang secara tersembunyi hanya setelah identitas jalur dan ketiadaan proses/port bentrok dipastikan. Periksa kesehatan, HTML SSR dan hidrasi satu halaman yang sudah ada, tanpa build atau penerimaan visual menyeluruh ulang. Jangan sentuh13714 atau layanan proyek lain.

Perbarui REPORT/REVIEW/EVIDENCE, STATUS/NEXT_TASK/SESSION_HANDOFF/TASK_INDEX dan dokumen konsolidasi yang masih memuat keadaan lama. Catat Web selesai dan VS keseluruhan PARTIAL sesuai A07. Jalankan check-report apa adanya; penolakan status PARTIAL dicatat dan tidak diatasi dengan mengganti status/validator. Periksa sidik data, tautan, rahasia, diff dan daftar berkas yang dikirim; commit/push ke origin/main tanpa force setelah tinjauan selesai. Verifikasi HEAD remote sama dengan lokal dan worktree bersih. Pengujian hanya diulang bila ada perubahan perilaku atau temuan yang membatalkan bukti lama. Tidak ada migrasi, API baru, reset data atau penerapan produksi.

Status: DISETUJUI untuk cakupan berikut
Task ID: TASK-021
Vertical Slice: VS-016

12 Desember 2026 (Asia/Jakarta). Dasar: TASK-020 sudah dikirim 511b92d; pengguna menginstruksikan “ok, sedikit lagi. langsung eksekusi task selanjutnya bro”.

## Pemetaan kebutuhan dan bukti yang direncanakan

| Kebutuhan | Kontrak/ADR | Pelaksanaan dan bukti |
|---|---|---|
| BR-005, NFR-018 | ADR-018, CT-027 | Pemeriksaan paket terlarang pada lock dan paket terpasang, pengujian negatif |
| BR-008 | VS-001/016 | Pertahankan bukti pengisi idempoten; tidak menjalankan seed runtime |
| BR-010, NFR-020 | ADR-023 | Audit lapisan aplikasi bersama; Web tidak memakai REST internal |
| BR-105, NFR-010/017 | ADR-002/019/020 | Panduan proses SSR/antrean/penjadwal pada Windows dan Linux, rujuk bukti SSR terbaru dan pemulihan yang masih relevan |
| BR-126 | CT-027, ADR-028 | Manifest versi dan skema sesuai baseline kode/migrasi, tanpa migrasi data |
| BR-127 | CT-027 | about CLI teks/JSON valid dan gagal aman tanpa mutasi |
| BR-128 | CT-027 | doctor menolak manifest/versi/dependensi/skema tidak cocok; tidak memperbaiki otomatis |
| BR-129/130, NFR-027/028 | CT-027, ADR-006/028 | Perbarui kompatibilitas, changelog, upgrade manual dan kebijakan rilis berdasarkan bukti |
| NFR-003/016/019 | G07/G08 | Bukti rahasia disaring, cadangan privat dan pemulihan DB terpisah milik tugas, matriks 130 BR/28 NFR dan daftar gerbang |

## Berkas dan batas

app/Core/Application/Queries/CheckCompatibility.php dan ApplicationVersion.php, app/Core/Console/Commands/AboutCommand.php, FoundationServiceProvider.php, DoctorCommand.php, nusacore.json; pengujian CompatibilityTest.php. Dokumen README/INDEX/COMPATIBILITY_MATRIX/CHANGELOG/UPGRADE/RELEASE_POLICY, panduan pengoperasian dan keterlacakan implementasi, status/serah terima serta bukti TASK-021. Jalur Web/API dan UI tidak ditambah. API tetap ditunda A07. Tidak mengubah kemampuan token, kontrak beku atau paket tanpa cakupan yang sah.

Tidak ada migrasi. Versi skema dipetakan ke baseline 13 migrasi fondasi yang sudah ada; identitas versi fondasi 1.0.0 dan cetak biru 1.0.2 tetap, belum menerbitkan rilis. Pemulihan perubahan memakai pemilihan perubahan sebelum commit; tidak reset keras.

## Data dan operasional

Baca/sidik konfigurasi, akun, log dan media sebelum/sesudah. Cadangan PostgreSQL dan media privat di storage/app/private; pemulihan hanya pada DB unik berawalan nusacore_task021_restore_ yang dibuat tugas ini, bukan nusacore atau nusacore_testing. Cocokkan tabel/data dan berkas media pada hasil pemulihan. Hapus hanya DB uji milik tugas setelah bukti verifikasi; jangan menghapus arsip privat. Tidak mengubah identitas/akun, merotasi kunci/kredensial, menjalankan seed penuh, retensi apply, pemasangan penjadwal OS atau penerapan produksi. Bukti kesehatan cadangan tidak dipalsukan; jika dicatat, hanya sesudah pemulihan benar-benar lulus dan cakupan DB/media dijelaskan.

## Verifikasi terbatas

Gunakan bukti lulus TASK-020 yang sumbernya cocok; jangan ulang suite/build/tipe/browser tanpa perubahan relevan. Uji merah satu kasus about hilang, lalu kasus about teks/JSON, manifest tidak sah, versi/skema salah, dependensi hilang/tidak cocok/terlarang, migrasi tertunda dan doctor exit gagal. Jalankan Pint hanya PHP terdampak. Bandingkan keadaan runtime dan uji cadangan/pemulihan baru. Tidak memerlukan build UI jika sumber frontend tetap.

## Risiko dan temuan konsolidasi

VS keseluruhan tetap PARTIAL selama lima cakupan API dan penerimaan terpadu ditunda. HTTP/debug lokal bukan bukti kesiapan produksi; belum ada target beban yang disetujui. Audit menemukan Spatie Activitylog yang tercantum dalam blueprint belum terpasang: menunggu keputusan cakupan melalui pertanyaan pengguna; jangan menganggap penyimpangan ini lulus atau memasang paket sebelum keputusan. Pekerjaan independen tetap dilanjutkan.

Persetujuan manusia: APPROVAL.md merekam instruksi nyata pengguna. Commit/push hasil TASK-021 tidak otomatis diizinkan.

Penyesuaian pelaksanaan CT-027: registrasi doctor dipindahkan dari SystemHealthServiceProvider ke FoundationServiceProvider agar diagnosis CLI tetap terdaftar ketika UI modul kesehatan nonaktif. Nama/kontrak CLI tidak berubah.

## Pelaksanaan koreksi Spatie Activitylog yang sudah disetujui

Status: DISETUJUI pengguna melalui instruksi lanjutan pada APPROVAL.md. Temuan pilihan pustaka pada blueprint ditutup dalam TASK-021, bukan task baru. BR-065/066/067/069/073/074/075 dan NFR-003/015/019/020, CT-013/027, ADR-012/023/028.

Pasang versi stabil terkunci spatie/laravel-activitylog 5.1.7 dengan skrip/pengaya Composer dinonaktifkan; pertahankan versi dependensi lama. Persyaratan PHP root disesuaikan ^8.4 sesuai paket dan lingkungan 8.4.16, tanpa mengganti executable PHP. Tinjau rencana Composer dahulu; hanya paket yang diperlukan. Tidak menjalankan vendor migration, membuat activity_log kedua atau memigrasi log lama. Model/aksi penyimpanan khusus paket memetakan ke audit_logs; pencatat modul memakai satu adaptor lapisan aplikasi. Log tetap sinkron pada transaksi yang sama; buffering dinonaktifkan. Pembersih generik paket ditutup agar tidak dapat melewati retensi log kritis. Model audit tetap tidak dapat disunting/dihapus langsung. Tidak mencatat data tambahan dari request/autentikasi secara otomatis.

Berkas tambahan: composer.json/lock, config/activitylog.php, adaptor RecordAudit dan model/aksi khusus di modul AuditLog; sembilan jalur tulis audit pada Identity/AccessControl/UserManagement/GlobalSettings/ApplicationShell/Impersonation/retensi. Jalur baca/tabel/Policy/UI tetap. Uji merah adapter/paket, lalu ULID/pemetaan dua aktor/field aman, transaksi rollback saat audit gagal, penolakan update/delete/cleanup generik, dan kasus representatif seluruh jalur tulis yang berubah. Audit/validate/platform Composer diperlukan karena lock berubah. Tanpa pengulangan build/SSR/browser/pemulihan DB/media yang sumbernya tetap. Bandingkan sidik data/runtime dan perbarui dokumen/penutupan Web; VS keseluruhan tetap PARTIAL hanya karena API/penerimaan terpadu.

## Pembaruan keamanan yang disetujui setelah audit lock

Pengguna menyetujui kandidat Laravel13.46.0 yang menutup keenam advisori pada LARAVEL_SECURITY_REVIEW.md. Ubah hanya paket laravel/framework dalam lock; akar ^13.17 tetap memungkinkan versi itu. Tinjau rencana Composer, pertahankan versi lain dan Activitylog5.1.7. Tidak ada migrasi/endpoint/kemampuan baru. Tinjau diff vendor13.45→13.46 untuk batas terdampak. Uji negatif operator dua argumen, prefix proxy/aset, pemformatan wildcard dan same-origin redirect pada instalasi baru, satu regresi login/sesi dan satu integrasi audit/kompatibilitas; native audit harus bersih. Bukti21 regresi audit lama dipertahankan jika diff vendor tidak mengubah jalur penyimpanannya. Perbarui worker milik NusaCore sesudah paket berubah agar memuat autoload/helper baru; periksa executable/argumen absolut dan jangan menyentuh proses lain.

## Panduan kerja setelah interupsi Codex

Instruksi pengguna berikutnya pada APPROVAL.md mengizinkan panduan kelanjutan proyek. Pemetaan: tata kelola G08 dan pelestarian bukti NFR-019; tidak mengubah BR/CT/ADR atau kontrak produk. Tambahkan `agent/workflow/CODEX_CONTINUITY.md` dan tautkan dari AGENTS, INDEX serta WORKFLOW. Catat konteks pemeliharaan yang sah, batas lingkungan dan izin, pembacaan konteks seperlunya, penggunaan bukti lulus, serta prosedur pencatatan/pelaporan jika layanan menolak konten. Hubungkan catatan insiden TASK-021 dengan panduan tersebut.

Tidak ada perubahan aplikasi, dependensi, migrasi atau data. Bukan mekanisme untuk melewati pembatasan layanan; penyebab persis kejadian sebelumnya tetap tidak diketahui. Verifikasi cukup struktur rencana, tautan lokal baru, selisih dokumentasi dan kecocokan sidik sumber terhadap bukti Laravel yang sudah lulus. Tidak mengulang pengujian aplikasi/build/browser. Hasil dicatat pada EVIDENCE.md; status keseluruhan VS tetap mengikuti A07.
