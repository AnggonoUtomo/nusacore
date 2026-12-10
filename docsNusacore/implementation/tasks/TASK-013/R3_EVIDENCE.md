# Bukti Revisi 3 — API Pengguna dan A04

Task ID: TASK-013 · Vertical Slice: VS-009. Status: SELESAI untuk pengembangan lokal setelah A04 disetujui pengguna. Dasar jawaban “ok, setuju. lanjutkan pekerjaanmu” atas pertanyaan eksplisit empat kemampuan dan batas delapan ada pada APPROVAL. PLAN revisi 3/check-plan lulus sebelum kode. Hasil Web sudah dikirim melalui 3d7a7db/3b4e55a; hasil baru API belum dikomit/dikirim.

## Hasil dan batas kontrak

Lima operasi baru: PATCH /api/v1/me; GET/POST /api/v1/users; GET/PATCH /api/v1/users/{user}. GET /me menambah version secara aditif; empat atribut sebelumnya tetap. TokenCapabilities memetakan delapan kemampuan sesuai A04; penerbitan memerlukan pilihan tegas, izin terkini diperiksa ulang di transaksi, token turunan tetap subset kemampuan/kedaluwarsa. Token lama tidak diberi kemampuan baru. Label token baru berbahasa Indonesia dan tidak terpilih otomatis.

API memakai Bearer nyata, middleware akun aktif/kemampuan, Policy dan MutateUser/UsersTable/UserData yang sama dengan Web. Parameter daftar/paginasi dibatasi terpisah dari preferensi Web. Kata sandi hanya saat buat; media/peran/izin/password edit dan atribut asing ditolak. ULID/UTC/data-meta-links, audit source api, profil sendiri dan perlindungan admin terakhir tetap. UserVersionConflict turunan ValidationException mempertahankan perilaku formulir Web, dipetakan ke 409/code conflict pada API. Non-JSON pada mutasi mendapat 415 yang aman. Tidak ada migrasi/dependensi/seed/reset/rotasi/fitur VS lain.

[API-USERS-001](../../../blueprint/contracts/API-USERS-001.md), [API-AUTH-001](../../../blueprint/contracts/API-AUTH-001.md) dan [OpenAPI](../../../blueprint/api/openapi.yaml) mencakup input/respons/status/kemampuan/izin dan contoh. OpenAPI 1.1.0 pada jalur /api/v1 memiliki sembilan operasi tersedia; kerangka modul lain belum dibuka. Tes kontrak mencocokkan tepat sembilan pasangan metode/jalur dengan kemampuan dan auth:sanctum, termasuk lima operasi baru. TokenCapabilities/IssueToken dan UI merupakan penambahan aditif yang disetujui.

## Perintah dan hasil aktual

| Cakupan | Hasil |
|---|---|
| check-plan sebelum implementasi | LULUS struktur; persetujuan nyata direkam terpisah |
| php artisan test --compact --filter=UserManagementApiTest::test_new_routes_require_bearer_capability_and_current_permission sebelum kode | MERAH: 1 tes/1 asersi, 700 ms; rute belum ada (404, mengharapkan 401); R3_RED.txt |
| Filter UserManagementApiTest / IdentityTokenApiTest / IdentityApiContractTest / test_web_crud_is_permission_guarded_unique_safe_and_audited / test_web_token_is_flashed_once_and_metadata_never_contains_secret | 21 tes: 20 lulus, 1 berhenti pada ekspektasi akhiran waktu Z; 320 asersi/4.992 ms. R3_TESTS.txt; bukan klaim seluruh pemanggilan hijau |
| Ulang hanya tes create/read/update yang terhenti | R3_TESTS_FINISH.txt: 1 berhenti/23 asersi/960 ms. Ekspektasi duplikat menggunakan surel lama yang sudah diubah sehingga 201 memang benar; perlengkapan diperbaiki agar mengirim surel terkini |
| Ulang hanya tes tersebut setelah koreksi perlengkapan | LULUS 1 tes/25 asersi/922 ms, R3_TESTS_FINISH_FINAL.txt. Tidak mengubah kode aplikasi untuk menyesuaikan tes |
| Tes opsi formulir Web setelah menghapus asersi sumber yang hanya meniru label | LULUS 1 tes/10 asersi/840 ms, R3_WEB_OPTIONS.txt. Label sesungguhnya diperiksa di browser |
| Pemeriksaan akhir masukan token setelah telaah | LULUS hanya test_new_token_abilities_are_explicit_bounded_and_cannot_escalate: 1 tes/11 asersi/11.632 ms, R3_TOKEN_INPUT_REVIEW.txt. Rule list ditambah agar objek JSON tidak diterima sebagai larik kemampuan; tidak mengulang regresi lain |
| npm run typecheck | LULUS, R3_TYPECHECK.txt; hanya sekali karena sumber TypeScript tidak berubah lagi |
| npm run build | LULUS klien 1,23 detik/SSR 523 ms; R3_BUILD.txt; tidak diulang |
| Pint | LULUS/merapikan impor pada 13 berkas PHP terdampak. Pemeriksaan akhir terbatas pada tes baru yang dirapikan dan dua kelas baru; tidak menjalankan ulang seluruh lint |

**21 tes unik pada cakupan terdampak memiliki bukti lulus yang masih berlaku**: tujuh API baru, sebelas regresi IdentityTokenApi, satu kontrak rute, satu Web CRUD/versi dan satu penerbitan Web. Angka asersi per pemanggilan di atas tidak dijumlahkan sebagai asersi unik karena tes yang terhenti diulang secara terarah. Tidak mengulang suite UI/media/tabel/tema/privasi yang tidak berubah, Node crop atau keseluruhan PHP.

Bukti baru meliputi Bearer tanpa kuki, token lama ditolak pada operasi baru, pencabutan izin segera, akun nonaktif/terhapus, buat/detail/ubah, hash kata sandi dan JSON aman, waktu UTC, versi konflik tanpa mutasi/audit, surel unik, profil pemilik saja, atribut/peran/gambar terlarang, password lemah, versi wajib, JSON wajib, admin terakhir/diri sendiri, pencarian literal/paginasi/penyaring/parameter asing, ULID/akun terhapus, delapan kemampuan, subset/masa berlaku turunan, kemampuan asing/maksimum/izin dicabut. Regresi Identity membuktikan alur token lama/rahasia sekali/cabut/rate limit/kesalahan aman tetap berfungsi.

## Browser dan SSR

Chrome DevTools MCP tidak tersedia; memakai Chrome terisolasi dan CDP lokal yang sudah dipakai proyek, tanpa memasang paket. browser_token_abilities.mjs hanya membuka halaman token dan formulirnya; tidak menerbitkan token, mengubah preferensi, mengulang CRUD atau menyimpan gambar. Rahasia demo dibaca di memori dan tidak dicatat. Tangkapan dipotong ke kelompok kemampuan sehingga tidak memuat identitas/avatar di luar formulir.

R3_BROWSER_TOKEN: **enam pemeriksaan aplikasi lulus**, konsol/JS/CSP/hidrasi/HTTP 500 bersih. Navigasi dokumen terhidrasi, delapan pilihan/empat label baru Indonesia, hanya profile:read terpilih, lebar 320 tanpa luapan, tangkapan tanpa rahasia, tidak ada token terbit. Tangkapan R3-token-kemampuan-320.png ditinjau; kelompok panjang berada dalam konten formulir yang dapat digulir. Tidak mengklaim seluruh delapan baris terlihat sekaligus pada satu tangkapan.

**Exit proses browser 1 pada penutupan**, bukan exit 0: Browser.close memutus CDP sebelum memberi balasan sehingga helper timeout sesudah semua bukti ditulis. finally menutup profil sementara milik skrip. Harness diperbaiki untuk menyerahkan penutupan kepada finally; node --check lulus. Tidak mengulang alur aplikasi yang sudah hijau hanya untuk mengubah exit helper menjadi 0. R3_RUNTIME_FINAL merekam keterbatasan ini secara eksplisit.

SSR NusaCore 13715 dimuat ulang satu kali sesudah build dan verifikasi command line pemilik; metadata privat diperbarui. Port 13714 tidak disentuh. Pekerja ekspor tidak direstart karena sumber terkait tidak berubah. Bukti SSR/Web sebelumnya tetap dipertahankan sesuai sumber yang tidak berubah.

## Pelestarian data

R3_DATA_BEFORE/AFTER mengambil keadaan aktual, tidak memaksakan snapshot revisi 2. Sudah ada satu media dan audit 36 sebelum pemeriksaan browser; data itu dipertahankan, bukan dibersihkan sebagai perlengkapan uji. Akhir tetap 9 migrasi/15 pengguna/2 peran/13 izin/26 notifikasi/1 media/audit 36, view/token/jobs/failed 0; login 113 menjadi 114 karena satu login browser normal. Status pengguna aktif 2/nonaktif 12/terhapus 1 dipertahankan. Hash .env/demo/preferensi/notifikasi/seluruh prefix audit-login lama sama; testing kosong. Tidak ada pembuatan token API atau akun uji pada database lokal dalam revisi ini.

Batas: bukan klaim p95/seluruh konkurensi/produksi/TLS/cadangan/layanan OS. Tidak memulai VS-010. Pemulihan kode selektif tidak memerlukan migrasi/data reset; token lama tetap bermakna sama. Setelah bukti ini dan check-report/status diperbarui, TASK-013 memenuhi cakupan lokal G01–G09.


Telaah akhir: R3_REVIEW_CHECKS memeriksa perubahan teks/tautan relatif/rahasia lingkungan dan git diff --check, seluruhnya bersih. Input abilities dipastikan larik berurutan sesuai skema array OpenAPI; kasus objek ditolak ditambahkan ke satu tes token yang terdampak dan hanya tes itu diulang. Pint dua berkas terkait lulus. Perubahan terakhir ini hanya PHP/tes, sehingga build dan browser yang sudah hijau tetap berlaku. R3_CHECK_REPORT lulus setelah REPORT dinyatakan COMPLETE; tidak melakukan commit/push hasil API.
