# PLAN — Identitas dan Token NusaCore

Task ID: TASK-004
Vertical Slice: VS-002
Status: DISETUJUI_PENGGUNA
Versi rencana: 1, 9 Desember 2026 (Asia/Jakarta).

## Dasar dan pemetaan

Pengguna memerintahkan commit/push hasil sebelumnya, kemudian melanjutkan TASK-004. TASK-003 sudah dikirim melalui f491884. Keputusan lanjutan pengguna menetapkan penerbitan token melalui Web dan API terautentikasi. APPROVAL.md merekam kedua instruksi nyata tersebut. Rencana ini merinci satu VS, bukan persetujuan oleh agen.

BR-008/011–020; NFR-003/004/005/008/009/010/017/018/019/021/028; CT-001/002 dan API-AUTH-001; ADR terkait autentikasi, Sanctum, ULID, batas modul, Web/API, SSR dan pencatatan. Acuan: MASTER_BLUEPRINT, A02/A03, kontrak basis data, matriks otorisasi/eksposur API, serta G01–G09.

## Hasil dan berkas terdampak

1. Modul Identity menangani masuk/keluar sesi, beranda pengguna minimal, serta pengelolaan token sendiri. Pengendali tipis memakai aksi/kueri aplikasi bersama Web/API. Web memakai sesi dan rute bernama/Ziggy langsung melalui Inertia; API hanya Bearer Sanctum. Normalisasi surel, pesan gagal seragam, penolakan akun nonaktif/terhapus, regenerasi sesi/CSRF, ingat saya maksimal 14 hari, pembatasan lima kegagalan per pasangan identitas/IP dan 30 per IP setiap menit. Perubahan status akun berlaku pada permintaan berikutnya, termasuk sesi lama. Tidak ada registrasi publik, pengaturan ulang kata sandi atau CRUD pengguna.
2. Web membuat token pertama setelah masuk. API penerbitan wajib memakai token sah dengan kemampuan tokens:create dan izin pengguna terkini. Kemampuan diizinkan: profile:read, tokens:read, tokens:create, tokens:revoke. Tanpa wildcard, masa berlaku wajib maksimal 30 hari; token turunan tidak boleh memperluas kemampuan atau melampaui kedaluwarsa token asal. Policy memeriksa pemilik dan izin, sedangkan jalur API juga memeriksa kemampuan token. Pencabutan token asal tidak otomatis mencabut token lain; setiap token merupakan kredensial mandiri milik akun yang sama. Metadata tidak memuat hash/rahasia, dan rahasia hanya dikirim pada respons pembuatan.
3. Ekspos hanya GET/POST /api/v1/auth/tokens, DELETE /api/v1/auth/tokens/{token}, dan GET /api/v1/me yang sudah ada dalam matriks. PATCH profil tetap VS-009. Lengkapi empat operasi OpenAPI dan kontrak API-AUTH-001 tanpa mengubah jalur/operationId lain. Daftar dibatasi per_page 10/25/50/100 dan diotorisasi. Kesalahan API berbahasa Indonesia tanpa rincian internal; batasi permintaan API. Tidak membuka endpoint autentikasi anonim atau rute tambahan Sanctum.
4. Tambahkan fondasi penulisan login_logs dan audit_logs sesuai kolom/indeks kontrak. Ini kebutuhan pencatatan VS-002; tidak mengerjakan tabel penjelajahan/retensi/UI VS-012/013. Identitas/IP/agen pengguna disamarkan atau diringkas; jangan mencatat kredensial, hash token, token utuh, kuki, atau isi permintaan. Audit penerbitan/pencabutan token bersifat kritis, dua aktor sama sebelum VS-014, hanya tambah melalui aplikasi dan tanpa pembersihan otomatis. impersonation_session_id boleh kosong dan relasinya dilengkapi saat tabel VS-014 tersedia.
5. Pengisi izin token idempoten untuk super-admin dan data pengembangan pengguna terbatas. Pengisi demo hanya local/testing, kata sandi wajib berasal dari masukan lingkungan privat, tanpa nilai bawaan, tanpa menaikkan akun yang sudah ada atau mereset kata sandinya. Data demo lokal dibuat hanya untuk pengujian alur; admin nyata tetap dibuat pengguna melalui nusacore:setup interaktif. Kata sandi demo dapat disediakan dalam berkas privat yang diabaikan Git, tidak di percakapan/laporan.
6. UI masuk, beranda terlindungi dan token responsif/ramah papan ketik, keadaan kosong, validasi, proses simpan, pembatalan pencabutan serta penampilan rahasia sekali. Pakai flash Inertia v3 yang tidak masuk riwayat peramban, hapus tampilan melalui router.flash; respons privat no-store dan sesi lokal dienkripsi tanpa mengganti APP_KEY. Tata letak penuh VS-003 dan pustaka komponen VS-004 belum dibangun. Seluruh narasi/pesan berbahasa Indonesia.

Berkas: app/Modules/System/Identity/**, fondasi pencatatan LoginLog/AuditLog yang dipakai, app/Core/Providers/**, app/Http/Middleware/**, bootstrap/app.php, routes/**, config/{auth,sanctum,session,ziggy}.php, database/{migrations,seeders}/**, resources/{js,css}/**, tests/**, .env.example, docsNusacore/blueprint/{api,contracts,MASTER_BLUEPRINT.md}, dan docsNusacore/implementation/**. Tidak memasang dependensi baru. Paket terlarang tetap tidak dipakai. Konfigurasi/rahasia lokal dan hasil build tetap diabaikan Git.

## Migrasi, risiko dan pemulihan

Hanya dua tabel log baru dan indeks/referensi ULID yang sesuai; jangan menyunting ulang migrasi yang sudah diterapkan. Terapkan pada nusacore_testing dan nusacore lokal setelah pemeriksaan koneksi/jumlah data yang aman. Uji rollback hanya batch baru pada nusacore_testing sebelum data uji; dilarang migrate:fresh, menghapus basis data, mengubah produksi atau proyek lain. Izin demo dibatasi pengelolaan token sendiri. Jika akun demo bertabrakan, tolak tanpa mengubah akun yang ada. Simpan metadata jumlah/migrasi sebelum mutasi, tanpa rahasia. Pulihkan hanya berkas/migrasi milik tugas bila diperlukan; jangan reset riwayat/data pengguna. Restart hanya proses SSR NusaCore pada 13715; 13714 milik proyek lain.

## Bukti yang direncanakan

Jalankan check-plan sebelum kode/migrasi. Tulis uji gagal untuk autentikasi dan token, lalu buktikan alur positif/negatif dengan transaksi PostgreSQL: pesan identik, status akun, sesi/CSRF, pembatasan, log aman, seed berulang, kepemilikan, kemampuan DAN izin, masa berlaku, pencabutan, eskalasi ditolak, API cookie ditolak, serta metadata tanpa rahasia. Migrasi/rollback baru diverifikasi pada basis data pengujian. Jalankan rangkaian PHP, Pint, TypeScript dan build klien/SSR setelah implementasi. Verifikasi alur peramban nyata masuk–buat–cabut–keluar, validasi/CSRF, desktop/seluler/gelap, HTML SSR sebelum JavaScript dan hidrasi tanpa kesalahan. Jangan menaruh token/kata sandi pada tangkapan layar atau bukti. Pemeriksa dokumen biasa menjaga ID/jalur/tautan; perbandingan skema OpenAPI identik dengan ZIP TASK-001 merupakan bukti historis sebelum pengembangan dan tidak menggantikan pengujian kontrak empat operasi yang kini dirinci.

Catat hasil aktual per G01–G09 dalam REPORT, jalankan check-report, perbarui STATUS/NEXT_TASK/SESSION_HANDOFF/TASK_INDEX. Commit/push TASK-004 menunggu instruksi pengiriman berikutnya.

## Sumber resmi

- https://laravel.com/php/docs/13.x/authentication
- https://laravel.com/php/docs/13.x/sanctum
- https://laravel.com/php/docs/13.x/rate-limiting
- https://laravel.com/inertia/docs/flash-data
- https://github.com/tighten/ziggy
