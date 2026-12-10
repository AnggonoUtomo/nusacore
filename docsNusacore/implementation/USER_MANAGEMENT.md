# Manajemen Pengguna — TASK-013 / VS-009

Status: bagian Web selesai lokal; API menunggu persetujuan [usulan A04](../blueprint/amendments/AMENDMENT-A04-DRAFT.md). VS-009 belum dinyatakan selesai penuh dan hasil TASK-013 belum dikomit/dikirim. Acuan [PLAN](tasks/TASK-013/PLAN.md), [persetujuan](tasks/TASK-013/APPROVAL.md), [laporan](tasks/TASK-013/REPORT.md) dan [bukti](tasks/TASK-013/EVIDENCE.md).

## Popup dan gambar — revisi 2 yang berlaku

Instruksi pengguna meminta tambah/lihat/edit menjadi popup. Formulir pengguna dan edit profil kini memakai dialog tengah; tautan nama/Lihat serta URL detail langsung menampilkan popup di atas daftar, dengan izin server yang sama. Escape/Tutup kembali ke daftar serta fokus pemicu. E pada popup baca membuka popup edit. Draf, validasi dan tombol tunggu tetap.

Spatie Laravel Media Library 11.23.16 tetap digunakan. Avatar pada pengguna/profil memakai ImageUploadField bersama: crop persegi, pembesaran/posisi melalui drag atau papan ketik, pratinjau potongan dan avatar. Simpan memangkas gambar lalu server mengompres WebP kualitas 80 maksimal 512 piksel tanpa pembesaran; metadata sumber tidak diarsipkan. Kebijakan input 2 MiB/4096 piksel, hak akses, privasi dan transaksi tetap. Semua jalur gambar yang tersedia sudah memakai pola ini; modul selanjutnya harus menggunakannya kembali. [A05](../blueprint/amendments/AMENDMENT-A05.md), [bukti revisi 2](tasks/TASK-013/R2_EVIDENCE.md).

Revisi ini selesai lokal; tidak ada seed/migrasi/dependensi/rotasi atau commit/push. API/A04 tetap menunggu keputusan tersendiri. Bukti alur popup/crop baru menggantikan bukti tampilan panel/halaman detail yang terdampak; bukti tabel/izin/ekspor lain tetap berlaku.

## Jalur Web dan izin

Ruang kerja `/system/users` menggunakan tabel `system.users`, rute bernama Laravel/Ziggy dan Inertia langsung. UsersTable membatasi kolom nama/surel/status/tanggal, urutan, pencarian literal nama/surel, penyaring aktif/nonaktif/terhapus dan paginasi di server. Status Semua pengguna mengecualikan yang terhapus; pilih Terhapus untuk melihat dan memulihkannya. Tampilan pribadi/default serta CSV menggunakan fondasi tabel yang sama dengan notifikasi; setiap tabel memiliki Policy dan pengalihan rutenya sendiri.

UserPolicy mendaftarkan `system.users.view/create/update/delete/restore/export/bulk_update`. Izin ekspor juga memerlukan view; tindakan massal memerlukan view, update dan bulk_update, lalu pemeriksaan setiap target. Sidebar, palet, tombol dan panduan mengikuti snapshot izin terbaru; server tetap memeriksa permintaan langsung/parsial. Tidak ada pemberian izin otomatis hanya karena nama peran. Penetapan peran/izin tetap VS-010.

Pembuatan memerlukan nama, surel unik, kata sandi 12–72 karakter dan maksimal 72 bita dengan huruf besar/kecil/angka/simbol, tanpa karakter nol. Surel dinormalkan ke huruf kecil; akun terhapus tetap mencadangkan surel. Pengubahan hanya menerima nama/surel/status dan versi data, serta avatar khusus Web. Status bawaan akun baru aktif; pilih Nonaktif bila akun belum boleh masuk. Kata sandi hanya dapat diisi saat membuat akun, tidak muncul dalam respons/audit, tidak disimpan dalam draf/riwayat, dan dibersihkan saat formulir ditutup atau sesi berakhir.

Profil sendiri `/account/profile` dapat mengubah nama/surel/avatar tanpa izin administrasi pengguna. Status/peran/izin/kata sandi bukan atribut profil. Perubahan surel mengosongkan email_verified_at. Tidak membuka registrasi publik atau mengaktifkan fitur Fortify tambahan.

## Integritas dan tindakan

MutateUser menyatukan validasi, Policy, transaksi dan audit. Mutasi mengunci baris peran super-admin terlebih dahulu, kemudian target. Akun sendiri tidak dapat dinonaktifkan/dihapus, dan super-admin aktif terakhir dilindungi. VS-010 wajib mengikuti urutan kunci yang sama ketika mengubah peran. Pemeriksaan fungsional dan urutan kunci tersedia; bukan bukti beban/seluruh persaingan transaksi produksi.

Versi SHA-256 mencakup identitas/status/waktu pengubahan/penghapusan dan avatar terkini. Pengubahan, profil, penghapusan dan pemulihan memerlukan versi yang masih cocok; versi tertinggal ditolak dengan pesan muat ulang. Hapus hanya sementara dan harus dikonfirmasi, demikian pula pemulihan. Pemulihan mempertahankan status aktif sebelumnya, sehingga administrator perlu meninjau akses sebelum memulihkan akun yang dahulu aktif. Tidak ada penghapusan permanen.

Nonaktifkan pilihan menerima maksimal 100 ULID unik. Transaksi setiap unsur menghasilkan success/unchanged/failed; akun sendiri/target hilang/izin dicabut tetap gagal tanpa membocorkan datanya. Pilihan gagal dipertahankan dan perubahan yang masih terlihat disorot 1,5 detik. Akun nonaktif/terhapus kehilangan akses Web/Bearer pada permintaan berikutnya; token/sesi pengguna lain tidak dihapus massal oleh fitur ini.

Audit menyimpan selisih nama/surel/status/penghapusan yang diizinkan, aktor asli/efektif, sumber dan penanda critical. Tidak ada password/remember_token/jalur berkas. Linimasa mengakui users.created/updated/profile_updated/deleted/restored dan menampilkan label perubahan aman, tanpa menampilkan nilai identitas mentah. Impersonasi belum diaktifkan. Ekspor mencatat table_id yang benar.

## Avatar dan formulir

User memakai HasMedia dengan koleksi avatar pada media_private. Attach/replace/remove/download menggunakan ManageMediaAttachment yang sudah ada, termasuk kompensasi berkas/transaksi. Format JPEG/PNG/WebP maksimal 2 MiB dan 4096 piksel; URL unduhan terautentikasi terikat pengguna/media, private/no-store/nosniff, tanpa jalur cakram publik. Angka media tidak sah/terlalu besar ditolak 404. Soft delete mempertahankan media; unduhan terhenti dan dapat tersedia kembali setelah akun aktif dipulihkan.

Pemilik harus aktif sesuai kontrak Core/Media. Lepaskan avatar saat masih aktif sebelum menonaktifkan akun bila ingin menghapusnya; jika hanya dinonaktifkan, berkas tetap privat dan ditahan untuk pemulihan. Formulir membersihkan pilihan unggahan/penghapusan avatar yang belum disimpan ketika status dipilih Nonaktif. Avatar pada pembuatan oleh admin memerlukan users.update juga; hanya create tidak memberi hak media tambahan. Avatar_path lama bukan masukan bebas. API JSON/URL media generik tidak ditambahkan.

Draf identitas saja diingat per aktor/target/versi. Unggahan dan kata sandi hanya dalam memori komponen. Konfirmasi perubahan belum disimpan, validasi Indonesia, fokus, penantian, toast/sorotan dan kegagalan jaringan mengikuti komponen bersama. N membuat pengguna, E mengubah detail/profil, G → U membuka daftar, / mencari; Ctrl+K/? tetap dari registri. Panduan daftar/detail bergambar demo disimpan sebagai aset aplikasi public/guides; bukti pengembangan tetap di docsNusacore.

## Pengisi data dan kelanjutan

UserManagementPermissionSeeder dipanggil DatabaseSeeder dan idempoten memberi tujuh izin kode pada super-admin. UserManagementDemoSeeder terpisah, hanya local/testing, memverifikasi akun demo aktif/peran pengguna-demo, memberi tujuh izin pada peran tersebut tanpa menjadikannya super-admin, dan menambahkan 12 akun contoh nonaktif berdomain .test dengan kata sandi acak yang tidak dicetak. Akun contoh yang sudah ada, termasuk yang terhapus, tidak diatur ulang. Tidak ada migrasi/dependensi/rotasi/reset/log yang dihapus.

Empat API Identity tetap berlaku. A04 mengusulkan profile:write, users:read/create/update dan batas token 1–8 kemampuan; token lama tidak ditingkatkan otomatis. Jangan menerapkan kemampuan/rute API baru sebelum jawaban nyata atas permintaan persetujuan A04. Setelah disetujui, perbarui kontrak/OpenAPI/PLAN/APPROVAL/check-plan, implementasikan hanya lima operasi yang sudah berada pada matriks VS-009 dan uji risiko API yang terkait. Jangan mengulang bukti Web yang masih berlaku atau melanjutkan VS-010.
