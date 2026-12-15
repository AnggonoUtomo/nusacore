# Pengendalian akses — Web

Web dan API selesai untuk cakupan ini. API TASK-022 ditutup 13 Desember 2026 sesuai A08; [laporan](tasks/TASK-022/REPORT.md), [kontrak](../blueprint/contracts/API-SYSTEM-001.md). GET /roles, /roles/{role}, /permissions, /permissions/effective; roles:read atau permissions:read sesuai operasi. Target pratinjau lain juga memerlukan izin melihat pengguna. Seluruh API memerlukan Bearer nyata, kemampuan DAN izin terkini serta modul aktif. Token lama tidak diperluas. Tidak ada API mutasi/ekspor baru.

## Penggunaan

Menu Role & permission mengikuti [mockup](https://nusacore-ui-review-ino-20261127.affectionatecrest3.chatgpt.site/): pratinjau di atas, tiga statistik, daftar peran kiri dan matriks kanan. Tambah peran membuka dialog nama ringkas seperti rujukan. Pilih peran untuk melihat/mengubah izin langsung di matriks, lalu Simpan izin. Bagian Kelola peran menyediakan perubahan nama dan konfirmasi penghapusan kosong di tempat. Tidak ada popup detail/edit peran. Kolom Lainnya memuat tindakan nyata di luar CRUD; tanda pisah berarti tidak terdaftar. Ekspor matriks simulasi pada mockup belum diimplementasikan sebagai kontrak baru.

Saring dan tampilan menyediakan pencarian minimal tiga karakter, paginasi serta tampilan pribadi melalui infrastruktur tabel bersama. N menambah peran, / membuka pencarian, Gâ†’R membuka ruang kerja, Gâ†’I daftar izin dan ? panduan bergambar. Daftar izin juga dapat dicari; entri lama tetap terlihat sebagai legacy tanpa diberikan sebagai opsi delegasi baru.

Pratinjau peran menguraikan izin terdaftar pada akun aktif hipotetis; pengguna dapat memiliki peran lain/izin langsung/pembatasan objek yang mengubah hasil. Pratinjau pengguna memakai izin efektif segar; akun nonaktif tanpa akses efektif. Mode pengguna memerlukan system.permissions.view dan hak melihat pengguna; pencarian nama minimum tiga karakter mengembalikan maksimal30 hasil dan target terpilih, hanya ID/nama. Pratinjau tidak mengubah sesi atau menggantikan keputusan server. Pilihan pratinjau dan matriks terpisah.

Detail pengguna menyediakan Atur peran untuk mode tambah/cabut/ganti; penugasan tidak mengaktifkan akun. Perubahan belum tersimpan dikonfirmasi sebelum navigasi. Konflik versi meminta muat ulang; pilihan tetap ada saat kesalahan jaringan/formulir. Data izin berubah pada permintaan berikutnya, termasuk Bearer yang masih memiliki kemampuan sesuai kontrak API lama.

## Kontrak dan pelaksanaan

Enam izin: system.roles.view/create/update/delete/assign dan system.permissions.view. RolePolicy/AccessRules/MutateRole/AssignUserRoles menegakkan guard Web, daftar izin terdaftar dan batas delegasi subset izin aktor. Menurut [A10](../blueprint/amendments/AMENDMENT-A10.md), super-system adalah administrator developer dengan seluruh izin fitur terdaftar; super-admin adalah admin aplikasi. Kedua peran hanya terlihat bagi super-system, termasuk profil, pilihan dan API. Hanya super-system dapat mengubah penugasan peran terlindungi. Peran inti selalu dilindungi, dengan tambahan konfigurasi pada config/access-control.php. Penghapusan tidak membuang pivot diam-diam, termasuk anggota yang terhapus sementara. Administrator aktif terakhir pada setiap tingkat tidak boleh kehilangan perannya. Penggantian daftar oleh admin biasa mempertahankan peran tersembunyi; ID tersembunyi yang dipaksakan ditolak.

Semua mutasi mengunci kedua peran administrator menurut ID terlebih dahulu, lalu target/daftar peran menurut ID, mengikuti MutateUser. Versi peran mencakup identitas/waktu/izin; versi penugasan mencakup target/status/peran beserta versinya. Audit kritis roles.created/updated/deleted/assigned dan permissions.synced memakai dua aktor, source web atau console. Audit gagal membatalkan transaksi. Spatie PermissionRegistrar dibersihkan sesudah mutasi; otorisasi memuat pengguna segar. Tidak ada migrasi/dependensi atau perluasan token.

| Rute Web bernama | Hasil |
|---|---|
| roles.index/store | GET/POST /system/access/roles |
| roles.show/update/destroy | GET/PATCH/DELETE /system/access/roles/{role} |
| permissions.index | GET /system/access/permissions |
| users.roles.update | PATCH /system/users/{user}/roles |
| access.self | GET /account/access, izin diri terbatas |
| access.preview | GET /system/access/users/{user}, pratinjau berizin |

Mutasi Web langsung Inertia/Ziggy ke aksi aplikasi, tanpa REST internal. Tampilan tabel system.roles/system.permissions memakai SavedTableViews privat. Ekspor/bulk peran/izin belum tersedia; pemalsuan URL ekspor ditolak.

Registri fondasi membaca manifest aktif UserManagement/AccessControl/LoginLog/AuditLog/Identity dan izin Core/Tables. Ini bukan penyelesaian registri modul penuh VS-015. CLI berikut hanya menyelaraskan definisi dan mempertahankan izin lama/penugasan:

```bash
php artisan nusacore:permissions-sync --dry-run
php artisan nusacore:permissions-sync
```

AccessControlPermissionSeeder mendaftarkan definisi dan memberikan enam izin baru kepada peran sistem. AccessControlDemoSeeder hanya lokal/testing, aditif pada peran demo yang diverifikasi, menambah Pembaca pengguna dan Operator akun bila belum ada, tanpa menimpa modifikasi contoh, membuat akun baru atau menjadikan demo super-admin. Jangan seed/reset sebagai ritual melanjutkan sesi.

Rujukan resmi: [Role permissions Spatie v8](https://spatie.be/docs/laravel-permission/v8/basic-usage/role-permissions), [pengelolaan cache](https://spatie.be/docs/laravel-permission/v8/advanced-usage/cache). Bukti penerimaan hanya pengembangan lokal; seluruh persaingan transaksi, p95 dan operasi produksi belum disertifikasi.

## Dua tingkat administrasi dan pemasangan

Pemasangan baru melalui nusacore:setup membuat akun developer pertama dengan super-system. Kedua peran selalu tersedia dari seed standar; tidak ada akun/kata sandi publik. Pemasangan ulang pada aplikasi lama mempertahankan admin yang sudah valid tanpa promosi otomatis. Setelah masuk sebagai developer, buat akun admin pada Pengguna, kemudian tetapkan super-admin lewat Atur peran. Admin aplikasi tetap dapat mengelola pengguna/peran biasa sesuai izin; peran administrasi tersembunyi hanya dikelola developer.

Untuk memilih developer pada aplikasi lama, pemilik aplikasi menjalankan pada server tepercaya, setelah memeriksa akun aktif yang benar:

```bash
php artisan nusacore:super-system developer@example.test --confirm
```

Perintah hanya menerima akun yang sudah ada; tidak membuat akun atau mengubah kata sandi. Peran sebelumnya dipertahankan. Perubahan diaudit sebagai roles.assigned dengan sumber console; gagal menyimpan audit membatalkan transaksi. Pengulangan tidak menggandakan penugasan/audit. --confirm adalah konfirmasi operator, bukan pengganti persetujuan pemilik aplikasi.

Gate akses penuh dibatasi pada kunci izin manifest aktif dan tanpa argumen objek. Policy kepemilikan/larangan tetap berlaku. Kemampuan token tidak diperluas, modul/fitur nonaktif tetap ditolak, administrator terlindungi tidak dapat menjadi target impersonasi. Profil sendiri tetap dapat diubah, tetapi manajemen akun administrator terlindungi membutuhkan developer. Peran inti tidak dapat diganti nama, diubah matriks izinnya atau dihapus melalui UI.

Rujukan penerapan Gate: [dokumentasi resmi Spatie](https://spatie.be/docs/laravel-permission/v8/basic-usage/super-admin). NusaCore membatasi pintasan tersebut agar tidak melampaui Policy objek.
