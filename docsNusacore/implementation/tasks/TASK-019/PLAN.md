# PLAN — Impersonasi Web

Task ID: TASK-019
Vertical Slice: VS-014
Status: APPROVED sesuai instruksi kelanjutan pengguna.
Versi: 1, 12 Desember 2026 (Asia/Jakarta).

Instruksi pengguna “commit/push dulu bro, kemudian ke pekerjaan selanjutnya” mengizinkan pengiriman TASK-018 (2300c3e) kemudian satu VS berikutnya, Impersonasi Web. Tidak mengerjakan VS-015 atau memperluas API; A07 tetap berlaku. VS-014 memang tidak mempunyai API: G09 dibuktikan dengan ketiadaan jalur impersonasi dan penolakan akses token saat impersonasi, bukan pembangunan API.

Pemetaan BR-041–050/067/073/076/084/088–095; NFR-001–009/011/013/015/018–020; CT-002/011/012; ADR-001–004/007/011/012/014–019/021/023. Ikuti kontrak basis data, otorisasi dan komponen. Mockup Impersonation diperiksa langsung: formulir target/alasan/mode pada halaman, tiga statistik, kebijakan, riwayat dan spanduk dengan tombol kembali. Tidak menambah popup awal. Narasi Indonesia dan ikon berwarna mengikuti komponen bersama.

## Kontrak keamanan dan implementasi

Modul System/Impersonation dengan manifest/provider/Policy, model sesi, aksi mulai/akhir, konteks per permintaan, middleware dan kueri Web. GET /system/impersonation, POST mulai/berhenti. Izin system.impersonation.start juga membatasi riwayat milik operator sendiri. Target aktif/tidak terhapus/bukan diri sendiri/bukan super-admin; semua izin target harus dapat didelegasikan operator saat ini. Pemeriksaan diulang setiap permintaan. Alasan 10–500 karakter bermakna, disimpan terenkripsi pada tabel sesi; jangan menaruh alasan mentah pada audit/log.

Guard sesi tetap menyimpan ID operator asli; target hanya menjadi identitas efektif di memori permintaan. Tidak memanggil login target atau membuat token. Marker ULID hanya pada sesi server; binding HMAC ID sesi pada client_context, tanpa kuki/token/agen mentah. Mulai/akhir meregenerasi ID sesi dan CSRF serta membersihkan riwayat Inertia. Permintaan Web diserialkan melalui session blocking Laravel agar start/stop dan penulisan tidak saling menimpa sesi; akun API Bearer tetap terpisah. Konteks dibersihkan dan guard asli dipulihkan setelah respons, termasuk kegagalan. History privat lintas tab yang sudah ada tetap menyembunyikan identitas lama saat aktor berubah.

Kedaluwarsa dari pengaturan security.impersonation.max_minutes dengan batas keras 15 menit; tidak diperpanjang. Sesi bertingkat ditolak. Akun/modul/izin dicabut atau target lebih berhak menghentikan sesi dengan aman sebelum handler; permintaan mutasi setelah penghentian tidak dijalankan sebagai operator. Stop mengambil marker server, bukan ID klien, idempoten dan tetap tersedia tanpa hak target. Logout mengakhiri impersonasi dahulu lalu Fortify mengakhiri sesi asli. Penjadwal menutup sesi kedaluwarsa secara idempoten tanpa penghapusan.

Mode read_only bawaan; controlled_write hanya mengizinkan notifications.bulk-read. Wajib izin bulkRead pada operator DAN target, kepemilikan setiap notifikasi oleh target, audit dua aktor dan referensi sesi dalam transaksi. Tindakan lain tertutup: profil/avatar/pengguna, keamanan/peran/pengaturan/penanda, token (termasuk lihat), ekspor, preferensi tersimpan dan tampilan tersimpan. UI mengikuti pembatasan ini. Preferensi tampilan boleh disesuaikan lokal selama impersonasi tanpa menyimpan ke akun target. Model ability dan izin UI disaring; middleware server tetap sumber penolakan utama. Jalur baca/form sensitif yang dilarang ditutup, API tidak memakai marker Web.

## Data dan berkas terdampak

Migrasi aditif impersonation_sessions (ULID, dua FK users restrict, reason terenkripsi, started/expires/ended/ended_reason, client_context JSONB), indeks original_actor_id/ended_at dan expiry. Referensi audit sesi historis tidak diberi FK yang membatalkan catatan lama. Down/up hanya pada nusacore_testing, runtime hanya migrasi baru. Seeder izin aditif untuk super-admin dan peran demo yang sah, tanpa akun/kata sandi baru atau sesi aktif palsu. Riwayat contoh berasal dari penerimaan mulai/stop nyata; seed diulang tidak menambah sesi. Tidak reset/rotasi kredensial/hapus log/media atau seed keseluruhan.

Integrasi FoundationServiceProvider, ModuleAvailability, PermissionRegistry, bootstrap middleware/urutan, HandleInertiaRequests/ShellState/UiAuthorization, TokenPolicy, UserPolicy, RecordTableAudit, palet/panduan, profil, preferensi lokal dan ApplicationLayout. Hanya penulis audit tindakan yang diizinkan perlu konteks dua aktor; mutasi modul lain tetap ditolak sebelum handler. Spanduk global menampilkan target/operator, mode, waktu tersisa dari kedaluwarsa server, stop dan peringatan tindakan. Seluruh halaman memakai identitas efektif dan menu sesuai izin target. Riwayat memakai tabel bersama tanpa ekspor, milik sendiri, periode terbatas dan paginasi/tampilan pribadi saat tidak berimpersonasi.

## Verifikasi dan batas

Simpan baseline/digest data sebelum perubahan. Tes merah izin rute sebelum kode; tes terarah target/permission/alasan/nested/TTL/revocation/binding/sesi-cookie/CSRF/stop berulang/logout, deny mutasi/token/API, satu tulis massal dua aktor/rollback, cakupan riwayat, seed dan sesi berakhir otomatis. Regresi khusus auth/logout/privasi/notification/table audit/otorisasi UI yang berubah. Satu build klien/SSR, tipe/Pint terdampak, SSR dan browser mulai baca-saja/target/banner/stop/kembali/riwayat/panduan/320–1440/gelap/konsol. Pertahankan bukti lulus, ulang hanya kegagalan/sumber terdampak. Tidak menjalankan suite keseluruhan atau sengaja menunggu 15 menit jika tes waktu terkontrol sudah membuktikan batas.

Gunakan SSR NusaCore port 13715 dan pekerja tersembunyi, verifikasi pemilik sebelum muat ulang; port 13714 tidak disentuh. REPORT/check-report/STATUS/NEXT_TASK/SESSION_HANDOFF/TASK_INDEX dan panduan diperbarui. Hasil TASK-019 tidak otomatis dikomit/dikirim. Paket Wayfinder/Boost dilarang, tanpa dependensi baru.
