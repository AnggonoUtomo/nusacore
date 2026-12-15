# Manajemen Pengguna — TASK-013 / VS-009

## Keadaan aktif — halaman pengguna untuk evaluasi pemula

Sejak TASK-015, instruksi terbaru pengguna menggantikan popup tambah/lihat/edit pengguna: daftar /system/users, tambah /system/users/create, detail /system/users/{user}, edit /system/users/{user}/edit. Tombol Tambah pengguna/N, klik nama/Lihat dan Edit/E menavigasi halaman. Jejak halaman dan Kembali/Batal membawa konteks daftar yang terdiri dari pencarian, penyaring, urutan, kolom, ukuran, halaman dan view; tidak menerima URL kembali bebas. Setelah tambah/edit berhasil, server mengarahkan ke halaman detail. Kesalahan mempertahankan isian, memfokuskan kolom tidak sah, dan navigasi formulir kotor dikonfirmasi.

UserEditor mempertahankan jalur yang sama untuk validasi/crop/pratinjau/avatar privat. UserFormContainer memilih wadah halaman untuk administrasi pengguna; profil sendiri tetap dialog. Formulir halaman memakai POST dengan kontrol SSR nonaktif sampai hidrasi. Kata sandi dan berkas tidak masuk draf/riwayat. Pengendali mengambil atribut mutasi hanya dari badan permintaan dan berkas, sehingga query konteks daftar tidak masuk ke aksi domain. Policy tetap memeriksa view/create/update pada rute halaman maupun mutasi.

Istilah pada antarmuka/pesan kini Email/email. Menu terkait AccessControl bernama Role & permission. Rujuk [laporan TASK-015](tasks/TASK-015/REPORT.md); instruksi popup di catatan revisi sebelumnya bersifat historis. Penugasan peran dan pratinjau VS-010 Web tersedia melalui TASK-014; API peran/izin selesai melalui TASK-022/A08.

Status: SELESAI untuk pengembangan lokal, termasuk API setelah pengguna menyetujui [A04](../blueprint/amendments/AMENDMENT-A04.md). Hasil Web/revisi popup-gambar sudah dikirim melalui 3d7a7db/3b4e55a; hasil API revisi 3 sudah dikirim df71f67. Acuan [PLAN](tasks/TASK-013/PLAN.md), [persetujuan](tasks/TASK-013/APPROVAL.md), [laporan](tasks/TASK-013/REPORT.md) dan [bukti API](tasks/TASK-013/R3_EVIDENCE.md).

## Riwayat popup dan gambar — revisi 2; alur pengguna diganti TASK-015

Pada revisi 2, instruksi pengguna meminta tambah/lihat/edit menjadi popup. Implementasi saat itu memakai dialog tengah di atas daftar. TASK-015 menggantikan alur pengguna ini dengan halaman biasa sesuai instruksi terbaru; edit profil tetap dialog. Draf, validasi, crop dan tombol tunggu dipertahankan.

Spatie Laravel Media Library 11.23.16 tetap digunakan. Avatar pada pengguna/profil memakai ImageUploadField bersama: crop persegi, pembesaran/posisi melalui drag atau papan ketik, pratinjau potongan dan avatar. Simpan memangkas gambar lalu server mengompres WebP kualitas 80 maksimal 512 piksel tanpa pembesaran; metadata sumber tidak diarsipkan. Kebijakan input 2 MiB/4096 piksel, hak akses, privasi dan transaksi tetap. Semua jalur gambar yang tersedia sudah memakai pola ini; modul selanjutnya harus menggunakannya kembali. [A05](../blueprint/amendments/AMENDMENT-A05.md), [bukti revisi 2](tasks/TASK-013/R2_EVIDENCE.md).

Revisi popup/gambar sudah dikirim melalui 3d7a7db. Tidak ada seed/migrasi/dependensi/rotasi pada revisi itu. API kemudian diselesaikan sesuai A04 yang telah disetujui. Bukti alur popup/crop baru menggantikan bukti tampilan panel/halaman detail yang terdampak; bukti tabel/izin/ekspor lain tetap berlaku.

## Jalur Web dan izin

Ruang kerja `/system/users` menggunakan tabel `system.users`, rute bernama Laravel/Ziggy dan Inertia langsung. UsersTable membatasi kolom nama/email/status/tanggal, urutan, pencarian literal nama/email, penyaring aktif/nonaktif/terhapus dan paginasi di server. Status Semua pengguna mengecualikan yang terhapus; pilih Terhapus untuk melihat dan memulihkannya. Tampilan pribadi/default serta CSV menggunakan fondasi tabel yang sama dengan notifikasi; setiap tabel memiliki Policy dan pengalihan rutenya sendiri.

UserPolicy mendaftarkan `system.users.view/create/update/delete/restore/export/bulk_update`. Izin ekspor juga memerlukan view; tindakan massal memerlukan view, update dan bulk_update, lalu pemeriksaan setiap target. Sidebar, palet, tombol dan panduan mengikuti snapshot izin terbaru; server tetap memeriksa permintaan langsung/parsial. Tidak ada pemberian izin otomatis hanya karena nama peran. Penetapan peran/izin tetap VS-010.

Pembuatan memerlukan nama, email unik, kata sandi 12–72 karakter dan maksimal 72 bita dengan huruf besar/kecil/angka/simbol, tanpa karakter nol. Email dinormalkan ke huruf kecil; akun terhapus tetap mencadangkan email. Pengubahan hanya menerima nama/email/status dan versi data, serta avatar khusus Web. Status bawaan akun baru aktif; pilih Nonaktif bila akun belum boleh masuk. Kata sandi hanya dapat diisi saat membuat akun, tidak muncul dalam respons/audit, tidak disimpan dalam draf/riwayat, dan dibersihkan saat formulir ditutup atau sesi berakhir.

Profil sendiri `/account/profile` dapat mengubah nama/email/avatar tanpa izin administrasi pengguna. Status/peran/izin/kata sandi bukan atribut profil. Perubahan email mengosongkan email_verified_at. Tidak membuka registrasi publik atau mengaktifkan fitur Fortify tambahan.

## Integritas dan tindakan

MutateUser menyatukan validasi, Policy, transaksi dan audit. Mutasi mengunci baris peran super-admin terlebih dahulu, kemudian target. Akun sendiri tidak dapat dinonaktifkan/dihapus, dan super-admin aktif terakhir dilindungi. VS-010 wajib mengikuti urutan kunci yang sama ketika mengubah peran. Pemeriksaan fungsional dan urutan kunci tersedia; bukan bukti beban/seluruh persaingan transaksi produksi.

Versi SHA-256 mencakup identitas/status/waktu pengubahan/penghapusan dan avatar terkini. Pengubahan, profil, penghapusan dan pemulihan memerlukan versi yang masih cocok; versi tertinggal ditolak dengan pesan muat ulang. Hapus hanya sementara dan harus dikonfirmasi, demikian pula pemulihan. Pemulihan mempertahankan status aktif sebelumnya, sehingga administrator perlu meninjau akses sebelum memulihkan akun yang dahulu aktif. Tidak ada penghapusan permanen.

Nonaktifkan pilihan menerima maksimal 100 ULID unik. Transaksi setiap unsur menghasilkan success/unchanged/failed; akun sendiri/target hilang/izin dicabut tetap gagal tanpa membocorkan datanya. Pilihan gagal dipertahankan dan perubahan yang masih terlihat disorot 1,5 detik. Akun nonaktif/terhapus kehilangan akses Web/Bearer pada permintaan berikutnya; token/sesi pengguna lain tidak dihapus massal oleh fitur ini.

Audit menyimpan selisih nama/email/status/penghapusan yang diizinkan, aktor asli/efektif, sumber dan penanda critical. Tidak ada password/remember_token/jalur berkas. Linimasa mengakui users.created/updated/profile_updated/deleted/restored dan menampilkan label perubahan aman, tanpa menampilkan nilai identitas mentah. Impersonasi belum diaktifkan. Ekspor mencatat table_id yang benar.

## Avatar dan formulir

User memakai HasMedia dengan koleksi avatar pada media_private. Attach/replace/remove/download menggunakan ManageMediaAttachment yang sudah ada, termasuk kompensasi berkas/transaksi. Format JPEG/PNG/WebP maksimal 2 MiB dan 4096 piksel; URL unduhan terautentikasi terikat pengguna/media, private/no-store/nosniff, tanpa jalur cakram publik. Angka media tidak sah/terlalu besar ditolak 404. Soft delete mempertahankan media; unduhan terhenti dan dapat tersedia kembali setelah akun aktif dipulihkan.

Pemilik harus aktif sesuai kontrak Core/Media. Lepaskan avatar saat masih aktif sebelum menonaktifkan akun bila ingin menghapusnya; jika hanya dinonaktifkan, berkas tetap privat dan ditahan untuk pemulihan. Formulir membersihkan pilihan unggahan/penghapusan avatar yang belum disimpan ketika status dipilih Nonaktif. Avatar pada pembuatan oleh admin memerlukan users.update juga; hanya create tidak memberi hak media tambahan. Avatar_path lama bukan masukan bebas. API JSON/URL media generik tidak ditambahkan.

Draf identitas saja diingat per aktor/target/versi. Unggahan dan kata sandi hanya dalam memori komponen. Konfirmasi perubahan belum disimpan, validasi Indonesia, fokus, penantian, toast/sorotan dan kegagalan jaringan mengikuti komponen bersama. N membuat pengguna, E mengubah detail/profil, G → U membuka daftar, / mencari; Ctrl+K/? tetap dari registri. Panduan daftar/detail bergambar demo disimpan sebagai aset aplikasi public/guides; bukti pengembangan tetap di docsNusacore.

## Pengisi data dan kelanjutan

UserManagementPermissionSeeder dipanggil DatabaseSeeder dan idempoten memberi tujuh izin kode pada super-admin. UserManagementDemoSeeder terpisah, hanya local/testing, memverifikasi akun demo aktif/peran pengguna-demo, memberi tujuh izin pada peran tersebut tanpa menjadikannya super-admin, dan menambahkan 12 akun contoh nonaktif berdomain .test dengan kata sandi acak yang tidak dicetak. Akun contoh yang sudah ada, termasuk yang terhapus, tidak diatur ulang. Tidak ada migrasi/dependensi/rotasi/reset/log yang dihapus.

## API profil dan pengguna

A04 disetujui: empat API Identity tetap tersedia; lima operasi baru adalah PATCH /api/v1/me, GET/POST /api/v1/users, GET/PATCH /api/v1/users/{user}. Gunakan Bearer dengan profile:write/users:read/create/update sesuai operasi serta Policy/izin pengguna terkini. GET /me menambah version secara aditif. Token baru dapat memuat 1–15 kemampuan unik sesuai A08; kemampuan baru tidak dipilih otomatis dan token lama tidak diberi hak tambahan. Token turunan tetap subset kemampuan/kedaluwarsa asal, izin diperiksa ulang di transaksi penerbitan.

JSON pengguna hanya identitas/status/waktu UTC/versi, tanpa peran/izin/password/jalur avatar. PATCH memerlukan version; konflik menghasilkan 409/code conflict dan tidak menyimpan perubahan. Profil hanya nama/email. Gambar, kata sandi edit, penugasan peran, hapus/pulih/massal API tidak tersedia. Daftar memakai kueri UsersTable bersama, per_page 10/25/50/100 bawaan 10 serta penyaring/urut daftar izin terpisah dari preferensi Web. Detail lengkap dan contoh ada pada [API-USERS-001](../blueprint/contracts/API-USERS-001.md) serta OpenAPI.

Pengujian hanya cakupan API/kemampuan/kontrak, dua regresi Web terdampak dan label token. Bukti popup/media/tabel/tema/SSR yang tidak berubah tetap berlaku; lihat [R3_EVIDENCE](tasks/TASK-013/R3_EVIDENCE.md). VS-010 Web tersedia melalui TASK-014; penundaan API pada tahap tersebut sudah ditutup melalui TASK-022–026/A08.

A10: akun yang memiliki super-system/super-admin dilindungi dari mutasi manajemen akun oleh admin biasa; hanya developer dapat mengubah/hapus/pulihkan akun tersebut. Profil sendiri tetap mengikuti izin pemilik. Penugasan peran tersembunyi hanya dikelola developer dan replace peran biasa mempertahankannya. Administrator aktif terakhir pada kedua tingkat tetap dilindungi. [Panduan akses](ACCESS_CONTROL.md).
