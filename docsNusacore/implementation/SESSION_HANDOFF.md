# SESSION_HANDOFF — Serah Terima Sesi

Tanggal: 9 Desember 2026 (Asia/Jakarta). Baca [INDEX](../INDEX.md), [AGENTS](../AGENTS.md), [STATUS](STATUS.md), [laporan](tasks/TASK-005/REPORT.md) dan [bukti](tasks/TASK-005/EVIDENCE.md).

## Git dan persetujuan

Instruksi commit/push dahulu telah dilaksanakan untuk TASK-004: **60905e1b4f95172b66f5a9cdfd643dd706b973f8**, sama dengan origin/main. TASK-005/VS-003 selesai lokal, **belum dikomit/dikirim**; jangan membuang worktree. Pengguna kemudian meminta penyelesaian interupsi, pembandingan purwarupa, preferensi tanpa progress/toast, palet/panduan melayang dan label aksen Inggris. Instruksi nyata ada pada APPROVAL TASK-005, PLAN versi 3 dan check-plan lulus. Instruksi terbaru memperbaiki respons sidebar/tema/aksen; hasil dan batas pengukuran ada pada [PERFORMANCE](tasks/TASK-005/PERFORMANCE.md).

VS-001/002/003 selesai untuk pengembangan lokal. TASK-006/VS-004 hanya kandidat; belum dimulai/disetujui. Palet/panduan diintegrasikan lebih awal pada kerangka atas permintaan pengguna; VS-007/008 belum selesai. Profil masih hanya-baca/inisial, media tetap VS-004/009. Sasaran kinerja/cadangan masih tertunda.

## Hasil dan lingkungan

Laravel 13.45.0, PHP 8.4.16, Composer 2.9.7; Inertia PHP 3.8.0/React 3.11.0, React 19.3.1; TypeScript 7.0.2, Vite 8.4.2, Tailwind 4.3.5; Node 24.12.0/npm 11.6.4, PostgreSQL 14.5; Ziggy 2.7.0/Sanctum 4.5.0/Spatie Permission 8.6.0. Paket UI terkunci radix-ui 1.8.4, lucide-react 1.89.0, sonner 2.0.8, get-nonce 1.0.1; tidak ada PHP baru atau paket terlarang.

Apache melayani public di http://nusacore.test. Semua halaman terlindungi memakai ApplicationLayout, preferensi/11 aksen dari server/SSR, notifikasi milik sendiri, palet Ctrl+K dan panduan ? kontekstual. Tema dan aksen terpisah pada bilah atas. UiPreferencesProvider berada pada akar aplikasi (withApp) dengan store terpisah per akun/permintaan SSR; tampilan optimistis, penggabungan 150 ms, satu PATCH asinkron berjalan, only ui, preserveUrl dan showProgress false. Kegagalan memulihkan pilihan terkonfirmasi dan menyimpan niat terakhir untuk Coba lagi; logout/pergantian akun membatalkan store. Label aksen Inggris, kunci teknis tetap. Mutasi Web langsung, tanpa REST internal. Rute bernama preferences.update, profile.show, notifications.index/read/read-all ditambahkan ke Ziggy.

Core/ApplicationShell memisahkan aksi/kueri/pengendali/Policy. user_preferences unik per pemilik dan masukan terbatas; kunci pengguna dikunci saat pembaruan parsial. notifications memakai ULID unik per penerima melalui kanal Laravel, pemilik ULID dan read_at idempoten atomik. Keluaran disaring dan paginasi berbatas. ShellDemoSeeder hanya local/testing, tidak mereset preferensi/read/password atau membuat admin.

Satu migrasi tambahan TASK-005; tujuh migrasi pada nusacore dan nusacore_testing. DATABASE_BEFORE/AFTER merekam keadaan aman. Lokal menyimpan satu demo, dua peran, tiga izin, satu preferensi, dua notifikasi telah dibaca dan nol token uji. Jangan mereset notifikasi hanya untuk mengulang skrip browser awal. Testing kosong setelah transaksi; log kritis lokal tetap dipertahankan.

Demo demo@nusacore.test, Raka Pratama, izin token sendiri. Rahasia NUSACORE_DEMO_PASSWORD dan APP_KEY hanya pada .env; jangan dicetak. Admin nyata belum dibuat. API tetap empat operasi Identity, Bearer dengan kemampuan DAN izin, tanpa registrasi publik. Penerbitan Web + API terautentikasi sudah diputuskan pengguna.

CSP tetap ketat. get-nonce memberi nonce Radix; adaptor Vite Sonner hanya menghapus penyisipan CSS versi terkunci lalu memakai CSS eksternal. Bila bentuk sumber Sonner berubah, build sengaja gagal agar ditinjau; jangan melonggarkan CSP. Panduan/palet memakai Dialog Radix. Pemicu panduan diportal ke body setelah mount agar posisi tidak terikat backdrop-filter kepala dan SSR konsisten.

## Browser dan bukti

Purwarupa sekarang berhasil dibaca melalui Chrome DevTools setelah pengguna masuk. HTTP 401 sebelumnya hanya dari sesi terpisah. Tidak perlu menanyakan autentikasi lagi bila sesi masih tersedia. Browser pengguna tersambung melalui MCP Chrome DevTools, bukan ekstensi Browser yang pada pemeriksaan sebelumnya belum tersedia. Jangan mengganti profil/sesi atau membaca penyimpanan kredensialnya.

Frame disesuaikan terhadap purwarupa: sidebar 254/78, kepala 74, ikon berwarna, kartu garis atas, kontrol tema/aksen terpisah, palet 660 dan panduan melayang lingkaran 51. Isi operasional purwarupa tidak dianggap data nyata atau izin aplikasi. Screenshot final lima PNG revisi ada di TASK-005. Gambar publik panduan hanya menu aksen tanpa identitas/rahasia. Penyimpanan screenshot langsung oleh MCP ditolak konfigurasi akar alat; byte gambar yang dikembalikan disimpan sebagai PNG tanpa penyuntingan.

Bukti PHP awal 50/439; setelah perubahan label bagian terkait diuji ulang 9/135. Revisi kinerja menambah enam tes Node antrean dan 10 tes PHP/145 asersi termasuk respons parsial; bukti terbaru TEST_PERFORMANCE.json. TypeScript/build/Pint, audit npm nol kerentanan, check-plan/check-report dan pemeriksa dokumen lulus. Browser awal 71/22 pasangan kontras dan regresi token 14 dipertahankan untuk perilaku yang tidak berubah. Revisi MCP meliputi preferensi Slow 3G tanpa progress/toast, label Inggris, palet/pencarian/kosong/Enter/Escape/Ctrl+K, panduan bergambar/fokus, lebar 320 dan SSR/persistensi. Lihat REVISION_BROWSER_VERIFICATION.json. Jangan menghitung bukti lama sebagai pemeriksaan visual final yang baru diulang.

SSR berjalan pada **127.0.0.1:13715**; 13714 milik proyek lain. Metadata privat storage/app/private/ssr-process.json mencatat PID terakhir. Setelah build, verifikasi command line menunjuk bootstrap/ssr/app.js workspace ini sebelum menghentikan SSR, kemudian mulai ulang dengan php artisan inertia:start-ssr --no-stop-before-start dan inertia:check-ssr. Memuat halaman saat bundel diganti sempat menghasilkan 500; sudah pulih sesudah build/restart/muat ulang. Jangan meninggalkan SSR dengan bundel lama. Penguncian kontrol revisi 2 telah digantikan antrean optimistis revisi 3. Pada Slow 3G lima interaksi menghasilkan bingkai berikutnya dalam 7,2–13,5 ms; jaringan tetap sekitar 4,2 detik, respons profil 2.775 menjadi 1.377 bita. Respons lama tidak menimpa pilihan terakhir; gagal jaringan/coba lagi, navigasi saat menyimpan dan SSR/muat ulang diperiksa. Pilihan awal light/grey/tidak terlipat dipulihkan, jaringan kembali normal dan konsol akhir bersih. Jangan mengulang seluruh rangkaian yang buktinya masih berlaku. Layanan otomatis/penjadwal/cadangan produksi belum dipasang.

Tidak ada penggantian kunci, migrate:fresh, penghapusan log atau perubahan proyek lain. Semua dokumentasi/bukti tetap di docsNusacore. Pengiriman berikutnya sesuai instruksi pengguna.
