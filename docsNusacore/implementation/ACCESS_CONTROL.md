# Pengendalian akses — Web

Web dan API selesai untuk cakupan ini. API TASK-022 ditutup 13 Desember 2026 sesuai A08; [laporan](tasks/TASK-022/REPORT.md), [kontrak](../blueprint/contracts/API-SYSTEM-001.md). GET /roles, /roles/{role}, /permissions, /permissions/effective; roles:read atau permissions:read sesuai operasi. Target pratinjau lain juga memerlukan izin melihat pengguna. Seluruh API memerlukan Bearer nyata, kemampuan DAN izin terkini serta modul aktif. Token lama tidak diperluas. Tidak ada API mutasi/ekspor baru.

## Penggunaan

Menu Role & permission mengikuti [mockup](https://nusacore-ui-review-ino-20261127.affectionatecrest3.chatgpt.site/): pratinjau di atas, tiga statistik, daftar peran kiri dan matriks kanan. Tambah peran membuka dialog nama ringkas seperti rujukan. Pilih peran untuk melihat/mengubah izin langsung di matriks, lalu Simpan izin. Bagian Kelola peran menyediakan perubahan nama dan konfirmasi penghapusan kosong di tempat. Tidak ada popup detail/edit peran. Kolom Lainnya memuat tindakan nyata di luar CRUD; tanda pisah berarti tidak terdaftar. Ekspor matriks simulasi pada mockup belum diimplementasikan sebagai kontrak baru.

Saring dan tampilan menyediakan pencarian minimal tiga karakter, paginasi serta tampilan pribadi melalui infrastruktur tabel bersama. N menambah peran, / membuka pencarian, G→R membuka ruang kerja, G→I daftar izin dan ? panduan bergambar. Daftar izin juga dapat dicari; entri lama tetap terlihat sebagai legacy tanpa diberikan sebagai opsi delegasi baru.

Pratinjau peran menguraikan izin terdaftar pada akun aktif hipotetis; pengguna dapat memiliki peran lain/izin langsung/pembatasan objek yang mengubah hasil. Pratinjau pengguna memakai izin efektif segar; akun nonaktif tanpa akses efektif. Mode pengguna memerlukan system.permissions.view dan hak melihat pengguna; pencarian nama minimum tiga karakter mengembalikan maksimal30 hasil dan target terpilih, hanya ID/nama. Pratinjau tidak mengubah sesi atau menggantikan keputusan server. Pilihan pratinjau dan matriks terpisah.

Detail pengguna menyediakan Atur peran untuk mode tambah/cabut/ganti; penugasan tidak mengaktifkan akun. Perubahan belum tersimpan dikonfirmasi sebelum navigasi. Konflik versi meminta muat ulang; pilihan tetap ada saat kesalahan jaringan/formulir. Data izin berubah pada permintaan berikutnya, termasuk Bearer yang masih memiliki kemampuan sesuai kontrak API lama.

## Kontrak dan pelaksanaan

Enam izin: system.roles.view/create/update/delete/assign dan system.permissions.view. RolePolicy/AccessRules/MutateRole/AssignUserRoles menegakkan guard Web, daftar izin terdaftar dan batas delegasi subset izin aktor. Nama bukan jalan pintas hak super-admin. Peran terlindungi dikonfigurasi di config/access-control.php; hanya aktor super-admin boleh mengubah penugasannya. Penghapusan tidak membuang pivot diam-diam, termasuk anggota yang terhapus sementara. Admin aktif terakhir tidak boleh kehilangan perannya.

Semua mutasi mengunci peran super-admin terlebih dahulu, lalu target/daftar peran menurut ID, mengikuti MutateUser. Versi peran mencakup identitas/waktu/izin; versi penugasan mencakup target/status/peran beserta versinya. Audit kritis roles.created/updated/deleted/assigned dan permissions.synced memakai dua aktor, source web atau console. Audit gagal membatalkan transaksi. Spatie PermissionRegistrar dibersihkan sesudah mutasi; otorisasi memuat pengguna segar. Tidak ada migrasi/dependensi atau perluasan token.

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
