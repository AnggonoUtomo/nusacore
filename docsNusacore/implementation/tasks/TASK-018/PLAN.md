# PLAN — Log Audit Web

Task ID: TASK-018
Vertical Slice: VS-013
Status: APPROVED khusus Web sesuai instruksi kelanjutan pengguna dan A07.
Versi: 1, 12 Desember 2026 (Asia/Jakarta).

Instruksi nyata “ok, commit /push dulu. kemudian lanjut ke step berikutnya” mengizinkan pengiriman penutupan TASK-017 lalu satu VS Web berikutnya, Log Audit. TASK-017 dikirim b243595. Tidak memperluas API, token, impersonasi aktif atau VS lain. Status keseluruhan VS tetap PARTIAL berdasarkan A07. Persetujuan yang dicatat berasal dari pengguna, bukan keputusan agen sendiri.

Pemetaan: BR-065–069/071/073–076/084/088–095; NFR-001–009/011/013/015/018–020; CT-013/017/020; ADR-001–004/012/014–019/021/023; A02/A03/A07. BR-070 dan G09 ditunda. Kontrak CT-013 membatasi aktor/tanggal/modul/kejadian/subjek, urutan dan ukuran halaman; audit tidak dapat diedit. Mockup Audit Log diperiksa langsung melalui Chrome DevTools: tiga ringkasan, tabel waktu/aktor/kejadian/modul/subjek, pencarian/penyaring/ekspor, tombol Lihat perubahan membuka dialog. Ikuti pola dialog ini; jangan membuat formulir mutasi catatan.

## Hasil dan berkas

Modul AuditLog diperluas dengan model baca, Policy, kueri/representasi aman, pengendali Web/rute GET /system/audit-logs. Detail diambil melalui GET yang sama dengan parameter detail ULID, hanya satu catatan berizin, ditampilkan dalam dialog terkendali. Inertia langsung, Ziggy, komponen tabel/palet/panduan bersama. Pengendali tipis. Tiga statistik 30 hari tidak dipengaruhi penyaring: aktivitas, perubahan data, tindakan sensitif. Tabel system.audit_logs: waktu WIB, aktor asli/efektif, kejadian, modul, subjek dan tindakan detail. Penyaring periode (hari ini/7/30/90/180/365 hari, bawaan 30), modul/kejadian/aktor/subjek terdaftar dan dibatasi; pencarian literal hanya metadata aman dan nama aktor, bukan JSON mentah. Rentang kueri wajib terbatas, urutan daftar izin, paginasi/tampilan pribadi mengikuti Core/Tables.

Izin baca system.audit.view tetap; tambah system.audit.export terpisah. Policy memeriksa akun aktif/tidak terhapus/modul-dependensi; ekspor juga penanda audit_logs.export. Tidak menambah izin sensitif umum yang memungkinkan pembacaan JSON mentah. Representasi memakai daftar izin modul/kejadian/subjek dan perubahan bertipe yang aman; rahasia, token/kata sandi, identitas bebas tak dikenal, konteks/request mentah tidak dikirim. Data lama/tidak dikenal tetap dapat ditinjau sebagai catatan tanpa rincian, tanpa menulis ulang log. Aktor kosong/terhapus aman; dua aktor dan referensi sesi impersonasi ditampilkan tanpa memulai sesi. Linimasa akun sendiri tetap dibatasi cakupan lamanya.

CSV melalui TableExports memakai kueri/kolom yang sama, waktu UTC, dua aktor, izin terpisah; batas 10.000 baris/15 MiB, antrean di atas 500, penyimpanan privat/pelindung formula/izin pekerja-unduh tetap. Integrasi manifest/provider/ShellState/UiAuthorization/TableRegistry/TableExports/WorkspaceGuides, label izin, penanda global dan DatabaseSeeder. Tidak ada dependensi baru atau API. laravel/wayfinder dan laravel/boost dilarang.

## Retensi dan data

Indeks audit yang diwajibkan sudah tersedia; verifikasi skema sebelum menentukan migrasi. Tambah indeks aditif (created_at,id) hanya bila belum tersedia; down/up hanya pada basis data nusacore_testing yang dipilih tegas. Runtime hanya migrasi aditif yang diperlukan setelah bukti, tanpa reset.

CLI nusacore:audit-logs-prune bawaan simulasi. Penghapusan memerlukan --apply dan --confirm=HAPUS_LOG_AUDIT_NONKRITIS, tanpa --dry-run. Retensi logs.audit.retention_days (365). Hanya context.critical JSON false eksplisit pada kejadian operasional terdaftar yang lebih tua dari batas; keamanan/akses/impersonasi serta klasifikasi hilang/asing/null selalu dilindungi walaupun false. Batch maksimal 1.000, kunci dan transaksi, audit kritis hasil pembersihan, rollback bila audit gagal. Penjadwal harian hanya dry-run. Tidak menerapkan penghapusan runtime.

Seeder izin/demo aditif khusus lokal/pengujian, maksimal 12 catatan berpenanda stabil; contoh perubahan aman dan dua aktor berbeda dari akun yang sudah ada, tanpa sesi impersonasi aktif/akun/password baru. Run ulang tidak menimpa log. Beri izin pada super-admin dan pengguna-demo yang sudah sah, tanpa menaikkan peran. Simpan snapshot/digest sebelum dan sesudah; jaga .env, kredensial, media, notifikasi, preferensi dan seluruh log lama. Dilarang reset/seed keseluruhan/rotasi/hapus log runtime. Pemulihan kode/indeks selektif; jangan menghapus catatan untuk membatalkan implementasi.

## Bukti dan batas selesai

Tes merah akses sebelum kode. Tes terarah: tamu/tanpa izin/modul nonaktif/parsial; daftar dan ringkasan, literal/filter/periode/urut/paginasi; detail tersamar/dua aktor/unknown JSON; tampilan pribadi; larangan POST/PATCH/DELETE; ekspor izin/kolom/pekerja-unduh/fitur/formula; retensi kritis/unknown/batas/simulasi/konfirmasi/rollback; seed idempoten. Regresi hanya linimasa akun dan ekspor/otorisasi yang terdampak. Pint berkas PHP berubah, tipe, satu build klien-SSR dan render, browser daftar/detail/dialog-kembali/palet/pintasan/panduan bergambar/CSV/320–1440/gelap/konsol. Bukti lulus sebelumnya tidak diulang kecuali sumber/lingkungan relevan berubah. Tidak menjalankan suite keseluruhan.

SSR hanya 13715; verifikasi pemilik absolut sebelum muat ulang, jangan sentuh 13714. Pekerja table-exports queue:work tersembunyi perlu dimuat ulang terarah setelah perubahan ekspor. REPORT mencatat hasil aktual, check-report apa adanya (PARTIAL akibat A07), perbarui STATUS/NEXT_TASK/SESSION_HANDOFF/TASK_INDEX/panduan. Hasil TASK-018 tidak otomatis dikomit/dikirim.
