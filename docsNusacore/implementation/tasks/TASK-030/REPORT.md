# TASK-030 — Dua tingkat administrasi

Task ID: TASK-030
Vertical Slice: VS-010
Status: COMPLETE

Pemetaan BR-021–030, BR-031–040, BR-043/047, NFR-017/018/019 dan kontrak API-SYSTEM-001 diperjelas oleh [A10](../../../blueprint/amendments/AMENDMENT-A10.md). Perubahan sesuai [persetujuan](APPROVAL.md).

super-system memperoleh seluruh izin fitur terdaftar; super-admin tetap admin aplikasi. Kedua peran hanya terlihat oleh pemilik super-system pada daftar/detail/statistik/profil/pilihan/pratinjau/alasan Web/API, dengan penyaringan sebelum pagination dan detail tersembunyi 404. Admin aplikasi hanya mendelegasikan peran biasa; replace mempertahankan penugasan tersembunyi dan ID yang dipaksakan ditolak. Akun terlindungi tidak dapat diubah admin biasa; profil sendiri tetap berlaku. Administrator terakhir setiap tingkat serta pembatasan objek/token/akun aktif/modul/fitur/impersonasi tetap.

Seeder/penyelarasan membuat kedua peran tanpa akun atau kata sandi publik. Setup baru membuat developer pertama; setup pada aplikasi lama tidak mempromosikan admin. CLI nusacore:super-system EMAIL --confirm bersifat aditif, diaudit, idempoten dan gagal secara atomik bila audit gagal.

Pengguna mengoreksi alamat awal menjadi anggono@gmail.com serta secara eksplisit meminta akun baru dengan kata sandi aplikasi yang tersedia di .env. Akun Anggono Utomo dibuat aktif dengan super-system saja; password berasal dari konfigurasi privat NUSACORE_DEMO_PASSWORD dan berhasil dipakai masuk. Pengecualian provisioning satu akun lokal terhadap unsur huruf besar/simbol mengikuti pilihan eksplisit pengguna; validasi sandi Web/API/setup tetap. Tidak membuat akun mail.com, tidak merotasi rahasia atau menjalankan seed demo/reset/migrasi sumber.

Perintah pengujian dan hasil aktual: php artisan test --compact pada SystemRolesTest (12 kasus baru), AccessControlTest/AccessReadApiTest/FoundationDatabaseTest/ModuleDatabaseStructureTest (24 kasus regresi), tiga kasus UserManagementTest dan tiga kasus ImpersonationTest. Total 42 kasus berbeda lulus melalui pemeriksaan terarah; bukti awal/gagal dan pemeriksaan ulang hanya cakupan gagal tersimpan pada GREEN_INITIAL, VISIBILITY_RECHECK, REGRESSION_INITIAL, FOCUSED_RECHECK dan PARTIAL_AND_IMPERSONATION. Tiga asersi lama diperbarui sesuai A10: replace mempertahankan peran tersembunyi, setup memberi super-system dan seeder menghasilkan 2 peran/58 pivot izin. Fixture pengujian last-admin memakai aktor developer yang sah. Pint/sintaks 25 berkas PHP lulus; TypeScript/build klien+SSR serta delapan kasus panduan Node lulus. Tiga pengujian partial awal dikoreksi di sisi fixture: guard Web dipasang ulang setelah API, header versi Inertia disertakan dan respons JSON partial diperiksa sebagai JSON. Tidak mengubah produk untuk mengatasi kesalahan fixture.

Browser aktual pada 13 Desember: akun biasa menampilkan peran biasa tanpa nama peran terlindungi; developer berhasil login dengan sandi .env, melihat kedua peran dan matriks 29 izin. Hidrasi berhasil, tidak ada overflow horizontal atau error/warning konsol. Sumber frontend berikutnya berubah pada TASK-031; gunakan bukti build/browser terakhir TASK-031 untuk sidebar. Runtime SSR yang dicatat pada SSR_RELOAD adalah keadaan saat 13 Desember, bukan jaminan PID tetap.

Pelestarian: SOURCE_ACCEPTANCE membuktikan satu pengguna dan satu penugasan baru, kata sandi sesuai konfigurasi privat, seluruh 29 izin diizinkan, .env identik dan audit users.created/roles.assigned tersimpan. Bukti ketat kesamaan semua baris tidak lulus: satu baris pengguna lama berubah dan login_logs bertambah ketika aktivitas login/logout Web berlangsung bersamaan. Perubahan tersebut dipertahankan. Jangan mengklaim seluruh DB atau seluruh kredensial lama identik berdasarkan sidik baris ini. Tujuh belas dari23 tabel tetap pada pemeriksaan pertama; tidak ada mutasi aplikasi lama di luar pembuatan/penugasan yang dilakukan skrip provisioning. Bukti awal tetap disimpan apa adanya.

Gerbang penerimaan G01–G09: aturan bersama Web/API, transaksi dan penguncian dua tingkat; DB pengujian terpisah; Policy/kemampuan token/partial terlindungi; fungsi/seeder/setup/CLI terbukti; bentuk UI dipertahankan mengikuti rujukan; SSR/hidrasi lulus; audit atomik; A10/persetujuan/serah terima; tidak ada API mutasi baru. Pengujian terbatas lokal, tanpa klaim produksi atau seluruh balapan transaksi tersertifikasi.

TASK-029 telah dikirim 402c6a8 sebelum perubahan peran. TASK-030 selesai lokal. Pengiriman TASK-030/031 disetujui pengguna 15 Desember 2026 melalui instruksi "commit/push dulu bro". Hasil disertakan dalam rangkaian commit ini; keberhasilan push diperiksa melalui Git setelahnya. Panduan [pengendalian akses](../../ACCESS_CONTROL.md) dan [penggunaan templat](../../TEMPLATE_REUSE.md).

## Kelanjutan 15 Desember 2026

Akun yang dibuat tetap super-system aktif. Pengguna menyunting profil Web menjadi anggono@mail.com; identitas ditelusuri melalui subject_id audit pembuatan dan perubahan profil tersebut dipertahankan. Kata sandi masih cocok dengan konfigurasi privat. [Keadaan akun akhir](ACCOUNT_FINAL.json). Pengujian browser TASK-031 masuk memakai alamat terbaru; jangan membuat akun Gmail duplikat atau mengembalikan email pengguna.
