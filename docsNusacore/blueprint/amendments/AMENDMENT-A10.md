# Amendemen A10 — Administrasi developer dan admin aplikasi

Status: DISETUJUI melalui instruksi langsung pengguna 13 Desember 2026. Pelaksanaan [TASK-030](../../implementation/tasks/TASK-030/PLAN.md), [persetujuan](../../implementation/tasks/TASK-030/APPROVAL.md).

Nama kanonis peran developer adalah `super-system`; peran admin aplikasi adalah `super-admin`. A10 menggantikan kedudukan super-admin sebagai satu-satunya administrator pada aturan pengendalian akses sebelumnya, termasuk BR-021–030, CT-006–009 dan pemasangan A02. Tidak menambah ID BR/NFR/CT/ADR/VS, izin atau titik akhir REST.

Pengguna aktif dengan super-system memperoleh seluruh izin fitur dari manifest aktif melalui Gate. Ini bukan pintasan seluruh Policy: kepemilikan sumber daya, akun nonaktif/terhapus, modul dan fitur nonaktif, kemampuan Bearer, pembatasan impersonasi serta perlindungan administrator terakhir tetap diperiksa. Izin tidak terdaftar tidak diberikan berdasarkan nama peran. Modul turunan mengikuti manifest/Policy yang sama.

Kedua peran hanya terlihat oleh pemilik super-system. Pemilik super-admin juga tidak melihat peran super-admin, termasuk pada profil sendiri. Daftar/detail/total/statistik/pilihan penugasan/pratinjau/alasan izin Web/API disaring di server; URL langsung untuk peran tersembunyi menghasilkan 404. Nama peran tersembunyi tidak dikirim sebagai data antarmuka. Akun pengguna tetap dapat dilihat sesuai izin; menyembunyikan peran tidak menyembunyikan identitas semua pemiliknya.

Hanya super-system dapat menetapkan/mencabut peran terlindungi. Admin aplikasi mengelola peran biasa sesuai izin delegasinya. Penggantian daftar peran biasa mempertahankan peran tersembunyi; ID peran tersembunyi yang dipaksakan ditolak. Nama/perizinan inti/penghapusan peran terlindungi tidak dapat diedit melalui UI. Akun administrator terlindungi hanya dapat diubah/dihapus/dipulihkan melalui manajemen pengguna oleh developer; profil sendiri tetap dapat diperbarui sesuai aturan profil. Kedua peran dilarang sebagai target impersonasi.

Administrator aktif terakhir untuk masing-masing tingkat tidak dapat kehilangan perannya atau dinonaktifkan/dihapus. Mutasi mengunci kedua peran menurut ID sebelum akun/penugasan dan menyimpan audit kritis dalam transaksi.

Seeder membuat dua peran, tanpa akun/kata sandi publik. Pemasangan baru membuat developer pertama dengan super-system; developer dapat membuat admin aplikasi melalui halaman Pengguna dan Atur peran. Pemasangan lama yang sudah mempunyai administrator valid tetap dipertahankan, tanpa promosi otomatis. CLI nusacore:super-system memerlukan email akun aktif yang sudah ada dan --confirm; penetapan aditif, diaudit, aman diulang, tanpa mengubah kata sandi. Akun sumber hanya ditetapkan sesuai pilihan eksplisit pengguna.
