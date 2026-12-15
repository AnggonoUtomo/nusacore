# TASK-035 — Panduan integrasi proyek turunan selesai

15 Desember 2026. **COMPLETE lokal; belum dikomit/push.** Pengguna meminta commit/push dahulu, kemudian panduan integrasi. TASK-034 dikirim sebagai **2d69a8722cfbf5141bc781c3a7c19c9587cb5d66**; hash HEAD dan origin/main diperiksa identik dan worktree bersih sebelum TASK-035. [Rencana dan instruksi](PLAN.md).

[PROJECT_INTEGRATION](../../PROJECT_INTEGRATION.md) menghubungkan pemasangan fondasi ke pengembangan satu alur bisnis: identitas/remote Git, isolasi konfigurasi, admin/email/operasi, struktur modul dan halaman, manifest/provider/rute, izin/peran, migrasi/seeder/nomor skema, komponen/layanan bersama, API, penerimaan dan pembaruan dari fondasi. Tidak memilih satu server/OS/domain untuk seluruh aplikasi.

Tersedia [lembar integrasi proyek](../../templates/PROJECT_BRIEF.template.md) dengan hasil awal NOT_TESTED serta [templat AGENTS.md proyek](../../templates/AGENTS_PROJECT.template.md). Tidak membuat AGENTS.md aktif pada NusaCore. README/indeks menunjuk panduan baru; panduan instalasi, autentikasi, struktur, operasi, kompatibilitas dan peningkatan diselaraskan ke skema 15 serta fitur email/password terbaru. Laporan dan bukti historis tetap dipertahankan.

## Keputusan yang dijelaskan dari sumber

- Discovery hanya membaca dua tingkat kelompok/modul. Manifest mengenalkan provider; provider memuat rute, sedangkan daftar rute manifest memvalidasi lokasi. Seeder tetap memerlukan pemetaan PSR-4 dan koordinator setup.
- Sidebar hanya merender Ruang kerja/Sistem/Akun; ikon, status aktif turunan, palet, tabel dan kemampuan token memiliki titik perluasan tersendiri. Manifest tidak membuat seluruh integrasi itu otomatis.
- Sinkronisasi izin bersifat aditif dan menyegarkan super-system. Izin baru bagi super-admin memerlukan seeder kode yang ditinjau; kedua peran cadangan tidak disunting melalui editor peran biasa.
- CheckCompatibility membandingkan total berkas migrasi dengan ApplicationVersion::SCHEMA dan ledger. Migrasi bisnis menambah total skema turunan; manifest dan konstanta disesuaikan bersama perubahan skema yang nyata. Backup lama tetap memerlukan kode/skema asal yang cocok.
- API eksternal ditentukan per kebutuhan proyek; registrasi kemampuan token, Policy dan kontrak tetap eksplisit. Tidak memperluas hak token lama atau menduplikasi auth fondasi.

## Verifikasi dan batas

Contoh PHP manifest lolos pemeriksaan sintaks dan ModuleCatalog::validate yang sebenarnya: 11 modul fondasi + satu definisi contoh menghasilkan 12 definisi sah. Kelas contoh hanya stub dalam memori; tidak mem-boot provider, mengakses DB atau memasang modul bisnis. Contoh menunjukkan format/batas integrasi, bukan aplikasi Katalog yang sudah berfungsi.

Validator dokumentasi memeriksa ID/kontrak yang dipertahankan, encoding dan seluruh tautan lokal. git diff --check lulus. Cakupan Git diperiksa hanya README.md/docsNusacore, kode aplikasi/lockfile/config tidak berubah. [Ringkasan bukti](VERIFICATION.json) dan [snapshot dokumen](SOURCE.json).

Tidak menjalankan ulang suite PHP/build/browser TASK-034 karena kode, bundel dan lingkungan terkait tidak diubah. Tidak membuat repo/DB/aplikasi tujuan, memilih domain/server, mengubah akun/konfigurasi runtime atau melakukan deploy/restore. Seluruh hasil penerimaan pada lembar proyek tetap NOT_TESTED sampai proyek nyata dipilih dan diuji. Bukti fondasi yang tersimpan tetap referensi, bukan bukti runtime aplikasi baru.

Cakupan dokumentasi selesai. Langkah pemakaian selanjutnya: isi lembar proyek, buat instalasi terpisah mengikuti panduan, lalu implementasikan dan terima modul bisnis pertama yang ditentukan pengguna. Pengiriman TASK-035 mengikuti instruksi pengguna berikutnya; instruksi commit/push terlebih dahulu sudah dipenuhi untuk TASK-034.

Pengiriman TASK-035 kemudian disetujui langsung pengguna: “commit /push dulu bro.” Hasil dokumentasi disertakan dalam commit penutupan ini. Status lokal/belum dikirim dan hash SOURCE.json di atas adalah snapshot sebelum pengiriman; push diperiksa melalui Git sesudah commit. Blueprint proyek turunan akan disediakan pengguna, belum dipasang atau dinilai pada tugas ini.
