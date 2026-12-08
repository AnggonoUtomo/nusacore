# REPORT — Fondasi NusaCore

Status: COMPLETE
Task ID: TASK-003
Vertical Slice: VS-001
Tanggal: 9 Desember 2026 (Asia/Jakarta).

Fondasi VS-001 selesai untuk pengembangan lokal sesuai PLAN. Ini bukan penerapan produksi dan bukan implementasi login/CRUD modul berikutnya. Akun admin nyata belum dibuat; layanan penjadwal rutin belum dipasang pada sistem operasi.

ID kebutuhan dan CT yang dikerjakan: BR-001/002/003/004/005/008/010/011/106/107/108/109/110/126; NFR-003/004/005/008/009/010/017/018/019/021/022/028. CT-023 diimplementasikan, metadata CT-027 dipertahankan; CT-008 baru landasan peran, bukan sinkronisasi izin lengkap atau UI VS-010. ADR dan kontrak yang dibekukan tidak diubah.

Berkas yang diubah dan migrasi: Inertia Laravel 3.8.0, Ziggy 2.7.0, Sanctum 4.5.0, Spatie Permission 8.6.0 ditambahkan; Laravel tetap 13.45.0. React/React DOM 19.3.1, Inertia React/Vite 3.11.0, TypeScript 7.0.2, Vite 8.4.2 dan Tailwind 4.3.5 terkunci dalam package-lock.json. Tidak memasang starter kit, Wayfinder, Boost, atau Docker. Skrip/pengaya pemasangan dinonaktifkan; package:discover dijalankan tersendiri setelah pemeriksaan. Model pengguna menjadi milik UserManagement; model peran/izin menjadi milik AccessControl. Manifest dan penyedia modul eksplisit membentuk kerangka awal; penemuan registri lengkap tetap VS-015. Pengendali halaman awal hanya mengembalikan respons Inertia; tidak menggunakan REST internal.

Migrasi users/sessions yang belum pernah diterapkan disesuaikan sebelum migrasi pertama. users.id, sesi pengguna, roles/permissions dan seluruh pivot Spatie memakai ULID; pemilik token memakai ULID dengan alias polimorfis user. ID internal token Sanctum tetap bilangan bulat sesuai pustaka. users memiliki status aktif, penghapusan sementara, avatar_path/last_login_at dan atribut rahasia tersembunyi. Role awal super-admin diisi idempoten tanpa akun/kata sandi bawaan.

PostgreSQL lokal 14.5 diperiksa hanya-baca sebelum mutasi: nusacore dan nusacore_testing belum ada. Keduanya dibuat sebagai basis data baru milik tugas. Pada nusacore_testing, migrasi → rollback → migrasi ulang masing-masing keluar 0; tidak memakai migrate:fresh. Lima berkas migrasi diterapkan pada nusacore. Basis data lokal akhirnya berisi 0 pengguna dan 1 peran awal; akun pengujian berada dalam transaksi yang dipulihkan. Lihat DATABASE_CREATION.json.

Perintah pengujian dan hasil aktual: php artisan test --compact lulus 14/14 dengan 62 asersi, hasil terakhir 3929 ms; composer validate --strict dan check-platform-reqs lulus; composer audit menghasilkan advisories=[]/abandoned=[]; npm audit melaporkan 0 kerentanan. npm run typecheck dan npm run build lulus, menghasilkan bundel klien dan SSR. Pint --test --dirty serta git diff --check lulus. check-plan lulus sebelum implementasi; hasil pemeriksaan dokumentasi dan check-report dicatat pada EVIDENCE.md.

Bukti pemeriksaan visual UI/UX: halaman awal berbahasa Indonesia, rute bernama home melalui Ziggy. Chrome terisolasi memeriksa desktop 1360×900, seluler 390×844, serta seluler gelap. Ketiganya tanpa luapan horizontal, tanpa kesalahan/peringatan konsol; tombol Kenali NusaCore membuka konten dan atribut aria-expanded berubah. Tangkapan halaman-desktop.png, halaman-seluler.png, dan halaman-seluler-gelap.png diperiksa. UI ini halaman fondasi, bukan kerangka antarmuka/15 komponen VS-003–008.

Bukti pengujian awal SSR: HTML HTTP 200 memuat h1 sebelum JavaScript dan data-server-rendered=true. Interaksi React setelah hidrasi lulus. SSR sengaja dihentikan pada layanan khusus NusaCore 127.0.0.1:13715: halaman tetap 200 dan Chrome membuktikan perenderan klien serta interaksi berfungsi tanpa kesalahan. Setelah layanan dijalankan kembali, HTML SSR tersedia lagi. SSR_INITIAL/FALLBACK/RECOVERY.json dan BROWSER_VERIFICATION/BROWSER_FALLBACK.json mencatat hasil. Porta 13714 milik proses lain tidak dihentikan atau dipakai ulang. Gangguan perenderan dicatat melalui pesan aman tanpa props, URL pribadi, atau kesalahan mentah.

Bukti pemasangan awal: nusacore:setup --check memeriksa PHP/ekstensi, kunci, penyimpanan, PostgreSQL, manifest, SSR, serta sinyal penjadwal tanpa mutasi. Integrasi menguji hitungan data dan sidik .env/manifest/composer.lock sebelum/sesudah pemeriksaan dan pembatalan. Mutasi noninteraktif ditolak; produksi ditolak sampai prosedur pemeliharaan/cadangan dipenuhi. Migrasi dan admin meminta konfirmasi terpisah. Pembuatan admin pertama memakai masukan rahasia, validasi dan transaksi; pengulangan tidak menduplikasi atau mengganti hash. Kegagalan migrasi menghentikan tahap admin. Masalah koneksi menghasilkan pesan tetap yang aman, tanpa teks kesalahan mentah. Perintah migrate dipanggil secara senyap agar keluaran pustaka atau kesalahan mentah tidak dibuka.

Penjadwal: satu pemanggilan schedule:run membuktikan heartbeat terjadwal dapat ditulis. Ini tidak membuktikan penjadwal rutin sudah dipasang. --check memberi peringatan bila bukti tidak ada/kedaluwarsa, bukan sehat palsu. Proses SSR berjalan lokal, belum menjadi layanan otomatis saat sistem operasi dimulai.

Bukti kontrak OpenAPI dan pengujian API: tidak ada titik akhir API baru. Sanctum dipasang sebagai landasan relasi token dan diuji pada PostgreSQL; siklus penerbitan/pencabutan HTTP menunggu VS-002. Rute aplikasi tetap hanya GET/HEAD / bernama home. /api/v1/me, /register, dan /sanctum/csrf-cookie memberi 404. Bagian mesin OpenAPI dan 20 operasi yang dibekukan tetap sama dengan acuan.

Bukti pemeriksaan dependensi terlarang: 115 paket PHP diperiksa; Wayfinder/Boost tidak ada pada lock/metadata paket. Nama paket Node juga tidak memuat keduanya. Konflik Composer tetap menolak kedua paket PHP. .env, vendor, node_modules, bundel klien/SSR dan metadata proses tidak masuk Git.

Bukti uji penolakan akses/otorisasi: izin aktif dapat digunakan; pengguna nonaktif dan terhapus ditolak Gate walaupun memiliki izin. Peran, izin langsung dan token terhubung pada pengguna ULID; hash/kuki pengingat tidak muncul dalam serialisasi. Pemasangan noninteraktif/produksi serta pembatalan menolak mutasi sesuai kondisinya. Belum mengklaim alur login, Policy CRUD, kemampuan token per titik akhir, atau perlindungan admin terakhir yang menjadi tanggung jawab VS berikutnya.

Gerbang penerimaan G01–G09: G01 lulus untuk batas fondasi/larangan paket/rute Web; G02 lulus migrasi baru, rollback, ULID/pivot/token dan pengisi peran berulang; G03 lulus batas fondasi berupa Gate akun nonaktif/terhapus, perlindungan CLI dan ketiadaan registrasi; G04 lulus CT-023 termasuk kegagalan/pengulangan; G05 lulus halaman awal desktop/seluler/gelap dan interaksi; G06 lulus HTML SSR/hidrasi, perenderan klien saat gangguan dan pemulihan; G07 lulus penyamaran keluaran fondasi dan log SSR aman, audit bisnis dua aktor belum berlaku karena VS-013/014 belum dikerjakan; G08 rencana/persetujuan, laporan, bukti, kompatibilitas dan serah terima tersedia; G09 lulus batas eksposur tanpa API baru dan relasi Sanctum, alur HTTP token tetap VS-002. Penerimaan ini hanya untuk kebutuhan VS-001, bukan klaim seluruh gerbang modul masa depan sudah diimplementasikan.

Kegagalan dan penyimpangan: uji awal perintah gagal karena belum tersedia, lalu lulus setelah implementasi. Pembantu bootstrap_path yang tidak tersedia diperbaiki menjadi app()->bootstrapPath. Operator caret batas versi hilang ketika melewati composer.bat/PowerShell pada simulasi; manifest kemudian ditulis langsung dengan batas versi yang benar sebelum pemasangan aktual. Alat Chrome MCP macet saat tangkapan/navigasi; pemeriksaan diselesaikan melalui CDP pada Chrome lokal dengan profil sementara terisolasi. Tidak mengubah peramban/profil pengguna. Pada Windows, penghentian SSR dapat menutup koneksi sebelum respons lengkap sehingga perintah pustaka melaporkan gagal; keadaan layanan diverifikasi langsung dan pemulihan dibuktikan, tanpa menyunting vendor. Tidak ada kegagalan aplikasi tersisa pada pemeriksaan akhir.

Prosedur pemulihan: commit a0f6a009a2c5084e3d4106fa13a5c6e872bb0bb6 menyimpan fondasi sebelumnya. Pulihkan berkas secara selektif setelah meninjau perubahan, jangan reset --hard atau menghapus perubahan pengguna. Rollback telah diuji hanya pada basis data pengujian baru yang belum berisi akun nyata; jangan menjalankan rollback basis data operasional setelah akun dibuat tanpa cadangan/prosedur terpisah. Pemulihan SSR menggunakan bundel yang dibangun dan proses pada porta khusus NusaCore. Tugas ini tidak menghapus basis data atau data proyek lain, tidak menerapkan ke produksi, dan tidak membuktikan pemulihan cadangan produksi.

Pembaruan STATUS/NEXT_TASK/TASK_INDEX/HANDOFF: diperbarui di docsNusacore. TASK-002 sudah dikomit/dikirim melalui a0f6a00; TASK-003 selesai lokal. Berikutnya kandidat TASK-004 / VS-002 — Identitas, belum diimplementasikan. Keputusan kinerja/jalur token/cadangan yang tertunda tetap dipertahankan.

Status dan izin commit/push: izin pengguna digunakan terlebih dahulu untuk mengirim TASK-002; origin/main dikonfirmasi a0f6a009a2c5084e3d4106fa13a5c6e872bb0bb6. Pengguna kemudian mengizinkan pengiriman TASK-003 melalui pesan “commit/push dulu, kemudian lanjut ke task-004 bro”. Pengiriman dilakukan sebelum TASK-004; hasil aktual dicatat pada serah terima sesudah perintah selesai.

## Pemetaan bukti kebutuhan

| ID | Bukti penerimaan dalam cakupan VS-001 |
|---|---|
| BR-001 | Pemasangan Laravel/Inertia langsung pada Windows, halaman HTTP 200 dan build lulus |
| BR-002 | SSR_INITIAL.json dan Chrome membuktikan HTML SSR serta interaksi setelah hidrasi |
| BR-003 | DATABASE_CREATION.json: migrasi, rollback dan migrasi ulang PostgreSQL lulus |
| BR-004 | Ziggy home pada props Inertia dan tautan yang dirender server/klien |
| BR-005 | Pemeriksaan 115 paket PHP dan nama paket Node; paket terlarang tidak ada |
| BR-008 | Pengisi peran berulang dan masukan admin manusiawi diuji tanpa duplikasi; contoh modul masa depan belum dibuat |
| BR-010 | Aksi admin di lapisan aplikasi dan pengendali tipis; penggunaan bersama Web/API belum berlaku tanpa API |
| BR-011 | /register 404; tidak ada formulir atau rute registrasi |
| BR-106 | Pengujian --check membandingkan hitungan data dan sidik berkas |
| BR-107 | SETUP_CHECK.txt memuat PHP/Node/ekstensi, PostgreSQL, kunci, penyimpanan, SSR dan penjadwal |
| BR-108 | Dua konfirmasi terpisah dan penolakan mutasi tanpa interaksi |
| BR-109 | Uji admin sekali, pengulangan CLI dan hash tidak berubah |
| BR-110 | Uji pembatalan/kegagalan migrasi dan keluaran tahap aman |
| BR-126 | Manifest mesin versi tetap dan diperiksa tanpa perubahan |
| NFR-003 | Atribut rahasia tersembunyi, token di-hash, kesalahan koneksi disamarkan, log SSR tetap |
| NFR-004 | Uji PostgreSQL roles/permissions, seluruh pivot dan tokenable pengguna ULID |
| NFR-005 | Pengisi peran idempoten tanpa penghapusan; sinkronisasi izin penuh tetap VS-010 |
| NFR-008 | Chrome: SSR dan hidrasi tanpa kesalahan konsol |
| NFR-009 | Build SSR dan HTML awal berjalan tanpa akses API peramban pada perenderan |
| NFR-010 | Penghentian/pemulihan layanan serta cadangan perenderan klien diuji dan didokumentasikan |
| NFR-017 | Seluruh pengembangan/pengujian langsung pada Windows/Laragon |
| NFR-018 | Konflik Composer, lock dan impor tidak memakai paket terlarang |
| NFR-019 | PLAN, rekaman instruksi nyata, REPORT dan serah terima tersedia |
| NFR-021 | --check/cancel tanpa mutasi dan konfirmasi sebelum perubahan |
| NFR-022 | Pengulangan dan kegagalan migrasi diuji; keluaran aman dan dapat dilanjutkan |
| NFR-028 | COMPATIBILITY_MATRIX ditautkan dengan hasil instalasi/pengujian aktual |
