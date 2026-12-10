# EVIDENCE — TASK-013

Tanggal: 10 Desember 2026 (Asia/Jakarta). Bagian Web selesai; API menunggu keputusan A04. Bukti yang sudah lulus dipertahankan, tidak mengulang seluruh rangkaian sebagai penutup.

## Pengiriman sebelumnya dan perencanaan

- TASK-012 dikomit melalui 6ac04b1538464da01f2a51dab4f01f9ef80f495b, catatan pengiriman 03e502174b396dcd1c738d8341c21ac76118e506, keduanya push origin/main berhasil dan saat itu HEAD...origin/main 0/0 serta worktree bersih.
- WORKTREE_BEFORE.json merekam HEAD 03e5021 dan hash berkas sebelum TASK-013. PLAN/APPROVAL tersedia dan check-plan melalui Git Bash lulus sebelum kode. Persetujuan nyata adalah “commit push lalu lanjut task berikutnya.”; tidak mencakup pengiriman otomatis hasil TASK-013 atau amendemen token beku.
- Permintaan keputusan A04 sudah dikirim melalui pertanyaan pengguna asinkron: empat kemampuan baru dan batas delapan, tanpa hak baru otomatis pada token lama. Belum ada jawaban saat laporan ini ditulis; tidak diasumsikan disetujui karena waktu berlalu.

## PHP — hasil terarah

Semua tes memakai DatabaseTransactions pada nusacore_testing, bukan reset data lokal.

| Perintah/filter | Hasil aktual |
|---|---|
| php artisan test --compact --filter=UserManagementTest sebelum kode | MERAH: 3 gagal, rute/kelas baru belum tersedia; 1 asersi, 1.000 ms |
| Filter yang sama sesudah aksi/rute | LULUS 3/32 asersi, 1.665 ms |
| Filter yang sama sesudah tabel/CSV/avatar/pengisi | LULUS 7/97 asersi, 5.067 ms |
| TableExportTest / UiAuthorizationTest / ActivityTimelineTest | LULUS 14/127 asersi, 5.905 ms |
| test_ziggy_exposes_every_user_and_profile_form_route_to_ssr | LULUS 1/7 asersi, 363 ms |
| test_invalid_password_bytes / test_admin_deactivation / IdentityApiContractTest | Dua lulus, satu harapan tes salah: akun nonaktif menerima 401, bukan 403; 27 asersi pemanggilan, 1.250 ms. Middleware memang melempar AuthenticationException dan kontrak tidak diubah |
| test_admin_deactivation / test_saved_views_are_owned_unique / test_initial_role_is_idempotent | LULUS 3/47 asersi, 1.457 ms; hanya tes yang harapannya diperbaiki dan regresi tampilan/seeder yang relevan |
| test_user_csv_uses_own_permission setelah koreksi konteks audit | LULUS 1/9 asersi, 705 ms |
| test_partial_user_response_cannot_bypass | LULUS 1/1 asersi, 596 ms |
| test_expired_user_export_does_not_require | LULUS 1/9 asersi, 825 ms |

Dua belas tes baru memiliki bukti lulus terarah; 17 regresi berbeda terkait juga lulus. Asersi pada tabel adalah per pemanggilan, bukan dijumlahkan sebagai asersi unik. Cakupan baru: CRUD/normalisasi/hash/atribut terlarang/surel akun terhapus/version/audit; diri sendiri/admin terakhir; profil/owner; kueri literal/daftar izin/tampilan pemilik/bulk parsial; CSV/formula/pemilik/revokasi/kejadian ekspor/masa kedaluwarsa; unggahan privat/masukan ilegal/rollback identitas/hapus avatar; pengisi dua kali dan preservasi akun lama; daftar rute SSR; batas bita password/media ID; penolakan Web/Bearer setelah nonaktif; permintaan parsial yang tidak melewati izin. Empat API tetap sesuai kontrak lama; belum menguji API VS-009 yang belum diizinkan.

## Klien, SSR dan peramban

- npm run typecheck: lulus pada sumber UI terakhir.
- npm run build: klien/SSR lulus; bundel terakhir SSR 485 ms. Build diulang hanya setelah sumber UI diperbaiki, bukan sebagai ritual. SSR 13715 dimuat ulang setelah memverifikasi listener, nama Node dan command line workspace. Port 13714 tidak disentuh. HTML pengguna/detail benar-benar data-server-rendered=true.
- Pint: berkas PHP berubah dirapikan; pemeriksaan akhir dibatasi berkas yang sesudahnya berubah.
- node --test tests/Unit/GuidesAndTimeline.test.mjs tests/Unit/TableComponents.test.mjs: 8 lulus, 715,7454 ms. Setelah menambah pemeriksaan izin panduan pengguna, hanya test-name-pattern “panduan setiap halaman” diulang: 1 lulus, 450,8527 ms. Tujuh lainnya tetap berlaku.
- Chrome nyata terisolasi melalui CDP lokal, masukan native, profil sementara milik helper dihapus hanya setelah pemeriksaan jalur/prefiks/tautan simbolis. Kata sandi demo dibaca dalam memori; bukti hanya pathname/status/hasil boolean, tanpa header/body/rahasia.
- BROWSER_USERS_PROGRESS: 11 pemeriksaan lulus. Skenario lalu berhenti karena helper meminta hapus avatar sekaligus nonaktif; layanan dengan benar mengharuskan pemilik aktif. Perbaikan formulir mengosongkan pilihan avatar bila status menjadi Nonaktif. BROWSER_USERS_FAILURE dipertahankan, bukan diklaim exit 0.
- BROWSER_FINISH_PROGRESS: 6 pemeriksaan lanjutan lulus (lepaskan avatar lalu nonaktif; ilustrasi/detail/profil/panduan). Helper berhenti pada selector .command-palette yang salah, padahal elemen sebenarnya .command-dialog. BROWSER_FINISH_FAILURE dipertahankan.
- BROWSER_PANELS: 7 lulus, exit 0 setelah selector diperbaiki; palet, gelap, 320 piksel/table scroll/formulir/panduan, tanpa galat JS/CSP/hidrasi/HTTP 500. Tidak mengulang CRUD yang tetap berlaku.
- BROWSER_PRIVACY: 3 lulus, exit 0; logout menutup ruang kerja/formulir dan tombol Kembali tidak menampilkan tabel/detail/identitas.
- Total 27 pengamatan lulus pada empat tahap; dua eksekusi awal tetap tercatat gagal di helper. Tiga tangkapan bukti terang/gelap/320 telah ditinjau; public/guides menambah pengguna/pengguna-detail dan memperbarui profil dengan ilustrasi aplikasi demo aman.

Kesalahan yang diperbaiki sebelum penerimaan Web: daftar izin Ziggy belum memuat users.*/profile.update (galat SSR nyata), konteks audit ekspor semula masih notifikasi, status ekspor pengguna yang kedaluwarsa semula menuntut izin notifikasi, batas bita/null password dan angka media URL. Koreksi terakhir diuji pada risiko terpengaruh, tanpa mengulang seluruh rangkaian. Pemulihan UTF-8 dua berkas akibat pembacaan Python dengan encoding bawaan juga selesai; pembacaan selanjutnya eksplisit UTF-8.

## Data dan proses

DATA_BEFORE merekam 9 migrasi/1 pengguna/2 peran/6 izin/26 notifikasi, audit 22/login 106; view/token/media/jobs/failed 0. Pengisi lokal dijalankan sekali; idempotensi dua kali dibuktikan pada testing. Sesudah UI: 14 pengguna (demo lama, 12 contoh nonaktif, 1 perlengkapan browser nonaktif), 13 izin, tanpa peran baru. Tidak mereset kredensial/APP_KEY/notifikasi/baca/log. Avatar perlengkapan dilepas melalui layanan; media kembali 0. Sebelum uji logout, hash gabungan akun lama sama. DATA_AFTER akhir menunjukkan hash .env/notifikasi dan prefix log lama tetap; hash gabungan akun berbeda karena logout normal Laravel mengganti remember_token (SessionGuard::logout). Identitas/status dan kecocokan kata sandi privat diperiksa tanpa mencetak rahasia. Tidak mengembalikan remember_token lama setelah logout. Hash keseluruhan baris preferensi berbeda karena updated_at berubah saat uji tema; nilai akhirnya light/default/tidak terlipat, bukan klaim seluruh baris tidak berubah. Pengubahan profil demo dikembalikan melalui UI, audit kedua tindakan dipertahankan.

Pemeriksaan helper snapshot sempat gagal sesudah Pint menyingkat Kernel::class sebelum deklarasi use; import dipindah ke awal dan pembacaan berhasil. Penjaga proses pekerja dua kali menolak sebelum menghentikan apa pun karena ConvertFrom-Json mengubah ISO menjadi objek tanggal yang kemudian diparse dengan budaya berbeda; baca teks ISO mentah menyelesaikannya. Hanya proses PHP NusaCore dengan command line/CreationDate yang cocok diperbarui. Tidak ada log/proses proyek lain yang dihapus. Ringkasan akhir/proses dicatat pada DATA_AFTER/RUNTIME_FINAL. Hitungan akhir: pengguna total termasuk terhapus 14, aktif 1/nonaktif 12/terhapus 1, audit 31/login 111. Satu users.deleted tambahan teramati sesudah skenario utama; tidak ada dasar untuk membatalkannya atau memaksakan keadaan ke snapshot lama.

## Batas penerimaan

Web lokal memiliki bukti fungsional/otorisasi/privasi/SSR; bukan bukti p95, seluruh persaingan transaksi, cadangan/TLS atau produksi. Kunci admin terakhir dibaca pada implementasi dan penolakan fungsional diuji; perubahan peran VS-010 harus mengikuti urutan kunci yang sama. Pemeriksaan struktur REPORT akan menolak status PARTIAL secara sengaja karena G09 belum selesai. Jangan mengganti menjadi COMPLETE untuk meloloskan pemeriksa sebelum keputusan A04 dan pekerjaan API dituntaskan.

## Bukti terbaru revisi 2

Popup/crop/pratinjau/kompresi bersama menggantikan pilihan tampilan sebelumnya; baca [R2_EVIDENCE](R2_EVIDENCE.md). Bukti lama yang menyangkut panel/detail terpisah bersifat historis; bukti yang tidak terdampak tetap berlaku. TASK-013 tetap parsial hanya pada kelanjutan API/A04.


## Penutupan API revisi 3

A04 telah disetujui dan G09 diselesaikan. [R3_EVIDENCE](R3_EVIDENCE.md) memuat pengujian hanya cakupan terdampak, pelestarian data dan batas exit helper browser; bukti awal/revisi 2 yang tidak berubah tetap berlaku. REPORT saat ini COMPLETE untuk cakupan lokal.
