# PLAN — Kesiapan penggunaan ulang templat NusaCore

Task ID: TASK-028
Vertical Slice: VS-016
Status: RENCANA DITETAPKAN; penyesuaian referensi diizinkan pengguna 13 Desember 2026.

Dasar: pengguna menegaskan basecore dipakai berulang untuk banyak aplikasi dengan baseline Laragon, kemudian meminta “jadikan TASk-028 untuk mengarahkan ke kesiapan penggunaan ulang template” serta “rename AGENTS.md menjadi AGENTS_NusaCore.md”. AGENTS.md akan disediakan pengguna untuk penyesuaian proyek; AGENTS_NusaCore.md menjadi dukungan referensi dokumentasi.

Pemetaan: BR-001/005/105/106/107/108/109/110/126/127/129/130, NFR-017/018/019/021/022/027/028, CT-023/027 dan ADR-019/021/028. VS-001–016 tetap COMPLETE atas penerimaan fondasi; tugas lanjutan ini menyiapkan penggunaan templat dan tidak membuka kembali bukti fungsi yang masih cocok.

Hasil TASK-028 yang dituju:
1. Acuan versi/prasyarat baseline Laragon, panduan membuat aplikasi turunan dan batas bukti kompatibilitas.
2. Referensi NusaCore terpisah dari AGENTS.md proyek. Ganti nama penunjuk akar dan panduan lengkap docsNusacore menjadi AGENTS_NusaCore.md, perbarui rujukan aktif/pemeriksa dokumentasi, pertahankan aturan dan riwayat.
3. Panduan identitas aplikasi/URL/domain, DB, kunci/kredensial privat, sesi/cache, penyimpanan, port SSR dan pekerja terpisah, dengan paket mengikuti lock.
4. Bukti pemasangan baru dan fungsi dasar pada target lokal terisolasi tanpa memakai/mereset data NusaCore. Tidak memerlukan pengguna memilih server/domain produksi.

Cakupan pelaksanaan instruksi saat ini: tetapkan rencana TASK-028 dan selesaikan perubahan nama serta rujukannya. Jangan membuat AGENTS.md pengganti milik proyek; pengguna akan mengisinya. Catat tahap panduan/pemasangan yang belum dikerjakan sebagai sisa TASK-028. Persetujuan rename/perencanaan tidak dicatat sebagai bukti instalasi baru atau izin mengubah data/layanan runtime.

Berkas terdampak tahap referensi: AGENTS.md→AGENTS_NusaCore.md pada akar dan docsNusacore; docsNusacore/INDEX.md, README.md, UPGRADE.md, blueprint/MASTER_BLUEPRINT.md, agent/workflow/WORKFLOW.md, implementation/STATUS/NEXT_TASK/SESSION_HANDOFF/TASK_INDEX dan tasks/TASK-001/verify_documentation.py. Rujukan Markdown aktif ke nama lama diganti; isi rencana/laporan historis dan manifest sidik lama tetap mencatat nama yang berlaku pada waktunya. BASELINE yang sudah diperiksa tetap digunakan, tanpa inventaris ulang sebagai ritual.

Migrasi/dependensi: tidak ada. Tidak mengubah kode produk, UI, API, kontrak bisnis, .env, APP_KEY, basis data atau proses server. Tidak menggunakan paket terlarang. Tidak commit/push tanpa instruksi pengiriman tersendiri.

Risiko: rujukan putus, pemeriksa mengharuskan nama lama, atau referensi salah dianggap instruksi otomatis proyek. Periksa ketiadaan kedua AGENTS.md lama, keberadaan kedua pengganti, pelestarian isi panduan dan rujukan validator. Perbarui makna dokumen sebagai referensi; AGENTS.md proyek diprioritaskan sesuai cakupannya. Jangan menyalin rahasia atau data runtime ke proyek turunan.

Verifikasi tahap ini: Git diff/spasi, pemeriksa dokumentasi yang sudah ada dengan acuan berkas baru, pemeriksaan tautan serta peta perubahan nama. Tidak menjalankan ulang suite PHP, build, browser, doctor atau pemulihan karena perubahan ini hanya dokumentasi/acuan validator. Sebelum pembuktian instalasi nanti, tulis batas target lokal dan perintah yang diperlukan pada rencana tugas ini; pakai hanya target baru terisolasi dan otorisasi yang sesuai.

Pemulihan: pulihkan nama/rujukan secara selektif dari peta rename jika diperlukan, tanpa menimpa AGENTS.md proyek yang mungkin sudah dibuat pengguna. Tidak menghapus data atau direktori secara rekursif. Simpan checkpoint/kemajuan serta sisa pekerjaan dengan jelas; jangan menyatakan seluruh kesiapan templat teruji hanya dari keberhasilan rename.

## Kelanjutan penyelesaian disetujui — 13 Desember 2026

Instruksi pengguna terbaru mengizinkan penyelesaian panduan dan pembuktian pemasangan baru. Batas awal rename tidak lagi membatasi tahap ini. Fondasi sumber tetap tidak dimigrasi atau diubah datanya.

Target terisolasi: C:/laragon/tmp/nusacore-task028-20261213, dibuat hanya jika belum ada, dari git archive HEAD 9d8df0399d0b826ed4b29a45b6361d8cfddcba68. Tidak menyalin .env, vendor/node_modules, storage runtime, cache bootstrap, bundel atau dump DB sumber. PostgreSQL memakai DB baru nusacore_task028_20261213 dan role baru bernama sama, tanpa hak superuser/createdb/createrole; buat hanya bila keduanya belum ada. Kredensial baru privat, bukan akun/password sumber. APP_KEY dibuat baru. HTTP 127.0.0.1:18728 dan SSR 127.0.0.1:13728 diperiksa kosong; port 13714/13715 dan proses asli tidak dihentikan. Konfigurasi SSR vite.config.js pada salinan menyesuaikan port bundel, selain INERTIA_SSR_URL. Tidak mengubah server/OS/domain global.

Langkah pembuktian: rekam sidik semua tabel sumber/konfigurasi sebelum; ekspor sumber terlacak; composer install --no-scripts --no-plugins dan npm ci --ignore-scripts mengikuti lock; buat .env baru dari contoh dan direktori kosong; package:discover, key:generate, build klien+SSR; jalankan layanan salinan; setup --check; setup interaktif dengan konfirmasi nyata untuk migrasi/admin di DB kosong; ulang setup satu kali untuk membuktikan admin tidak berubah; periksa 13 migrasi/peran/izin/admin; login HTTP dengan CSRF, buka halaman terlindungi, buat/cabut token melalui jalur aplikasi dan baca API; periksa SSR lewat HTML dan browser terisolasi, worker/penjadwal salinan serta doctor. Catat peringatan yang memang belum dibuktikan, tanpa membuat bukti cadangan palsu. Hentikan hanya proses milik tugas; pertahankan direktori/DB/role uji privat untuk peninjauan, tanpa drop/reset rekursif. Cocokkan sidik sumber sesudah.

Artefak tambahan: implementation/TEMPLATE_REUSE.md, panduan README/INDEX/baseline, bukti instalasi terstruktur, laporan/checkpoint/status/serah terima dan manifest sumber tugas. Tidak mengulang suite aplikasi lama; build dan penerimaan baru diperlukan karena lingkungan salinan belum pernah dibuktikan. Paket/lock dan kode produk sumber tidak diubah. Commit/push hasil baru mengikuti instruksi pengiriman berikutnya; izin pengiriman sebelumnya sudah digunakan.

### Koreksi penghambat pemasangan yang ditemukan

Pemasangan bersih benar-benar mereproduksi MissingAppKeyException saat package:discover: IdentityServiceProvider membuka guard Web secara dini hanya untuk mengatur durasi remember 14 hari, padahal APP_KEY masih kosong. Perbaikan terbatas diperlukan untuk menyelesaikan pemasangan yang diminta: pindahkan nilai durasi ke auth.guards.web.remember yang sudah didukung AuthManager Laravel terpasang, hapus pembukaan guard dini. Tambahkan regresi boot CLI tanpa APP_KEY dan pertahankan durasi 14 hari. Uji merah/hijau serta regresi login/setup yang terdampak; tidak mengubah enkripsi/syarat login/kunci workspace atau skema. Salinan instalasi memakai dua berkas koreksi ini di atas revisi asal; catat hash patch dan jangan mengklaim revisi asal sendiri telah lolos pemasangan bersih.
