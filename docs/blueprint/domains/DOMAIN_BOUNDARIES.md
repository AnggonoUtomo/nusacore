# Batas Tanggung Jawab Domain

| Pengenal teknis | Tanggung jawab |
|---|---|
| `Application Shell` | Kerangka antarmuka: tata letak, navigasi, tema, notifikasi, preferensi tampilan |
| `Identity` | Sesi masuk/keluar, kebijakan sesi dan pemeriksaan akun aktif |
| `UserManagement` | Data identitas pengguna, siklus hidup akun, avatar, penghapusan sementara |
| `AccessControl` | Definisi izin, pengelolaan peran melalui UI, keputusan otorisasi |
| `GlobalSettings` | Registri pengaturan bertipe, nilai bawaan, visibilitas |
| `Impersonation` | Pergantian identitas sementara yang diaudit, hanya melalui Web |
| `AuditLog` | Riwayat perubahan yang tidak dapat diedit dan dua aktor; tidak menentukan otorisasi |
| `LoginLog` | Peristiwa autentikasi dan penyamaran identitas |
| `ModuleRegistry` | Manifest, penemuan modul dan dependensi; bukan pemilik data bisnis tiap modul |
| `SystemHealth` | Pemeriksaan keadaan operasional |

Struktur modul mengikuti `app/Modules/System/<Module>` dan dapat dikembangkan ke `app/Modules/Academic/<Module>` atau `app/Modules/Laboratory/<Module>`. Bagian internal yang digunakan meliputi `Application/{Actions,Queries,DTOs}`, `Domain/{Rules,Contracts}`, `Infrastructure/Persistence`, `Http/{Web,Api/V1,Requests,Resources}`, `Policies`, `Providers`, `Database/{Migrations,Factories,Seeders}`, `Routes`, `Tests`, dan `module.php`. Jangan membuat direktori yang tidak digunakan.

Pengendali HTTP tetap tipis; lapisan aplikasi mengoordinasikan transaksi dan otorisasi. Aturan domain tidak bergantung pada HTTP/React. Modul berkomunikasi melalui kontrak aplikasi, layanan publik, atau peristiwa yang terdokumentasi; jangan mengubah tabel domain lain secara langsung. Abstraksi repositori hanya dibuat bila ada kebutuhan nyata. Web dan REST berbagi aksi/kueri serta aturan bisnis pada satu PostgreSQL.

Manifest `module.php` memuat `key`, `namespace`, `name`, `version`, penyedia layanan, sumber rute, navigasi, izin, dependensi, kapabilitas/penanda fitur, serta integrasi kesehatan. Penemuan harus deterministik dan dapat disimpan dalam tembolok; pembaruan tembolok terdefinisi. Validasi manifest/dependensi sebelum pemuatan. Jangan menjalankan kode modul dinamis yang tidak dipercaya; penonaktifan modul/menu tidak boleh melewati Policy/Gate. Migrasi modul dijalankan secara tegas dan idempoten.
