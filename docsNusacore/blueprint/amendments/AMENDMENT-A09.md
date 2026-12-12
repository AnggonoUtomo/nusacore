# Amendemen A09 — Lokasi halaman System dan database modul

Status: disetujui melalui instruksi langsung pengguna 13 Desember 2026; implementasi TASK-029/VS-016.

Pengguna meminta halaman UI dikelompokkan di dalam Pages dengan namespace System serta migrasi/seeder berada dalam database modul masing-masing. Penegasan lokasi ini menggantikan penulisan generik direktori Database pada struktur cetak biru, tanpa mengubah batas domain, skema atau kontrak bisnis/API.

1. Halaman fondasi memakai resources/js/Pages/System, dengan nama komponen Inertia berawalan System/. Layout/komponen/hook bersama tetap pada lapisan bersama. URL publik tidak berubah.
2. Data domain ditempatkan pada app/Modules/System/<Modul>/database/migrations dan database/seeders. Bagian bersama berada di app/Core/database atau database bagian Core pemilik. Namespace PHP seeder modul tetap berformat App\Modules\System\<Modul>\Database\Seeders dengan pemetaan Composer eksplisit untuk kapitalisasi path database/seeders.
3. Nama/timestamp/isi 13 migrasi terpasang tidak berubah. Migrasi historis yang membentuk lebih dari satu tabel tidak dipecah; peta pemilik mencatat pengecualiannya. Penemuan migrasi fondasi tetap meliputi modul nonaktif agar ledger lama terbaca.
4. DatabaseSeeder standar Laravel menjadi koordinator di app/Core/database/seeders. Namespace Database\Seeders dipertahankan untuk titik masuk standar, sedangkan seeder domain memakai namespace pemilik. Tidak ada file migrasi/seeder tertinggal di database global; factory di luar cakupan ini.
5. Setup, db:seed, migrate:status, diagnostik dan pengujian memakai lokasi baru. Tidak menjalankan migrasi/reset/seed sumber untuk menerima perubahan struktur. Pembuktian skema baru memakai PostgreSQL kosong terisolasi.

Pemetaan tetap BR-001/005/105/106/107/108/109/110/126/127/129/130, NFR-017/018/019/021/022/027/028 dan CT-023/027. Panduan: [struktur modul](../../implementation/MODULE_STRUCTURE.md). Persetujuan/rencana/bukti mengikuti [TASK-029](../../implementation/tasks/TASK-029/PLAN.md).
