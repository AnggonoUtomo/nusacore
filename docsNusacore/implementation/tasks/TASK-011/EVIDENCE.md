# EVIDENCE — Otorisasi UI

## Pengujian terarah dan hasil

| Perintah | Hasil aktual |
|---|---|
| `php artisan test --compact tests/Feature/UiAuthorizationTest.php` | 4 tes/32 asersi lulus, 13.494 ms. Daftar izin terdaftar/Gate, tamu/aktor tidak aktif, pembaruan parsial dan penolakan URL/mutasi langsung. |
| `node --test tests/Unit/UiAuthorization.test.mjs` | 4 tes lulus, 773,0848 ms. Kombinasi aturan, registri/konteks/benturan, urutan/pembatalan/pintasan peramban dan SSR penjaga. |
| `npm run typecheck` | Lulus pada sumber akhir. |
| `npm run build` | Build akhir klien 954 ms, SSR 471 ms; 2.921/42 modul. Dua build sebelumnya mengikuti perubahan sumber, bukan pengulangan penutup. |
| `vendor/bin/pint --dirty` | Lulus; memperbaiki impor/nama berkualifikasi pada tes baru saja. |
| `node docsNusacore/implementation/tasks/TASK-011/browser_verification.mjs` | Skenario lengkap: 25 pemeriksaan lulus, exit 0; tiga PNG ditinjau. |
| `node docsNusacore/implementation/tasks/TASK-011/browser_context.mjs` | Penutup setelah pemindahan perintah pencarian ke pemilik halaman dan perbaikan fokus: 9 pemeriksaan lulus, exit 0. |
| `php artisan inertia:check-ssr` | Lulus; HTML fisik pada browser akhir juga memiliki penanda SSR. |
| `php artisan route:list --path=api/v1 --json` | Tetap empat operasi Identity yang sudah diizinkan. |

Pemeriksaan struktur PLAN dilakukan sebelum kode. PHP dijalankan pada nusacore_testing dengan transaksi; tidak ada pemberian/pencabutan izin pengguna lokal. Bukti sumber dan lingkungan tidak berubah tidak diuji ulang: ekspor/antrean/migrasi/rotasi serta kontrak Fortify/API terdahulu dipertahankan. Pint hanya mengubah gaya tes sesudah hasil PHP hijau; kode server tidak berubah sesudah pengujian itu.

## Browser nyata

Koneksi plugin tidak memiliki peramban terhubung saat diperiksa. Pengujian memakai Chrome lokal terisolasi melalui masukan native dan pemeriksaan DOM hanya-baca, mengikuti helper terdahulu. Kata sandi hanya dibaca dalam memori dari .env, tidak dicetak atau disimpan dalam bukti. Profil sementara milik helper dibersihkan setelah pemeriksaan jalur, bukan profil Chrome pengguna.

`BROWSER_AUTHORIZATION.json`: SSR/riwayat privat, Ctrl+K/fokus combobox, ikon/perintah konteks, tanpa hasil, Escape/pembukaan ulang, navigasi Enter, N/kolom/dialog, palet membuka panel token, G→D, / pencarian, ? panduan, respons parsial memperbarui izin/menyembunyikan tindakan dan navigasi lama, palet tanpa tindakan yang dicabut, terang/gelap/320 piksel/drawer, logout dan tidak ada galat konsol/CSP/500. Pemeriksaan tangkapan tanpa rahasia termasuk hitungan 25.

Simulasi pencabutan UI memakai intersepsi respons untuk mengurangi auth.permissions pada props browser. table.can/navigasi/canCreate lama sengaja tetap ada sehingga penggabungan izin terbaru benar-benar diuji. Hak DB lokal tetap; ini bukti respons UI, bukan bukti pencabutan DB langsung. Penolakan server diuji terpisah dalam UiAuthorizationTest.

`BROWSER_CONTEXT.json`: HTML SSR final, / dari perintah halaman, pintasan muncul pada palet, eksekusi pencarian/fokus, navigasi dari palet, buat token/fokus nama, panduan/fokus dialog, Escape kembali ke pemicu, logout penutup tanpa galat. Tidak membuat token atau mengubah notifikasi/tampilan.

Tangkapan ditinjau: `palet-dark.png`, `palet-light.png`, `palet-320.png`. Warna ikon/status dan token desain lama dipertahankan; pada viewport 320 dialog berada di dalam layar dan dokumen tidak meluap. Ini bukan pengujian seluruh mesin peramban atau pengukuran p95.

## Kegagalan dan perbaikan yang dipertahankan

- Uji PHP awal memakai model Spatie langsung sehingga id izin bukan ULID; perlengkapan diperbaiki memakai model aplikasi, kemudian empat tes merah membuktikan auth.permissions/UiAuthorization belum ada. Setelah implementasi empat tes lulus. Tidak mengubah skema untuk menyesuaikan perlengkapan yang salah.
- `BROWSER_INITIAL_PROGRESS.json` menyimpan dua pemeriksaan lulus sebelum selector helper salah diloloskan. Perbaikan helper menghasilkan skenario lengkap 25 lulus; perintah awal tidak diklaim exit 0.
- `BROWSER_CONTEXT_INITIAL_PROGRESS.json` menyimpan dua pemeriksaan sebelum selector helper kedua salah diloloskan. Selector kini menggunakan dataset dan tidak memerlukan pelolosan atribut bertingkat.
- `BROWSER_CONTEXT_BEFORE_FOCUS_FIX.json` dan `BROWSER_CONTEXT_FOCUS_PROGRESS.json` merekam tiga pemeriksaan lulus lalu kegagalan fokus nyata. Menjalankan focus() saat palet masih menjebak fokus mengembalikan fokus ke dialog. Eksekusi kini menunggu onCloseAutoFocus, memeriksa id pada registri terbaru, lalu menjalankan tindakan tujuan. Sembilan pemeriksaan penutup lulus sesudah perbaikan; hasil lama tidak disamarkan.

## Data, proses dan pelestarian

`DATABASE_BEFORE.json` adalah snapshot awal yang diambil ketika percobaan browser pertama telah masuk, bukan snapshot sebelum seluruh interaksi. `DATABASE_AFTER.json`: sembilan migrasi, user 1/peran 2/izin 5/notifikasi 26, view/token/media/jobs/failed_jobs 0; audit 22/login 100, light/default/tidak terlipat. Testing kosong. Tidak ada reset status baca, seed, perubahan kata sandi/APP_KEY atau penghapusan audit/log. Audit 22 tetap sepanjang snapshot awal-akhir; enam log masuk tambahan setelah snapshot dicatat oleh alur autentikasi nyata.

`RUNTIME_VERIFICATION.json`: proses SSR/pekerja lama tidak hidup setelah interupsi; proses NusaCore dipulihkan. SSR 13715 memakai bundel akhir dan pekerja database/table-exports berjalan dengan pemilik/command line/waktu pembuatan sesuai metadata. Port 13714 dan log lama tidak disentuh. Ini bukti proses lokal hidup, bukan layanan OS terkelola/produksi atau pengujian ekspor ulang.

`WORKTREE_BEFORE.json` menyimpan hash 508 berkas sebelum kode TASK-011. `PRESERVED_WORK_VERIFICATION.json` membuktikan 486 berkas identik, termasuk 156 berkas terlindung: hasil TASK-009/010, sumber backend tabel/ekspor, migrasi/dependensi, Fortify dan privasi yang tidak disentuh. Sebanyak 22 berkas UI/dokumen/sumber terkait memang berubah sesuai laporan; tidak ada berkas hilang. `PRIVATE_VERIFICATION.json` memeriksa 495 berkas calon Git dan tidak menemukan nilai privat. Tidak ada commit/push pada tugas ini.

## Sumber pendekatan

Pemeriksaan izin memakai [Laravel Gate sesuai panduan Spatie v8](https://spatie.be/docs/laravel-permission/v8/basic-usage/super-admin). Perilaku AlwaysProp/partial respons diperiksa pada sumber terpasang `vendor/inertiajs/inertia-laravel/src/{Response,ResponseFactory}.php`; urutan pelepasan jebakan fokus diperiksa pada sumber Radix terpasang `node_modules/@radix-ui/react-focus-scope/dist/index.mjs`. Tidak mengandalkan asumsi versi lama.
