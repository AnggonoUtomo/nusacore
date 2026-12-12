# REPORT — Impersonasi Web

Task ID: TASK-019
Vertical Slice: VS-014
Status: COMPLETE

12 Desember 2026 (Asia/Jakarta). TASK-018 sudah dikomit/dikirim 2300c3e sesuai instruksi pengguna, kemudian satu langkah TASK-019 dilaksanakan. Impersonasi Web selesai lokal; hasil TASK-019 belum dikomit/dikirim dan TASK-020 tidak dimulai. VS-014 tidak mempunyai kontrak API; pekerjaan API VS lain tetap ditunda A07.

Pemetaan BR-041–050/067/073/076/084/088–095; NFR-001–009/011/013/015/018–020; CT-002/011/012; ADR-001–004/007/011/012/014–019/021/023. PLAN/APPROVAL/check-plan merekam cakupan dan instruksi nyata pengguna.

## Hasil

Modul Impersonation menyediakan formulir pada halaman sesuai mockup, tiga ringkasan, kebijakan, riwayat operator dengan tabel bersama, palet/panduan bergambar dan spanduk global untuk berhenti. Baca saja bawaan; satu-satunya mutasi terdaftar adalah penandaan notifikasi massal dengan izin kedua aktor dan audit transaksional. Preferensi tampilan selama impersonasi hanya lokal. Token termasuk metadata, profil/avatar, peran/keamanan, ekspor dan mutasi lainnya ditutup server serta diselaraskan dengan UI.

Target harus aktif, tidak terhapus, bukan diri sendiri/super-admin, serta seluruh izinnya berada dalam izin operator. Guard sesi menyimpan operator; target efektif hanya per permintaan dan dipulihkan sesudah respons. Binding HMAC, rotasi sesi/CSRF, clearHistory dan privasi lintas akun tetap berlaku. Pemeriksaan izin/TTL/modul diulang sebelum handler, sesi bertingkat ditolak, masa berlaku maksimal 15 menit tanpa perpanjangan. Stop/logout/kedaluwarsa aman dan idempoten; aksi tidak sah tidak diteruskan sebagai operator. Penjadwal menutup penanda tanpa menghapus riwayat.

Alasan 10–500 karakter bermakna disimpan terenkripsi, tidak menjadi pencarian atau isi audit/log. Formulir mempunyai metode POST eksplisit sebelum hidrasi. Audit kritis mencatat dua aktor dan sesi; kegagalan audit membatalkan mulai/akhir/tulis terkontrol. Migrasi aditif mempertahankan referensi historis dan offset zona waktu PostgreSQL. Daftar target memuat izin/peran bersama untuk menghindari kueri per akun.

Perintah pengujian dan hasil aktual: 15 skenario fitur unik Impersonation lulus secara terarah; 11 regresi relevan lulus (auth/logout 4, otorisasi UI 4, ekspor/audit Log Masuk 2, notifikasi massal 1), serta satu tes panduan. Kegagalan awal fixture sesi, offset waktu dan jalur API dicatat, lalu hanya kasus gagal diperbaiki/diulang. Satu kasus riwayat/daftar target diulang sesudah pemuatan izin dirapikan, lulus 26 asersi. Tipe, Pint terdampak, build klien/SSR dan render server lulus. Narasi dasbor dan POST formulir memerlukan build akhir baru; bukti sumber yang tidak terdampak tetap dipakai. Perintah lengkap/hasil tersedia di EVIDENCE.md dan berkas mentahnya. Tidak menjalankan suite keseluruhan.

Browser Chrome DevTools membuktikan satu sesi baca saja nyata, identitas target, spanduk/timer, tema lokal tanpa PATCH preferensi, stop dan Back memulihkan operator tanpa target lama, serta riwayat selesai. Palet mengeksekusi fokus alasan, / memfokuskan pencarian di luar masukan, panduan mengambang memuat gambar nyata. Workspace 320/768/1440 tidak meluber; pada 320 dokumen 305, formulir 237, tabel 269/640 piksel menggulir di wadahnya. Spanduk gelap 320 mempertahankan tombol stop setinggi 44 piksel. Konsol akhir tidak memuat galat/peringatan. Pintasan ? tidak dihitung sebagai bukti browser baru karena Shift+/ alat membuka palet; pemicu panduan dan infrastruktur pintasan yang sudah lulus dipertahankan.

Gerbang penerimaan G01–G09: G01 modul/Inertia/rute Ziggy lulus; G02 migrasi aditif up/down/up terisolasi/preservasi lulus; G03 aturan target/izin/binding/penolakan mutasi lulus; G04 mulai/akhir/TTL/logout/riwayat/tulis terkontrol lulus; G05 mockup/responsif/palet/panduan lulus; G06 tipe/build klien-SSR/render/hidrasi browser lulus; G07 audit kritis dua aktor/enkripsi/rollback lulus; G08 rencana/persetujuan/laporan/bukti/serah terima dan pemeriksaan struktur laporan tersedia; G09 lulus sebagai kontrak tanpa API: tidak ada endpoint impersonasi dan autentikasi Bearer yang tersedia tetap wajib, tanpa perluasan kemampuan token. API VS-010/011/012/013 tetap PARTIAL sesuai A07.

## Preservasi dan batas

Runtime akhir: 13 migrasi, 15 pengguna, 4 peran, 27 izin, 15 pengaturan, 26 notifikasi, 1 media, 72 audit dan 131 Log Masuk; satu sesi impersonasi sudah selesai, token/tampilan/antrean/gagal kosong. Tambahan audit satu sinkronisasi izin dan dua kejadian sesi nyata. Semua digest .env, akun/kredensial, preferensi, notifikasi dan prefix log lama sama. Basis data pengujian kosong. Tidak reset, rotasi, seed keseluruhan atau menghapus log/media.

SSR port 13715 dan pekerja queue:work tersembunyi dipulihkan setelah interupsi; SSR dimuat ulang terarah setelah bundle berubah dengan pemilik absolut diverifikasi. PID aktual dalam RUNTIME.json; 13714 tidak disentuh. Browser ditinggalkan 1440/light/quartz sebagai operator pada /system/impersonation, formulir kosong/panduan tertutup. Penjadwal OS, HTTPS/beban produksi dan konkurensi ekstrem belum dibuktikan. Pilihan awal target dibatasi 100 akun sah dari 200 kandidat aktif pertama; pencarian target skala besar belum tersedia. Detail pengoperasian pada ../../IMPERSONATION.md. Jangan menghapus audit/sesi sebagai cara membatalkan fitur.
