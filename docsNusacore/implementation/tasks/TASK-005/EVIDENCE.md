# Bukti TASK-005

Tanggal pemeriksaan: 9 Desember 2026 (Asia/Jakarta). Rincian cakupan dan keterbatasan ada pada [laporan](REPORT.md).

| Pemeriksaan | Hasil aktual dan artefak |
|---|---|
| check-plan TASK-005 | Lulus sebelum pelaksanaan dan sesudah revisi 3; APPROVAL merekam instruksi pengguna |
| php artisan test --compact | 50 lulus / 439 asersi, 17.702 ms; TEST_RESULTS.json |
| php artisan test --filter=ApplicationShellTest --compact | 9 lulus / 135 asersi, 36.770 ms sesudah revisi label; TEST_REVISION.json |
| Revisi kinerja | Enam tes Node antrean dan 10 tes PHP / 145 asersi lulus; TEST_PERFORMANCE.json. Hasil 9/135 di atas merupakan bukti revisi label sebelumnya |
| Respons preferensi | Slow 3G: atribut 3,3–4,6 ms / bingkai berikutnya 7,2–13,5 ms; isi respons turun 50,38%; gagal/coba lagi, navigasi dan SSR lulus; [PERFORMANCE](PERFORMANCE.md), PERFORMANCE_VERIFICATION.json |
| Migrasi/pemulihan | Enam menjadi tujuh; rollback satu langkah/migrasi ulang testing dan migrasi lokal berhasil sebelum data tugas; DATABASE_BEFORE/AFTER.json |
| npm run typecheck | Lulus sesudah komponen/fokus terakhir |
| npm run build | Klien dan SSR lulus; BUILD_VERIFICATION.json |
| vendor/bin/pint --test --dirty | Lulus |
| npm audit | Nol kerentanan; NPM_AUDIT.json, lock tidak berubah lagi setelah audit |
| Browser awal | BROWSER_VERIFICATION.json: 71 pemeriksaan, 22 pasangan kontras, nol galat; token TOKEN_REGRESSION.json: 14 pemeriksaan lulus |
| Browser revisi | Chrome DevTools MCP: purwarupa terbaca setelah pengguna masuk; preferensi tanpa progress/toast pada Slow 3G, label Inggris, palet/panduan/keyboard/seluler/SSR; REVISION_BROWSER_VERIFICATION.json |
| inertia:check-ssr | Berjalan pada 127.0.0.1:13715 sesudah restart; kepemilikan proses diperiksa, metadata privat diperbarui |
| Dokumentasi | DOCUMENTATION_VERIFICATION.json; katalog tetap utuh, tautan lokal tersedia |
| Kerahasiaan/dependensi | PRIVATE_VERIFICATION.json; rahasia nyata tidak masuk berkas yang akan dilacak, paket terlarang tidak terpasang |
| check-report / git diff --check | Lulus pada hasil akhir |

Hasil awal dipertahankan sebagai bukti perilaku yang tidak berubah. Gambar awal tidak menjadi acuan visual akhir; gunakan lima PNG berakhiran revisi/revisi-terang/revisi-gelap/revisi-terlipat. Pemeriksaan ulang dibatasi bagian yang berubah. Dua pemberitahuan demo telah dibaca melalui UI; tidak direset hanya untuk mengulang tes. Token uji dicabut melalui alur resmi, data/log kritis dipertahankan.

Alat MCP menolak penulisan screenshot langsung ke akar workspace yang dikonfigurasikan. Data gambar yang dikembalikan alat disimpan sebagai PNG tanpa mengubah citranya. Tidak memakai sesi lain untuk melewati autentikasi purwarupa. public/guides/tampilan.png hanya berisi menu aksen dan tidak memuat identitas/token. Tangkapan lokal di direktori bukti dapat memuat identitas akun demo, tanpa kata sandi atau token.

Tinjauan kode mencakup ketepatan, kesederhanaan, batas arsitektur, keamanan dan kueri berbatas. Perbaikan yang ditutup meliputi idempotensi atomik read_at, kanal ULID per penerima, CSP Radix/Sonner, warna konfirmasi token gelap, posisi pemicu panduan di luar kepala yang memakai backdrop-filter, serta fokus selama penyimpanan tampilan. Revisi 3 ditinjau untuk antrean satu permintaan, penggabungan pilihan, respons lama, pemisahan akun/SSR, pembatalan dan pemulihan kegagalan; tidak menambah konfigurasi server atau dependensi. Modul/linimasa/media masa depan tetap terbuka pada VS terkait.

Sumber pola resmi: [Dialog Radix](https://www.radix-ui.com/primitives/docs/components/dialog), [SSR Radix](https://www.radix-ui.com/primitives/docs/guides/server-side-rendering), [notifikasi Laravel](https://laravel.com/php/docs/13.x/notifications), dan sumber/types Inertia 3.11 yang terpasang untuk showProgress. [Purwarupa pengguna](https://nusacore-ui-review-ino-20261127.affectionatecrest3.chatgpt.site/) diperiksa langsung: frame/navigasi, menu aksen, palet, panduan dan tema gelap.

Pengiriman lanjutan: sesudah instruksi pengguna, TASK-005 dikomit/dikirim melalui 49f0a7d48b603b680db9d3ed9c289bf9ff7a26ca sebelum TASK-006. Tidak mengulang pengujian yang sumbernya tetap berlaku hanya untuk commit.
