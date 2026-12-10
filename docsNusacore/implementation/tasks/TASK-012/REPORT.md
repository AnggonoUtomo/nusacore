# REPORT — Panduan dan Linimasa

Task ID: TASK-012
Vertical Slice: VS-008
Status: COMPLETE

Perintah pengujian dan hasil aktual: lima tes PHP baru/54 asersi lulus dalam tiga pemanggilan terarah, lima regresi/34 asersi serta tiga Node lulus; TypeScript/Pint/build klien 1.050 ms/SSR 496 ms lulus. Browser enam pemeriksaan awal dipertahankan dan 22 penutup lulus, empat ilustrasi aplikasi serta lima tangkapan bukti tersedia. Pengisi lokal dua kali idempoten dengan hash data terlindung tetap. Rincian perintah/kegagalan/batas pada [EVIDENCE](EVIDENCE.md).

Gerbang penerimaan G01–G09: G01 batas AuditLog/ApplicationShell dan Web Inertia/Ziggy tetap; G02 tanpa migrasi dan pengisi izin idempoten; G03 izin system.audit.view/cakupan aktor/penolakan/revokasi lulus; G04 panduan konteks dan linimasa kejadian nyata bekerja; G05 gambar/contoh/pintasan/fokus/keadaan/tema/320 piksel lulus; G06 build/HTML SSR/hidrasi tanpa galat lulus; G07 representasi dua aktor/perubahan disaring dan audit/log tidak dihapus; G08 PLAN/persetujuan nyata/pemeriksaan/laporan/serah terima tersedia; G09 empat operasi API sebelumnya dipertahankan, tidak menambah endpoint. Tidak mengklaim fitur masa depan atau kesiapan produksi sudah selesai.

BR-094/095 serta NFR-001/003/006–009/015 terpenuhi dalam cakupan VS-008, dengan BR-065–067/069 sebagai aturan audit pendukung. NC-UI-008/009 selesai; CT-013 hanya konsumen baca terbatas di dasbor. Panduan empat komponen Inertia memiliki gambar demo nyata, langkah/contoh berizin, pengganti gambar gagal dan pintasan dari registri bersama. Pemicu mengambang, ? dan palet tetap menggunakan panel yang sama.

NusaActivityTimeline menampilkan paling banyak sepuluh aktivitas terbaru yang melibatkan akun masuk, dengan Gate/Policy, dua aktor, waktu WIB, sumber dan perubahan yang diizinkan. Jenis kejadian dan atribut dibatasi, bukan JSON mentah. Akun tanpa izin tidak menerima baris; UI juga mengikuti izin terbaru pada respons parsial. Keadaan kosong/tanpa akses/memuat/gagal/coba lagi tersedia; koneksi gagal mempertahankan data terakhir.

Manifest/penyedia AuditLog, ActivityTimelinePolicy, OwnActivityTimeline/ActivityPresentation, seeder izin/demo, ShellController/UiAuthorization serta komponen/tipenya menjadi perubahan utama. Tidak ada migrasi/dependensi/API atau perubahan kredensial. ActivityPermissionSeeder memberi izin pada super-admin; ActivityDemoSeeder terpisah hanya local/testing memberi izin kepada peran demo yang diverifikasi, tanpa akun/audit palsu. Pembacaan tetap aktivitas sendiri. [Panduan pengembang](../../GUIDES_AND_ACTIVITY.md) menjelaskan pola dan batasnya.

Dua aktor berbeda/konteks sesi dibuktikan dengan perlengkapan testing transaksional dan SSR, bukan impersonasi aktif di lokal. Browser revokasi memakai simulasi props; hak DB lokal tidak dicabut dan penolakan server diuji terpisah. Ruang kerja audit penuh, retensi/API audit dan alur impersonasi tetap VS-013/014. Helper browser awal gagal menunggu dokumen baru setelah enam pemeriksaan lulus; penantian diperbaiki dan skenario panduan dilanjutkan tanpa mengulang bagian linimasa yang masih berlaku. Tidak ada kegagalan produk tersisa yang diketahui dalam cakupan ini.

Data akhir: sembilan migrasi, pengguna 1/peran 2/izin 6/notifikasi 26, view/token/media/jobs/failed_jobs 0, audit 22/login 106; testing kosong. Tema light/default/tidak terlipat. SSR lokal 13715 menggunakan bundel baru setelah verifikasi pemilik; port proyek lain/log lama tidak disentuh. Layanan OS terkelola, p95/TLS/cadangan produksi belum dibuktikan. Pemulihan selektif mengikuti WORKTREE_BEFORE; izin baru pada demo dapat dicabut tanpa menghapus audit atau hak lainnya.

Commit/push belum dilakukan: instruksi pengguna mengizinkan TASK-012, tanpa pengiriman otomatis. HEAD terakhir 3086be8. Kandidat berikutnya TASK-013/VS-009 Manajemen Pengguna; belum dimulai/disetujui. Tidak ada sisa implementasi TASK-012.

## Pengiriman dan kelanjutan — 10 Desember 2026

Pengguna menginstruksikan “commit push lalu lanjut task berikutnya.” Hasil TASK-012 dikomit melalui `6ac04b1538464da01f2a51dab4f01f9ef80f495b` dan push origin/main berhasil. Pemeriksaan staging/check-report/Git lulus tanpa nilai rahasia atau berkas lokal terlarang. Data dan pengujian aplikasi yang masih berlaku tidak diulang. Instruksi yang sama mengizinkan TASK-013/VS-009 berikutnya; PLAN/APPROVAL tersendiri disiapkan sebelum kode. Status belum dikirim pada laporan awal bersifat historis.
