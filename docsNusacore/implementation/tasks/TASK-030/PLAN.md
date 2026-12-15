# PLAN — Dua tingkat administrasi dan visibilitas peran

Task ID: TASK-030
Vertical Slice: VS-010
Status: DISETUJUI MELALUI INSTRUKSI PENGGUNA, 13 Desember 2026.

Pemetaan: BR-021–030 (pengendalian akses), BR-031–040 (pengguna), BR-043/047 (impersonasi), aturan otorisasi bersama, NFR-017/018/019, kontrak peran/penugasan dan API-SYSTEM-001; penegasan A10 menggantikan kedudukan super-admin tunggal. Tidak menambah VS atau titik akhir API.

Instruksi nyata pengguna: super-system bagi administrasi developer, akses seluruh fitur; super-admin bagi admin aplikasi; kedua nama/peran hanya terlihat bagi pengguna super-system. Super-admin juga tidak melihat namanya sendiri. Nama kanonis super-system; role-supersystem pada akhir instruksi menunjuk peran yang sama.

Cakupan: aturan domain bersama untuk visibilitas dan delegasi, daftar/detail/statistik/pilihan peran Web/API, pratinjau izin/alasan dan profil, penugasan tersembunyi yang tidak boleh terhapus diam-diam, perlindungan mutasi akun developer, impersonasi serta administrator aktif terakhir masing-masing tingkat. Akses penuh hanya izin fitur terdaftar melalui Gate; Policy objek, akun aktif, kemampuan token, modul/fitur aktif dan pembatasan impersonasi tetap. Peran sistem tidak dapat diganti nama/dihapus melalui UI.

Pemasangan/seeder membuat kedua peran tanpa akun/kata sandi publik. Pemasangan baru membuat administrator developer pertama; instalasi lama tidak menaikkan admin otomatis. Sediakan CLI eksplisit dan diaudit untuk penetapan developer pada akun yang dipilih pengguna, tanpa mengubah kata sandi. Pengguna mengoreksi akun menjadi anggono@gmail.com dan mengizinkan pembuatan akun baru dengan kata sandi aplikasi yang tersedia pada .env. Pembuatan satu akun lokal ini dan penetapan developer diaudit; akun lama/kata sandinya tetap. Tidak melakukan seed demo/reset/migrasi skema sumber.

Berkas terdampak: AccessControl Domain/Policies/Providers/Actions/Queries/Console/database/seeders; UserManagement Policy/MutateUser/CreateFirstAdministrator; shell profil; Impersonation Policy; root seeder; tes otorisasi dan pemasangan relevan; A10, kontrak/panduan aktif, laporan/status/serah terima. Bentuk UI yang ada tetap, data berasal dari server; rujukan browser diperiksa sebelum penyesuaian antarmuka.

Risiko: jalan pintas Gate melewati Policy, admin biasa menaikkan hak, nama/ID/count peran bocor melalui partial/API/pratinjau, replace menghapus peran tersembunyi, akun developer diambil alih melalui perubahan email, administrator terakhir kehilangan akses, CLI memilih akun keliru. Mitigasi: batas izin Gate yang sempit, kueri tersaring sebelum pagination, penolakan penugasan ID tersembunyi, penugasan tersembunyi dipertahankan, penguncian dua peran dalam urutan tetap, Policy mutasi akun, audit transaksi, penetapan akun eksplisit.

Bukti: tulis pengujian gagal terlebih dahulu pada DB nusacore_testing dengan transaksi; lanjut pemeriksaan otorisasi Web/API/partial/profil/penugasan/last-admin/impersonasi dan setup/seeder yang terdampak. Gunakan kembali bukti TASK-029 yang tidak berubah; tidak mengulang seluruh suite. Pemeriksaan Pint/sintaks dan browser terarah; build klien/SSR hanya bila sumber frontend berubah atau bundle perlu diperbarui. Tidak ada dependensi baru atau perubahan .env. Commit/push TASK-029 telah selesai 402c6a8; hasil fitur ini tidak dikirim tanpa instruksi pengiriman berikutnya.
