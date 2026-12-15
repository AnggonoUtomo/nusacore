# AGENTS.md — Instruksi proyek turunan

Templat ini belum menjadi instruksi aktif. Salin ke AGENTS.md pada repo turunan dan ganti seluruh BELUM DIISI sesuai keputusan pengguna proyek.

- Nama aplikasi, organisasi dan tujuan: BELUM DIISI.
- Lokasi repo yang boleh diubah: BELUM DIISI. Repo/DB NusaCore sumber menjadi referensi, bukan tujuan perubahan.
- Cakupan modul dan alur bisnis saat ini: BELUM DIISI. Mulai dari satu alur yang dapat dipakai lengkap.
- Server/OS/domain mengikuti aplikasi; cocokkan spesifikasi dengan dokumentasi baseline NusaCore. Lingkungan aktual dan port milik proyek: BELUM DIISI.
- DB aplikasi dan DB uji: BELUM DIISI. Periksa DB_DATABASE/DB_URL dan path sebelum migrasi/seed/pemulihan; jangan reset data untuk memperbaiki tes.
- Kode bisnis di app/Modules/Kelompok/Modul; halaman mengikuti Pages/Kelompok/Modul; migrasi/seeder tetap pada modul pemilik. Pemetaan PSR-4 seeder harus cocok kapitalisasinya.
- Pertahankan fondasi auth/akses, super-system/super-admin, privasi sesi dan audit. Tidak memperluas API/izin atau fitur autentikasi tanpa kebutuhan proyek yang disetujui.
- Rahasia tidak masuk Git, props, draf, old input, audit, log atau bukti publik. Gunakan MailHog untuk uji lokal dan akun latihan yang dimiliki tugas.
- Gunakan komponen/token UI bersama dan bahasa Indonesia; terima hasil bisnis tersimpan dengan UI yang dapat digunakan.
- Jalankan pengujian yang relevan terhadap perubahan. Pertahankan bukti lulus yang sumber/lingkungannya masih sesuai, termasuk setelah interupsi.
- Sebelum menghentikan proses, cocokkan executable/path/port milik aplikasi. Jangan menghentikan layanan proyek lain.
- Commit/push/deploy serta tindakan destruktif mengikuti instruksi dan persetujuan pengguna yang berlaku pada proyek ini. Batas yang disepakati: BELUM DIISI.
- Simpan status pekerjaan, commit asal fondasi, perubahan skema dan batas bukti pada dokumentasi proyek. Pelaksana berikutnya melanjutkan hasil yang tersimpan.

Referensi pendukung: AGENTS_NusaCore.md, docsNusacore/implementation/PROJECT_INTEGRATION.md dan lembar integrasi proyek. Bila instruksi pengguna proyek mengubah keputusan fondasi, catat perubahan dan dampaknya dengan jelas.
