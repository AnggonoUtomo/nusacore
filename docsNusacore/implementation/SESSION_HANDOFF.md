# SESSION_HANDOFF — Serah Terima Sesi

Tanggal: 9 Desember 2026 (Asia/Jakarta). Baca [INDEX](../INDEX.md), [AGENTS](../AGENTS.md), [STATUS](STATUS.md), [laporan TASK-006](tasks/TASK-006/REPORT.md) dan [bukti](tasks/TASK-006/EVIDENCE.md).

## Revisi autentikasi terbaru — TASK-007

Pengguna meminta auth direvisi ke Fortify bila belum memakainya. Pemeriksaan mengonfirmasi implementasi khusus lama; PLAN/APPROVAL TASK-007 mencatat izin revisi tepat VS-002 dan check-plan lulus. TASK-006 tetap dipertahankan; tidak mengerjakan formulir. **TASK-006/007 selesai lokal dan belum dikomit/dikirim**; remote tetap 49f0a7d, tidak ada izin pengiriman baru.

Laravel Fortify **v1.45.0** sekarang memiliki GET/POST login dan POST logout lewat AuthenticatedSessionController. IdentityServiceProvider memakai loginView/pipeline/response/request/limiter resmi. AuthenticateSession/SessionController khusus telah dihapus. ActiveUserProvider juga menolak kredensial akun nonaktif; batas masukan, sesi/CSRF, remember 14 hari dan log Login/Failed/Logout tetap. Adaptor mempertahankan lima kegagalan per surel/IP dan 30 per IP/menit, HMAC, 429/Retry-After serta blocked log terbatas. Pesan auth di lang/id/auth.php.

Baca [AUTHENTICATION](AUTHENTICATION.md). config/fortify.features kosong; registrasi otomatis Fortify/passkeys dinonaktifkan, hanya rute sesi lama didaftarkan modul. **2FA/passkeys/reset/verifikasi/registrasi belum aktif**, tanpa skema/trait baru atau fortify:install. Fortify menambah 22 paket (termasuk TOTP/QR/passkeys) tanpa menaikkan versi lama. Sanctum/Bearer/kemampuan DAN izin tetap, empat operasi API. Jangan menganggap pemasangan dependensi sebagai aktivasi 2FA; perlu rencana skema/UI/pemulihan/keamanan tersendiri.

Bukti [TASK-007](tasks/TASK-007/EVIDENCE.md): **64 PHP/599 asersi/21.686 ms**, Pint dan audit/validasi/platform Composer lulus. Sumber 56 berkas frontend/media/migrasi TASK-006 identik menurut snapshot sebelum revisi; tidak mengulang build/TypeScript/tes komponen/antrean. Browser pengguna/MCP tetap pada dasbor SSR; login salah/benar, sesi muat ulang, logout dan penolakan halaman terlindungi memakai Chrome terisolasi/CDP (delapan lulus, nol galat). Skrip awal sempat menambahkan isian karena kode tombol CDP tidak lengkap; helper diperbaiki, tidak menurunkan validasi aplikasi. Rahasia demo hanya di memori proses, tidak disalin ke output/PNG. Profil uji sementara diperiksa jalurnya sebelum dibersihkan.

DATABASE_BEFORE/AFTER: delapan migrasi tetap, semua jumlah pengguna/peran/izin/preferensi/notifikasi/token/media/audit tetap; login_logs lokal 28 menjadi 32 sesuai browser. Testing kosong setelah transaksi. Tanpa seed/reset/kunci baru. Bundel/proses SSR tidak diubah pada revisi auth dan layanan 13715 terdeteksi berjalan. Catatan TASK-006 di bawah tetap berlaku, kecuali kandidat formulir kini TASK-008.

## Git dan persetujuan

Pengguna memerintahkan “ok bro, commit/push dulu lalu ke proses selanjutnya.” TASK-005 telah dikomit/dikirim **49f0a7d48b603b680db9d3ed9c289bf9ff7a26ca** ke origin/main sebelum implementasi TASK-006. Worktree bersih pada awal TASK-006. PLAN/APPROVAL TASK-006 merekam izin melanjutkan satu VS-004; check-plan lulus sebelum paket/migrasi/kode. **TASK-006 selesai lokal, belum dikomit/dikirim**. Jangan membuang worktree atau mengirim hasil baru otomatis. TASK-007 merevisi VS-002 sesuai instruksi Fortify terbaru; TASK-008/VS-005 kini kandidat formulir, belum dimulai.

VS-001/002/003/004 selesai untuk pengembangan lokal. Formulir/tabel/otorisasi UI/panduan-linimasa menyeluruh tetap VS masing-masing; palet/panduan awal tidak menyelesaikan VS-007/008. Profil masih hanya-baca/inisial. Integrasi avatar/profil tulis pengguna tetap VS-009; jangan menafsirkan fondasi layanan sebagai izin membuka API media.

## Lingkungan dan fondasi

Laravel 13.45.0/PHP 8.4.16/Composer 2.9.7; Inertia PHP 3.8.0/React 3.11.0, React 19.3.1; TypeScript 7.0.2, Vite 8.4.2, Tailwind 4.3.5; Node 24.12.0/npm 11.6.4; PostgreSQL 14.5. Ziggy 2.7.0/Sanctum 4.5.0/Spatie Permission 8.6.0 tetap. Paket UI terkunci radix-ui 1.8.4/lucide-react 1.89.0/sonner 2.0.8/get-nonce 1.0.1 tidak berubah.

TASK-006 menambah Media Library **11.23.16** dan lima transitif, tanpa menaikkan/menghapus versi paket lama. Composer dipakai tanpa skrip/plugin, discovery eksplisit; audit/validasi/platform lulus. Manifest ^11.23.16 dengan lock versi aktual. Wayfinder/Boost tetap dilarang/konflik. Tanpa paket Node baru.

Apache: http://nusacore.test. Kerangka bersama memakai navigasi server, tema/11 aksen, profil/notifikasi sendiri, palet Ctrl+K dan panduan ?. Kontrol tema/aksen terpisah, label aksen Inggris sesuai A03. UiPreferencesProvider pada withApp menyimpan store per akun/aplikasi SSR; UI langsung, penggabungan 150 ms, satu PATCH asinkron/only ui, preserveUrl/showProgress false. Kegagalan memulihkan pilihan terkonfirmasi dengan Coba lagi; pergantian akun membatalkan store. Jangan mengembalikan kontrol terkunci/menunggu respons.

[Komponen dasar](UI_COMPONENTS.md): token CSS bersama, NusaStatusBadge/EmptyState/StatCard/ConfirmDialog dipakai langsung, PageHeader menerima jejak/pintasan. Dialog Radix AlertDialog: fokus Batal, Tab terperangkap, Escape ketika idle, fokus isi saat pending, pesan/fokus konfirmasi ketika gagal, fallback heading saat pemicu dihapus. Portal/lapisan 140 berada di atas latar 130. NusaAvatar mendukung sumber foto pemilik/cadangan inisial; model pengguna produksi belum dihubungkan ke unggah.

CSP tetap ketat; Radix memakai nonce dan Sonner memakai CSS eksternal dengan adaptor build versi terkunci. Jangan melonggarkan unsafe-inline/vendor. Pemicu panduan diportal ke body setelah mount. Mutasi Web memakai rute bernama/Ziggy/Inertia langsung; empat operasi API Identity tetap Bearer dengan kemampuan DAN izin. Keputusan Web + API terautentikasi sudah disetujui; jangan ditanyakan ulang.

## Media dan data

Baca [CORE_MEDIA](CORE_MEDIA.md). ManageMediaAttachment menyediakan attach/replace/remove/metadata/download internal. Pemilik HasMedia harus mendaftarkan koleksi avatar tanpa singleFile dan Policy viewMedia/updateMedia. Tanpa Policy ditolak; aktor/pemilik dimuat ulang dan media berbatas relasi. JPEG/PNG/WebP maksimum 2 MiB/4096 piksel, MIME/isi/ekstensi diperiksa, nama acak, cakram media_private tanpa URL publik. getUrl ditolak. ID internal media bigint, model_id ULID.

Transaksi/afterCommit/afterRollBack mencegah penghapusan lama sebelum konfirmasi terluar dan membersihkan baru ketika gagal/rollback pemilik. Penanda UUID dan jalur kanonis membatasi kompensasi. `nusacore:media-cleanup` bawaan simulasi; yatim/retired harus melewati 24 jam. --execute interaktif hanya local/testing, produksi ditolak. Iterasi direktori bertahap dan baris retired per 100; tidak membatasi pemindaian pada seribu direktori aktif. Jadwal harian hanya simulasi ke storage/logs/media-cleanup.log; layanan OS belum diverifikasi. Jangan menjalankan media-library:clean/clear sebagai prosedur NusaCore.

Delapan migrasi pada nusacore/nusacore_testing. Migrasi pertama tugas masuk ke lokal karena --env=testing tanpa .env.testing tidak mengubah DB_DATABASE; data tetap utuh. Latihan migrate/rollback satu langkah/migrate ulang kemudian memakai helper dengan target testing eksplisit dan pemeriksaan nama, sebelum data uji. Tidak ada rollback/reset lokal. DATABASE_BEFORE/AFTER mencatat pengguna/peran/preferensi/notifikasi tetap, media/token uji nol, testing kosong; audit/token test dipertahankan melalui alur resmi. Rollback media setelah digunakan memerlukan izin/salinan tersendiri.

Demo demo@nusacore.test/Raka Pratama, peran pengguna-demo; admin nyata belum dibuat. Rahasia NUSACORE_DEMO_PASSWORD dan APP_KEY hanya di lingkungan privat; jangan dicetak. Seed tidak diulang atau mereset preferensi/notifikasi untuk pengujian. Tidak migrate:fresh, penggantian kunci atau penghapusan log.

## Bukti dan browser

TASK-005: PHP awal 50/439, revisi preferensi 10/145 dan enam tes antrean; bukti visual/palet/panduan/SSR sebelumnya dipertahankan pada bagian tak berubah. Kinerja preferensi Slow 3G 7,2–13,5 ms ke bingkai berikutnya, jaringan sekitar 4,2 detik; bukan SLA produksi.

TASK-006: **60 PHP/500 asersi** (17.078 ms) setelah dependensi/penyedia baru; sesudah tinjauan CLI hanya media diuji ulang **9/51** (1.428 ms). **Empat tes SSR komponen** (714,7659 ms) memakai transformWithOxc Vite, tanpa paket baru. TypeScript/build klien **843 ms**/SSR **345 ms**, Pint, audit/validasi/platform Composer lulus. Perubahan spasi akhir Tokens.tsx tidak mengubah perilaku dan tidak memerlukan pengulangan build. Jangan mengulang rangkaian yang masih berlaku sebagai ritual.

Chrome DevTools MCP tersambung dengan halaman purwarupa dan lokal; rujukan terbaca setelah pengguna masuk. HTTP 401 lama hanya sesi terpisah, jangan tanyakan login bila sesi masih tersedia. Tidak memakai ekstensi Chrome yang sebelumnya tak tersambung atau membaca penyimpanan kredensial.

BROWSER_VERIFICATION.json membuktikan kartu Aktif/0/0, profil/inisial, dialog terang/gelap dan lebar 320/768/1024/1440 tanpa luapan, fokus/pending/gagal/coba lagi, pemulihan fokus sesudah token dicabut, enam kontras status minimum 5,90:1. Rahasia token uji ditutup sebelum snapshot/screenshot; token dicabut melalui UI. Offline sengaja menghasilkan galat jaringan, lalu online berhasil. Preferensi awal **light/default/tidak terlipat** dipulihkan, jaringan normal, halaman akhir dasbor SSR true/konsol bersih. Tiga PNG disimpan dari byte gambar alat tanpa penyuntingan; tanpa rahasia.

SSR NusaCore berjalan di **127.0.0.1:13715**; 13714 milik proyek lain. Metadata PID terakhir ada pada storage/app/private/ssr-process.json yang diabaikan Git. Setelah bundel SSR berubah, verifikasi command line pemilik menunjuk bootstrap/ssr/app.js workspace ini sebelum menghentikan/memulai ulang, lalu inertia:check-ssr. Proses terakhir dimulai setelah perbaikan fokus; metadata diperbarui. Layanan SSR otomatis, penjadwal OS, cadangan/pemulihan produksi dan target kinerja tertunda belum dinyatakan siap.
