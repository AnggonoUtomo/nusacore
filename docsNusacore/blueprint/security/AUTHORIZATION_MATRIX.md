# Matriks Otorisasi dan Aturan Tetap

Kunci izin berikut adalah pengenal teknis dan tidak diterjemahkan. Notasi gabungan seperti `system.users.create/update` merangkum izin berbeda untuk tiap tindakan; notasi tersebut bukan satu kunci izin harfiah.

| Operasi | Pemeriksaan sisi server | REST API v1 | Saat impersonasi |
|---|---|---|---|
| Melihat profil sendiri | Pemilik akun | Diizinkan | Baca sesuai kebijakan |
| Melihat/menerbitkan/mencabut token sendiri | `system.tokens.view`, `system.tokens.create`, `system.tokens.revoke` sesuai tindakan; pemilik untuk pencabutan | Kemampuan tokens:read/create/revoke DAN Policy; lihat API-AUTH-001 | Dilarang saat VS-014 diterapkan |
| Mengubah profil sendiri | Pemilik akun | Diizinkan | Hanya bila tercantum dalam daftar izin tindakan |
| Membuat/mengubah pengguna | `system.users.create/update` | Diizinkan dengan izin | Tulis ditolak kecuali dalam daftar izin tindakan |
| Hapus/pulihkan pengguna | `system.users.delete/restore` | Tidak | Dilarang |
| Menetapkan peran | `system.roles.assign` | Tidak | Dilarang |
| Mengelola peran | `system.roles.create/update/delete` | Tidak | Dilarang |
| Pratinjau izin | `system.permissions.view` atau aturan terbatas untuk diri sendiri | Diizinkan terbatas | Baca sesuai kebijakan |
| Mengubah pengaturan | `system.settings.update` | Tidak | Pengaturan keamanan dilarang |
| Melihat log audit/masuk | `system.audit.view` / `system.login_logs.view` | Baca terbatas | Sesuai kebijakan |
| Mulai/berhenti impersonasi | `system.impersonation.start` dan sesi sah | Tidak | Sesi bertingkat dilarang |
| Kesehatan/metadata modul | `system.health.view` dan izin melihat pada tingkat modul | Baca minimum | Tetap diperiksa |
| Ekspor/tindakan massal | Izin khusus sumber daya dan setiap baris | Tidak secara umum | Daftar izin tindakan dan kebijakan |
| Mengubah penanda fitur A02 | `system.features.update` dan kunci yang dapat disunting | Tidak | Tidak boleh melewati keamanan |
| Mengakses media privat A02 | Policy sumber daya pemilik | Hanya jalur yang disetujui | Tetap memakai Policy |

Policy/Gate merupakan mekanisme otorisasi Laravel pada server. Pengendali tampilan berbasis izin hanya mengatur antarmuka. Kemampuan token mempersempit izin pengguna; kemampuan dan izin pengguna harus diperiksa bersamaan. Perubahan peran/izin berlaku pada permintaan berikutnya, termasuk API. Super-admin aktif terakhir dilindungi dari penghapusan atau pencabutan akses yang mengunci administrasi.

Pengguna nonaktif atau terhapus sementara tidak dapat masuk. Impersonasi memerlukan alasan, menolak diri sendiri/target nonaktif/terhapus/lebih berhak, berakhir paling lambat 15 menit, serta menampilkan identitas dan tombol berhenti. Tindakan keamanan, kata sandi, peran/izin, dan hapus pengguna dilarang. Audit menyimpan aktor asli/efektif tanpa rahasia.

Akses efektif fitur memerlukan modul aktif DAN penanda fitur aktif DAN Policy/Gate mengizinkan. Pengubahan penanda memerlukan izin tersendiri, kunci terdaftar, audit, dan penyegaran tembolok. Pemasangan hanya melalui CLI berwenang dengan konfirmasi sebelum perubahan. Diagnostik hanya-baca, berizin, dan menyamarkan rahasia. Tidak ada titik akhir REST baru untuk A02. Penghapusan log kritis memerlukan persetujuan administrasi terpisah.

A10 menggantikan kedudukan admin tunggal: super-system untuk developer, super-admin untuk admin aplikasi; kedua peran hanya terlihat bagi super-system. Akses penuh hanya izin fitur, dengan Policy objek dan kemampuan token tetap. Administrator aktif terakhir dilindungi pada setiap tingkat. Lihat [A10](../amendments/AMENDMENT-A10.md).
