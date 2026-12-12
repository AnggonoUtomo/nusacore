# PLAN — Struktur halaman System dan database per modul

Task ID: TASK-029
Vertical Slice: VS-016
Status: DISETUJUI MELALUI INSTRUKSI PENGGUNA, 13 Desember 2026.

Pemetaan: BR-001/005/105/106/107/108/109/110/126/127/129/130, NFR-017/018/019/021/022/027/028, CT-023/027 dan ADR-019/021/028. Satu perubahan struktural lanjutan fondasi; kontrak bisnis, URL, otorisasi dan bentuk UI tetap.

Instruksi nyata pengguna: kelompokkan halaman dalam namespace System; tempatkan migrasi/seeder pada database masing-masing modul, misalnya Modules/System/AccessControl/database. Pelaksanaan langsung diizinkan instruksi tersebut, tanpa meminta ulang persetujuan.

Halaman resources/js/Pages yang ada dipindah ke resources/js/Pages/System dengan subfolder/namanya tetap. Perbarui nama komponen Inertia seluruh controller/penanganan error, impor relatif/rujukan frontend, pengujian komponen dan dokumentasi aktif. Komponen/layout/hook bersama tetap pada lapisan bersama. Tidak mendesain ulang UI.

Tiga belas migrasi dipindah utuh dengan nama/timestamp dan hash isi tetap: tabel pengguna ke UserManagement; token ke Identity; izin ke AccessControl; pengaturan ke GlobalSettings; impersonasi ke Impersonation; indeks login ke LoginLog; baseline log gabungan dan indeks audit ke AuditLog. Migrasi historis gabungan tidak dipecah agar ledger lama dan urutan lintas tabel tetap. Cache/jobs ke app/Core/database/migrations, shell/notifikasi ke Core/ApplicationShell/database/migrations, media ke Core/Media/database/migrations, tampilan tabel ke Core/Tables/database/migrations. Peta eksplisit dicatat sebelum pemindahan.

Seeder domain memakai namespace modul Database\Seeders dengan folder database/seeders huruf kecil; Composer PSR-4 memetakan prefix yang tepat supaya tetap bekerja di OS peka kapital. Activity berada pada AuditLog, ModuleHealth pada ModuleRegistry (seed gabungan lama tidak dipecah). Shell/Table pada Core pemilik. DatabaseSeeder koordinator dipindah ke app/Core/database/seeders; namespace Database\Seeders dipertahankan hanya untuk titik masuk Laravel standar db:seed/setup. Tidak ada file migrasi/seeder tersisa dalam database global. Factory tidak termasuk permintaan dan tetap pada lokasi semula.

Pendaftaran jalur migrasi dilakukan terpusat oleh fondasi, termasuk modul yang fiturnya dinonaktifkan, agar skema terpasang tidak menghilang dari migrate:status. Diagnostik kompatibilitas dan fixture terkait menggunakan discovery sama. Composer hanya dump-autoload tanpa update paket/lock, skrip/plugin nonaktif. Tidak ada skema/DDL/nama migrasi/versi fondasi baru.

Verifikasi: regresi terarah discovery/seed idempoten/halaman System, tes relevan yang berubah, TypeScript dan satu build klien+SSR karena jalur frontend berubah. Buktikan migrate:status sumber tanpa migrasi; jalankan migrasi/seed nyata hanya pada DB baru terisolasi nusacore_task029_20261213 dengan role sendiri. Bandingkan 13 nama/hash migrasi dan sidik tabel sumber sebelum/sesudah; jangan migrate:fresh/reset/seed penuh pada sumber. Browser terhubung memeriksa login/hidrasi serta halaman terlindungi pada salinan uji, bukan mendesain ulang UI; sumber rujukan visual tetap dapat diperiksa tanpa perubahan. Layanan uji memakai HTTP18729/SSR13729, periksa pemilik sebelum mulai/henti. Bundle/SSR sumber disegarkan hanya proses pemilik absolut sumber 13715 setelah build; jangan sentuh13714 atau proses proyek lain. Catat batas runtime dan setiap perubahan Web bersamaan.

Risiko: impor relatif/komponen Inertia putus, autoload peka kapital, discovery skema kurang/duplikat, namespace seeder lama tertinggal, rollback diarahkan ke DB salah. Nama migrasi wajib tetap; tidak menjalankan rollback/reset sumber. Pemulihan melalui peta perpindahan dan diff Git selektif, tidak menimpa pekerjaan lain. Simpan hasil lulus yang masih sesuai, tidak menjalankan suite lama berulang sebagai ritual.

Artefak: halaman, controller, penyedia fondasi, helper discovery migrasi, pemeriksa kompatibilitas, composer.json/autoload, migrasi/seeder pindahan dan import test, pengujian struktur/integrasi, A09 penegasan lokasi dokumentasi, panduan struktur, STATUS/NEXT_TASK/SESSION_HANDOFF/TASK_INDEX serta laporan tugas. Commit/push menunggu instruksi pengiriman baru.
