# TASK-028 — Penggunaan ulang templat selesai

Task ID: TASK-028
Vertical Slice: VS-016
Status: COMPLETE
Requested Scope Status: COMPLETE
Tanggal: 13 Desember 2026 (Asia/Jakarta).

Pemetaan: BR-001/005/105/106/107/108/109/110/126/127/129/130, NFR-017/018/019/021/022/027/028, CT-023/027 dan ADR-019/021/028. Arah/rename sebelumnya dikirim 9d8df03. Instruksi berikutnya meminta penyelesaian panduan dan pemasangan baru; [PLAN](PLAN.md) serta [APPROVAL](APPROVAL.md) diperbarui sebelum pelaksanaan.

## Hasil yang dapat digunakan

[Panduan penggunaan ulang](../../TEMPLATE_REUSE.md) mencakup kode bersih, prasyarat/lock, DB/role/kunci/kredensial baru, identitas/domain, sesi/cache/storage, port bundel SSR dan URL Laravel, worker/penjadwal, setup/admin pertama, penerimaan Web/API serta referensi agen. Server/OS/domain mengikuti turunan, tanpa mewajibkan satu host produksi atau Docker.

Target: C:/laragon/tmp/nusacore-task028-20261213, DB/role nusacore_task028_20261213, HTTP 18728, SSR 13728. Ekspor Git 9d8df0399d0b826ed4b29a45b6361d8cfddcba68 tidak membawa .env/dependensi/storage runtime/bundel/database sumber. Role khusus bukan superuser dan tidak dapat membaca pengguna sumber. APP_KEY/kredensial/kuki/storage terpisah. [Ekspor](INSTALLATION_EXPORT.json), [database](INSTALLATION_DATABASE.json), [setup](INSTALLATION_SETUP.json).

## Penghambat pemasangan diperbaiki

Pemasangan bersih mereproduksi MissingAppKeyException sebelum package:discover/key:generate. IdentityServiceProvider membuka guard Web hanya untuk menetapkan durasi remember, sehingga sesi terenkripsi dibuka sebelum kunci tersedia. Durasi dipindahkan ke auth.guards.web.remember yang didukung AuthManager Laravel terpasang; pembukaan guard dini dihapus. Enkripsi/syarat login tetap. Regresi baru membuktikan CLI boot tanpa APP_KEY/koneksi DB; regresi lama memastikan kuki 14 hari dan penolakan akun nonaktif/terhapus.

Revisi asal saja tidak dinyatakan lulus instalasi. Salinan yang diterima memakai revisi asal ditambah dua berkas koreksi yang identik dengan sumber kerja. [Patch](INSTALLATION_PATCH.diff), [hash sumber](INSTALLATION_SOURCE.json). vite.config.js salinan disesuaikan ke 13728 sebelum build; port sumber tetap.

## Bukti aktual

Perintah pengujian dan hasil aktual: composer install --no-scripts --no-plugins --no-interaction exit 0/144 paket, npm ci --ignore-scripts --no-audit --fund=false exit 0/124 paket; kedua lock tetap. Composer memberi peringatan timeout metadata jaringan tetapi instalasi/autoload selesai; tidak mengklaim audit advisori baru. package:discover/key:generate dan npm run build klien+SSR berhasil setelah koreksi. setup --check lulus tanpa perubahan DB. Setup interaktif memasang 13 migrasi, satu super-admin/29 izin dan satu admin baru. Pengulangan mempertahankan seluruh tabel/admin/hash kata sandi. PHPUnit terarah lulus 6 kasus/21 asersi setelah satu regresi merah; Pint tiga berkas lulus. [Merah](BOOTSTRAP_RED.txt), [hijau](BOOTSTRAP_GREEN.txt), [setup](INSTALLATION_SETUP.json).

[18 pemeriksaan HTTP](INSTALLATION_HTTP.json) lulus: login/dasbor SSR, CSRF login, delapan halaman sistem/token, API tamu 401, token diterbitkan lewat Web, identitas Bearer/tiga API baca, pengguna dibuat API lalu dibaca ulang API/Web, pencabutan 204/pemakaian berikutnya 401, logout/dasbor kembali ke login. Total akhir dua pengguna, tanpa token aktif. [Browser terisolasi](INSTALLATION_BROWSER.json): React terhidrasi pada 500×637, tanpa luapan horizontal, enam permintaan dokumen/aset 200 dan tanpa galat/peringatan konsol. Rahasia tidak disertakan dalam bukti.

Worker database/table-exports menghasilkan heartbeat alami setelah dijalankan terus. --once pada antrean kosong sebelumnya tidak menghasilkan heartbeat dan tidak diklaim sehat. schedule:run memberi sinyal penjadwal; inertia:check-ssr lulus. [Doctor](INSTALLATION_DOCTOR.json): 12 sehat/2 peringatan/0 kritis. Peringatan cadangan dan HTTP lokal dipertahankan. Tidak menyalin bukti pemulihan sumber atau mengklaim penjadwal OS terpasang.

Pemeriksa dokumentasi/PLAN/REPORT/spasi diselesaikan pada bukti penutupan. Suite/typecheck/browser seluruh fondasi tidak diulang: hanya boot/login/setup terdampak dan instalasi baru yang belum mempunyai bukti. Kesalahan helper awal (opsi tar Python 3.10, normalisasi path/metode probe, serta format JSON Inertia 3) diperbaiki sebelum klaim lulus; tidak mengubah produk untuk menyesuaikan helper.

## Pelestarian dan penutupan

[Pemeriksaan sumber](SOURCE_PRESERVATION.json): 20 dari 23 tabel identik, seluruh 73 audit sebelumnya tetap utuh, .env tetap. Tiga tabel berbeda karena perubahan Web bersamaan: audit settings.updated pada 02:27:58 +07 untuk ui.table.page_size_default/ui.table.page_size_options, serta preferensi UI. Audit menjadi 74. HTTP instalasi hanya menuju 127.0.0.1:18728; role salinan tidak dapat membaca pengguna sumber. Perubahan bersamaan dipertahankan, tidak dikembalikan. Tidak mengklaim sidik seluruh DB identik.

[Penghentian layanan](INSTALLATION_CLEANUP.json): pemilik command line absolut diperiksa sebelum hanya proses target dihentikan; 18728/13728 tertutup, SSR sumber 13715 tetap PID8812. Direktori/DB/role uji dipertahankan privat untuk peninjauan; tidak melakukan drop/reset/migrasi sumber/seed demo/rotasi kunci sumber. Helper/log mentah/kredensial privat tidak menjadi artefak Git.

Gerbang penerimaan G01–G09: G01 koreksi boot terbatas, arsitektur/larangan paket tetap; G02 migrasi hanya DB kosong terisolasi, batas perubahan Web sumber bersamaan dicatat; G03 admin/CSRF/Bearer/pencabutan/durasi kuki terbukti; G04 setup/pengulangan dan persistensi API-Web lulus; G05 browser login nyata lulus, UI lain memakai bukti terdahulu; G06 build/health SSR/HTML server/hidrasi lulus; G07 audit instalasi tersedia dan audit lama utuh; G08 persetujuan/rencana/panduan/bukti/serah terima lengkap, check-report pada penutupan; G09 kontrak 20 operasi tetap, API salinan diterima terarah.

Pemulihan: kembalikan dua berkas koreksi boot selektif melalui Git bila diperlukan; penghambat instalasi akan kembali. Referensi agen mengikuti peta rename sebelumnya; jangan menimpa AGENTS.md proyek. Pembersihan DB/direktori uji mengikuti cakupan terpisah yang memeriksa pemilik/target; tidak ada penghapusan rekursif pada tugas ini.

Status akhir: TASK-028 COMPLETE lokal; fondasi dan kesiapan penggunaan ulang yang diminta selesai pada lingkungan referensi. Tidak mengklaim seluruh OS/versi/produksi telah diuji. Pengguna mengizinkan commit/push penyelesaian TASK-028 melalui instruksi 13 Desember 2026. Hasil yang sudah diperiksa disertakan dalam commit ini; keberhasilan push diperiksa melalui Git sesudah commit.
