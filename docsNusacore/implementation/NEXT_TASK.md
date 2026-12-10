# NEXT_TASK — Tugas Berikutnya

Catatan terbaru 10 Desember 2026: TASK-012 telah dikirim melalui **6ac04b1** sesuai instruksi “commit push lalu lanjut task berikutnya.” TASK-013/VS-009 kini diizinkan untuk direncanakan dan dikerjakan sampai selesai; tidak perlu meminta izin kelanjutan yang sama lagi. Rekaman belum dikirim/belum disetujui pada tahap sebelumnya di bawah merupakan keadaan historis.


**Kandidat: TASK-013 / VS-009 — Manajemen Pengguna. Belum dimulai/disetujui.**

VS-001 sampai VS-008 selesai untuk pengembangan lokal. TASK-012 memiliki empat panduan bergambar serta linimasa aktivitas akun yang nyata/berizin; tidak ada sisa implementasi. Baca [STATUS](STATUS.md), [serah terima](SESSION_HANDOFF.md), [laporan TASK-012](tasks/TASK-012/REPORT.md), [panduan dan aktivitas](GUIDES_AND_ACTIVITY.md), [otorisasi UI](UI_AUTHORIZATION.md), [tabel](TABLES.md), [komponen](UI_COMPONENTS.md), [privasi](SESSION_PRIVACY.md), [Fortify](AUTHENTICATION.md) dan [media](CORE_MEDIA.md).

TASK-009/010/011 sudah dikirim melalui 10c8ae5/e69c8e9, catatan pengiriman terakhir 3086be8. TASK-012 belum dikomit/dikirim; instruksi pengguna mengizinkan tugas ini, tanpa pengiriman otomatis atau VS-009 sekaligus. Jika pengguna meminta pengiriman, catat izin dan kirim hasil dengan bukti yang masih berlaku, jangan mengulang tes sebagai ritual.

Untuk TASK-013, siapkan PLAN/APPROVAL/check-plan setelah izin sesuai cakupan. Petakan CRUD/restore pengguna, avatar melalui Core/Media, data/kolom server berizin, hasil massal/sorotan, audit dua aktor, API yang memang terdaftar dan seeder aman. Perlindungan akun super-admin aktif terakhir/status/soft delete, surel unik termasuk yang terhapus dan larangan penugasan peran lewat pengisian atribut massal harus dijaga. Jangan sekaligus membuka pengelolaan peran VS-010 atau impersonasi VS-014.

Pertahankan linimasa: Gate system.audit.view, cakupan actor_id OR effective_actor_id akun, maksimum sepuluh/jenis kejadian dan representasi daftar izin. Jangan mengirim JSON mentah/rahasia/context/old_values. Aktivitas organisasi penuh/API/retensi audit tetap VS-013. Seeder izin audit dipanggil DatabaseSeeder; ActivityDemoSeeder hanya local/testing, telah diverifikasi dua kali dan tidak perlu diulang. Izin audit lokal kini enam total; tidak ada audit palsu.

Panduan memakai komponen Inertia sebagai kunci, langkah sesuai izin dan pintasan dari registri. Aset public/guides hanya tangkapan demo tanpa rahasia; jangan mengganti dengan data produksi. Pemicu mengambang/palet/? serta Escape/fokus tetap. NusaActivityTimeline mempunyai keadaan kosong/tanpa akses/memuat/gagal/coba lagi; reload parsial tidak membuang data saat jaringan putus. Bukti dua aktor pada testing bukan klaim sesi impersonasi aktif tersedia.

Auth Inertia::always, NusaPermissionGuard permission/anyOf/allOf, kontrol tabel/ekspor/tampilan milik akun dan registri perintah tetap. Palet menjalankan perintah setelah jebakan fokus dilepas; N hanya pada konteks berizin, / pencarian notifikasi, G→D beranda. E/G→U menunggu tindakan nyata. Jangan mengambil Ctrl+N/E, masukan/editor/dialog/menu atau komposisi. Preferensi tetap langsung dengan antrean 150 ms/satu PATCH only ui tanpa progress/toast. Sebelas nama aksen Inggris tetap pengecualian A03.

Jangan reset DB/APP_KEY/kredensial/log, migrate:fresh atau rotasi demo ulang. Fortify fitur tambahan masih belum aktif, Sanctum kemampuan DAN izin dan empat API Identity tetap. Ekspor besar memakai database/table-exports; metadata pekerja/SSR di storage/app/private harus diverifikasi terhadap proses/command line/waktu sesudah interupsi. SSR 13715; jangan sentuh 13714. Layanan OS/penjadwal/pembersihan produksi belum otomatis.

Snapshot TASK-012: sembilan migrasi/user 1/peran 2/izin 6/notifikasi 26, view/token/media/jobs/failed_jobs 0, audit 22/login 106, light/default/tidak terlipat; testing kosong. Data/preferensi/baca dapat berubah oleh pengguna, jangan dipaksa kembali ke snapshot. Bukti baru lima PHP/54 asersi + lima regresi/34, tiga Node, browser awal enam + penutup 22 dan capture akhir lima; kegagalan helper disimpan dan tidak dianggap exit 0. Pertahankan hasil lulus yang sumber/lingkungannya tidak berubah. Semua dokumen/bukti baru di docsNusacore; target p95/TLS/cadangan/produksi belum dibuktikan.
