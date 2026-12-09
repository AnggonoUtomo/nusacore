# PLAN — Kerangka Antarmuka Bersama

Task ID: TASK-005
Vertical Slice: VS-003
Status: DISETUJUI_PENGGUNA
Versi rencana: 3, 9 Desember 2026 (Asia/Jakarta).

## Dasar dan pemetaan

Pengguna memerintahkan commit/push terlebih dahulu lalu melanjutkan pekerjaan. TASK-004 sudah dikirim melalui 60905e1. NEXT_TASK menetapkan TASK-005 / VS-003 sebagai tugas berikutnya. APPROVAL.md merekam instruksi nyata tersebut. Kerjakan tepat satu VS, tanpa mengambil alih media/CRUD pengguna atau registri penuh.

Pemetaan: BR-008/036/058/076–081/083/095 sesuai bagian kerangka; NFR-001/003/004/005/006/007/008/009/010/017/018/019/028; CT-018 dan CT-021; ADR-001/002/003/004/014/017/018/021/022/023, serta batas media ADR-026. NC-UI-004 NusaPageHeader dan NC-UI-015 NusaAvatar dibuat hanya sesuai pemakaian nyata kerangka; 15 komponen lainnya tetap mengikuti VS masing-masing. A02/A03, WORKSPACE_SPEC, kontrak basis data/komponen dan G01–G09 berlaku.

## Hasil dan berkas

1. Kerangka Application Shell pada Core untuk seluruh halaman terlindungi: bilah samping terang bersih, kepala melekat, bilah navigasi atas dengan tombol lipat, kaca saat digulir, gulir mandiri tanpa bilah terlihat, ikon/petunjuk mengambang melalui portal yang tidak terpotong, penanda halaman aktif, jejak navigasi dan navigasi seluler berbentuk panel dengan fokus terkelola/Escape. Menu hanya untuk rute yang sudah tersedia dan diizinkan. Tidak membuat menu mati untuk modul masa depan.
2. CT-018 menyimpan theme light/dark, sebelas kunci aksen beku dan sidebar_collapsed pada user_preferences. Satu baris ULID per pengguna, FK/keunikan/JSONB sesuai kontrak. Gate pengguna sendiri dan daftar masukan terbatas; perubahan satu atribut tidak menimpa atribut lain. Nilai awal light/default/tidak terlipat. Server menyediakan keadaan awal SSR, Blade dan hidrasi konsisten; peramban tidak membaca localStorage saat render. Menu aksen tetap terbuka sesudah memilih, kemajuan/galat jelas, warna aksi/Sonner/petunjuk mengikuti aksen dan status semantik tetap bermakna.
3. CT-021 memakai tabel notifications struktur Laravel dengan ID ULID, ulidMorphs pemilik dan indeks belum dibaca. Adaptor kanal basis data menghasilkan ID ULID per penerima tanpa mengubah vendor. Daftar ringkas/jumlah serta halaman daftar berpaginasi hanya milik pengguna; tandai satu/semua dibaca idempoten, milik pengguna lain 404. Tidak membuka mutasi/notifikasi REST baru. Data keluaran hanya judul/pesan/kategori/waktu yang disaring, tanpa URL/HTML/kelas internal sembarang.
4. Menu avatar kanan atas menyediakan profil dan keluar. Halaman profil hanya menampilkan identitas akun sendiri; avatar inisial stabil dipakai pada kerangka/profil. Unggah/ganti avatar CT-022/025 memerlukan fondasi media VS-004/009 dan tetap belum dibuat; jangan membuka jalur media alternatif atau URL privat dari avatar_path. Dasbor menampilkan data akun sendiri/token yang diizinkan/notifikasi nyata, tanpa data organisasi yang tidak berhak dilihat atau grafik palsu.
5. Gunakan Tailwind/shadcn/ui dengan primitif Radix, ikon Lucide dan Sonner yang kompatibel React 19/SSR. Pasang paket Node minimum yang dipakai (radix-ui, lucide-react, sonner dan get-nonce untuk integrasi nonce Radix), verifikasi metadata resmi/skrip/versi dan audit; skrip pemasangan tetap nonaktif. Sonner yang menyisipkan gaya tanpa nonce dialihkan melalui adaptor build terbatas ke CSS eksternal paket; berkas vendor tidak diubah dan build gagal bila bentuk sumber tidak cocok. Komponen lokal mengikuti pola shadcn tanpa menjalankan CLI generator atau memasang paket terlarang. Tidak perlu dependensi PHP baru.
6. Pengisi ShellDemoSeeder local/testing memakai akun demo TASK-004 yang sudah ada: preferensi awal dan dua pemberitahuan contoh bermakna, idempoten, tidak mereset pilihan/status dibaca atau membuat akun/admin baru. Pengisi utama tidak memasukkan pemberitahuan palsu pada produksi. Audit/log kritis Identity dipertahankan; perubahan UI/baca notifikasi bukan audit keamanan baru.

Berkas: app/Core/{Application,Infrastructure,Http,Providers}/**, app/Http/Middleware/HandleInertiaRequests.php, integrasi model pengguna bila diperlukan, database/{migrations,seeders}/**, resources/{js,css,views}/**, config/ziggy.php, package.json/lock, tests/** serta docsNusacore/** terkait. Identitas publik/login tetap mempunyai tata letak tamu; halaman terlindungi memakai kerangka bersama. Aset, .env dan log tetap diabaikan Git.

## Migrasi, risiko dan batas

Tambahkan tepat satu migrasi untuk user_preferences dan notifications. Verifikasi nusacore/nusacore_testing dan jumlah sebelum mutasi. Uji migrasi/rollback --step=1/migrasi ulang hanya pada basis data pengujian sebelum data tugas dimasukkan; jangan menyentuh enam migrasi lama, memakai migrate:fresh, menghapus log kritis atau basis data/proyek lain. Terapkan migrasi tambahan lokal tanpa mereset akun demo. Proses SSR hanya milik NusaCore pada 13715; 13714 tidak disentuh. Jika pemulihan lokal memerlukan penghapusan data pilihan/notifikasi yang sudah digunakan, minta izin terpisah.

Pemeriksaan awal purwarupa pada sesi browser terpisah menghasilkan HTTP 401; hasil ini tidak membuktikan akses pada browser pengguna. Instruksi lanjutan pengguna meminta pembandingan melalui browsernya. Periksa koneksi tersebut dan catat batas akses yang nyata; jangan mengklaim kesamaan visual sebelum rujukan terbaca. Dasbor penuh lintas modul, komponen tabel/formulir lengkap, unggah media, profil tulis/API PATCH /me, perubahan izin, registri fitur/modul penuh dan impersonasi tidak termasuk. Pertanyaan kinerja/cadangan tetap tertunda. Commit/push TASK-005 menunggu instruksi pengiriman berikutnya.

## Revisi berdasarkan instruksi pengguna

Pengguna meminta penyelesaian pekerjaan terputus, penyesuaian terhadap purwarupa, penghilangan bilah kemajuan dan toast saat melipat bilah samping/memilih tema/aksen, palet perintah, tombol panduan melayang, serta nama aksen Inggris. Pada revisi 2, kontrol sempat berbagi keadaan sibuk agar permintaan beruntun tidak saling membatalkan. Pendekatan itu digantikan antrean tanpa penguncian pada revisi 3 di bawah. Perubahan preferensi tetap disimpan melalui CT-018; gunakan showProgress=false dan pesan kegagalan setempat yang dapat diakses, tanpa toast preferensi. Kunci aksen beku tidak berubah; label menjadi Default, Clean Default, Grey, Stone, Forest, Ruby, Quartz, Aurora, Cooper, Safron, Plum sesuai pengecualian bahasa yang diminta pengguna.

NC-UI-007/008 diintegrasikan lebih awal hanya untuk halaman kerangka yang tersedia pada VS-003: pencarian perintah dari navigasi yang telah disaring server, Ctrl+K, panah/Enter/Escape, pencarian kosong dan tanpa hasil; panduan kontekstual per halaman dengan gambar aman, contoh serta pintasan, pemicu melayang dan tombol ?. Ini tidak menyelesaikan VS-007/008 atau mengaktifkan modul/izin masa depan. Gunakan Radix Dialog yang sudah terpasang, tanpa dependensi atau migrasi tambahan. Tambahkan komponen pada resources/js/Components dan aset panduan aman; jangan memakai gambar token/identitas privat dalam aset publik.

Verifikasi tambahan: tidak ada bilah kemajuan/toast saat preferensi disimpan (termasuk jaringan lambat), label Inggris dengan kunci tetap, palet hanya berisi rute berizin, pencarian/keadaan kosong/keyboard/fokus, panduan sesuai halaman, gambar termuat, pintasan tidak berjalan saat mengetik, tampilan gelap/seluler dan SSR tanpa galat. Bukti lama yang tidak terdampak tetap berlaku; ulangi bagian yang berubah.

## Pengujian dan bukti yang direncanakan

check-plan sebelum kode/dependensi/migrasi. Uji gagal preferensi/notifikasi lalu implementasi: 11 aksen, nilai salah/tipe salah/atribut terlarang, isolasi pengguna, pengulangan/konkurensi atribut, notifikasi ULID lewat kanal Laravel, kepemilikan dan idempotensi dibaca, batas paginasi, akun nonaktif, tidak ada API baru dan seed berulang/penolakan produksi. Pertahankan pengujian Identity, termasuk flash sekali/CSRF/kemampuan DAN izin.

Verifikasi browser nyata desktop lebar/terlipat, sebelas aksen pada terang/gelap, menu tidak menutup, petunjuk penuh, kepala melekat/gulir, panel seluler/papan ketik/Escape, profil/avatar/keluar, notifikasi satu/semua serta persistensi muat ulang. Buktikan HTML awal SSR pada tema/aksen tersimpan, hidrasi tanpa kesalahan, dan tidak ada rahasia dalam bukti. Jalankan PHP, Pint, TypeScript, build klien/SSR dan audit dependensi yang berubah; ulangi hanya setelah perubahan/kegagalan relevan. Catat hasil aktual dan batas per G01–G09 dalam REPORT, check-report dan empat dokumen pelaksanaan.

## Revisi 3 — Respons preferensi langsung

Pengguna meminta perbaikan kinerja lipatan, tema dan aksen agar cepat seperti rujukan. Pengukuran awal Slow 3G menunjukkan permintaan 4.183,8 ms; tampilan masih lama dan kontrol terkunci pada pemeriksaan 370,5 ms setelah permintaan mulai. Penyebab yang ditangani adalah ketergantungan tampilan pada respons server dan penguncian lintas kontrol, bukan asumsi bahwa animasi/basis data memerlukan konfigurasi baru.

Terapkan keadaan preferensi bersama pada akar React, terpisah per akun/aplikasi SSR. UI langsung memakai pilihan terakhir; gabungkan masukan selama jeda singkat 150 ms dan izinkan hanya satu penyimpanan berjalan agar balasan lama tidak menimpa pilihan baru. Gunakan PATCH Web bernama yang sama, Inertia asinkron dan muat ulang parsial preferensi; tidak membuat REST/HTTP JSON baru, dependensi, migrasi atau tembolok hak akses. Pertahankan Gate/validasi/server sebagai sumber data tersimpan. Navigasi antarlaman mempertahankan antrean, pergantian akun membersihkan antrean lama, dan kegagalan memulihkan pilihan terakhir yang terkonfirmasi dengan pesan setempat serta coba lagi. Tidak ada progress bar/toast atau kontrol preferensi terkunci karena jaringan.

Berkas tambahan terbatas: penyimpanan keadaan preferensi TypeScript, provider/hook bersama, integrasi app.tsx/ApplicationLayout/ShellDisplayMenu, penyesuaian lazy props pada ShellState/middleware bila diperlukan, pengujian antrean/penolakan/persistensi dan bukti kinerja TASK-005. Tidak mengubah cakupan VS atau mengerjakan TASK-006.

Ukur sebelum/sesudah pada Slow 3G dengan kondisi sama; target pemeriksaan lokal UI berubah sebelum respons jaringan, paling lambat 100 ms pada pengukuran interaksi yang sesuai, tanpa mengklaim target produksi baru. Uji perubahan cepat lintas tiga atribut, respons lama, rollback/coba lagi, navigasi, pergantian akun, parsial, persistensi muat ulang, fokus, SSR/hidrasi dan tanpa toast/progress. Pertahankan bukti yang tidak terdampak; jalankan hanya tes antrean, uji PHP preferensi/parsial bila server berubah, typecheck/build serta pemeriksaan browser terkait. Perbarui REPORT/serah terima setelah bukti nyata. Tidak ada izin commit/push baru.

### Sumber resmi revisi 3

- https://laravel.com/inertia/docs/partial-reloads
- https://react.dev/reference/react/useSyncExternalStore

### Sumber pola kerangka sebelumnya

- https://ui.shadcn.com/docs/components/radix/dropdown-menu
- https://www.radix-ui.com/primitives/docs/guides/server-side-rendering
- https://www.radix-ui.com/primitives/docs/components/dialog
- https://sonner.emilkowal.ski/
- https://lucide.dev/guide/packages/lucide-react
- https://laravel.com/php/docs/13.x/notifications
