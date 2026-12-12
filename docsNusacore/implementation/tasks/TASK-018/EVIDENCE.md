# Bukti TASK-018 — Log Audit Web

## Sumber dan persetujuan

Pengguna mengizinkan commit/push hasil TASK-017 lalu langkah berikutnya. Pengiriman berhasil: b35d3ec..b243595 main → main. PLAN/APPROVAL membatasi satu VS Web, API ditunda A07. CHECK_PLAN.txt lulus; pesan paket terlarang ditinjau karena PLAN hanya melarangnya.

Mockup diperiksa langsung melalui Chrome DevTools pada menu Audit Log: tiga ringkasan, pencarian/modul/periode, tabel, ekspor dan tombol Lihat perubahan yang membuka dialog. Implementasi mengikuti susunan/interaksi tersebut dengan label Indonesia, dua aktor dan perlindungan data server. Acuan teknis diperiksa pada [kueri Laravel 13](https://laravel.com/docs/13.x/queries) dan [otorisasi Laravel 13](https://laravel.com/docs/13.x/authorization), disandingkan dengan pola Core/Tables lokal.

## Pemeriksaan terarah

- RED.txt: akses tanpa izin gagal karena rute masih 404. FIRST_GREEN.txt: rute/penjaga baru lulus.
- TEST_INITIAL.txt: 10 kasus/185 asersi, satu gagal karena definisi tampilan kosong tervalidasi lebih dahulu. TEST_RETRY.txt: hanya kasus kepemilikan diulang, 1/16 lulus setelah masukan tes sah. Tidak mengubah otorisasi agar tes lulus.
- TEST_REVIEW_FIX.txt: 2/86 lulus setelah pencarian ID dibuat tidak peka kapital dan modul nonaktif menutup linimasa akun. Sembilan kasus lain tidak diulang tanpa alasan.
- REGRESSION_TIMELINE.txt dan FINAL: 2/17 lulus; pengulangan terakhir khusus perubahan Policy linimasa. REGRESSION_EXPORT.txt: 2/18 lulus. REGRESSION_UI.txt: 4/32 lulus.
- GUIDE_TEST.txt: satu tes panduan audit berizin lulus. TYPECHECK.txt: tsc --noEmit lulus. PINT.txt: 24 berkas terdampak diperiksa, 12 gaya diperbaiki tanpa perubahan semantik. Bukti PHP tidak dibatalkan oleh perubahan gaya.
- BUILD_CLIENT.txt / BUILD_SSR.txt: 6,53 detik / 957 ms, lulus. SSR_RENDER.txt: HTML daftar 48.653 bita dan konteks detail 49.172 bita terender. Dialog Radix ditampilkan saat hidrasi, diuji nyata di browser; render server tidak diklaim sebagai bukti visual dialog.
- MIGRATION_TEST.txt: migrasi baru up/down/up hanya pada nusacore_testing, indeks created_at/id tersedia bersama indeks kontrak lama. MIGRATION_RUNTIME.txt: hanya migrasi aditif baru, tidak mengubah data lama.
- SEED_RUNTIME.txt: hanya AuditLogDemoSeeder, satu izin/satu penanda/12 catatan contoh aditif. Idempotensi/preservasi juga diuji dalam transaksi basis data pengujian.
- RETENTION_RUNTIME_DRY_RUN.txt: simulasi 365 hari, 0 layak/0 dilindungi/0 dihapus karena tidak ada catatan runtime tua. Kasus kritis/batas/rollback diuji pada basis data pengujian, tidak melalui apply runtime.

## Penerimaan browser

BROWSER.json menyimpan hasil aktual terpilih tanpa tanda tangan tautan unduh. Dua penyaring cepat mempertahankan module=UserManagement dan period=7. Statistik tetap 68/42/65. Pencarian Uji Popup menemukan dua baris melalui aktor efektif. Dialog memperlihatkan Raka Pratama/aktor efektif berbeda dan status Nonaktif → Aktif. Escape mengembalikan fokus ke tombol baris dan mempertahankan penyaring.

320 piksel: dokumen 305, wadah tabel 269/726, dialog 304 tanpa unsur meluber; isi panjang dialog menggulir vertikal. 768: dokumen 753, mode gelap ditinjau melalui tangkapan layar. 1440: dokumen 1425, mode terang. Tangkapan daftar dan dialog ditinjau nyata. Panduan public/guides/log-audit.png disimpan dari byte PNG asli Chrome, bukan gambar rekaan/hasil edit; naturalWidth=1425 dan tiga langkah panduan dimuat. Ctrl+K menampilkan halaman, Cari Log Audit dan Ekspor Log Audit; ArrowDown+Enter menjalankan pencarian dan memulihkan fokus. E membuka menu CSV. / memfokuskan pencarian. ? serta tombol mengambang membuka panduan, Escape memulihkan fokus.

CSV.json: dua baris, 305 bita, waktu UTC, dua aktor sesuai hasil, sidik SHA256. Permintaan unduhan browser 200; peringatan HTTPS karena HTTP lokal dicatat. Konsol akhir setelah navigasi penutup tidak memuat error/warn/issue. Permintaan penyaring pertama dibatalkan saat penyaring kedua dipilih; hasil akhirnya tepat. Satu locator unduh lama kedaluwarsa setelah palet, diambil ulang melalui snapshot terbaru. Snapshot segera setelah pembukaan dialog mendahului respons Inertia; pemeriksaan DOM berikut membuktikan dialog telah terbuka. Tombol ? saat kolom pencarian fokus masuk sebagai teks sesuai perlindungan pintasan, menghasilkan keadaan tanpa hasil; setelah fokus keluar, ? membuka panduan. Ini tidak dianggap kegagalan aplikasi.

## Preservasi dan batas

DATA_BEFORE/AFTER.json: 55 → 69 audit (1 sinkronisasi izin + 12 contoh + 1 ekspor), 130 Log Masuk tetap. Digest seluruh log lama, .env, akun demo dan notifikasi identik. Preferensi bernilai sama; updated_at berubah setelah gelap/terang, sehingga digest metadata berbeda secara sah. Tidak memundurkan timestamp untuk memaksakan digest. RUNTIME.json mencatat proses tersembunyi yang hanya milik NusaCore; port 13714 tidak disentuh. SOURCE_FINAL.json mengikat bukti ke sidik sumber akhir dan REVIEW.json mencatat tinjauan akhir.

Web selesai; status VS tetap PARTIAL karena G09 ditunda A07. Check-report yang mensyaratkan COMPLETE dilaporkan apa adanya. Tidak memulai TASK-019, tidak mengirim TASK-018 otomatis, dan tidak melakukan penghapusan runtime.
