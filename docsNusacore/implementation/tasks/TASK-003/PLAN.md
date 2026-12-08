# PLAN — Kelanjutan Fondasi NusaCore

Status: DISETUJUI_PENGGUNA
Task ID: TASK-003
Vertical Slice: VS-001
Versi rencana: 1, 9 Desember 2026 (Asia/Jakarta).

## Dasar dan hasil yang dituju

Pengguna meminta commit/push TASK-002 kemudian melanjutkan tugas berikutnya. Acuan NEXT_TASK menetapkan TASK-003 sebagai kelanjutan VS-001. TASK-002 sudah dikirim melalui a0f6a00. Catatan instruksi nyata ada pada APPROVAL.md. Selesaikan fondasi teknis VS-001 tanpa membuka VS-002 atau modul bisnis lain.

Pemetaan kebutuhan: BR-001/002/003/004/005/008/010/011/106/107/108/109/110/126; NFR-003/004/005/008/009/010/017/018/019/021/022/028. CT-023 InitializeApplicationSetup dan CT-027 metadata; CT-008 hanya fondasi definisi/penyiapan peran, bukan UI pengendalian akses. ADR-001/002/003/004/005/008/009/017/018/019/021/022/023/024/028. Kontrak basis data, pemilik domain UserManagement/AccessControl, A02/A03, serta G01–G09 tetap berlaku. Tidak mengubah kontrak dibekukan atau keputusan tertunda.

## Cakupan dan berkas

1. Pasang Inertia Laravel 3.x, Ziggy 2.x, Sanctum 4.x, Spatie Permission 8.x; versi stabil resmi dipastikan kompatibel dengan Laravel 13/PHP 8.4. Pasang React/React DOM 19.x, TypeScript, Vite 8 dan plugin React/Inertia/Tailwind yang kompatibel. Composer/npm dikunci; skrip/pengaya pemasangan dinonaktifkan. laravel/wayfinder dan laravel/boost tetap dilarang. Tidak memakai starter kit yang memasangnya.
2. Buat struktur Core dan modul System/UserManagement serta AccessControl hanya untuk berkas yang dipakai. Pindahkan model pengguna menjadi milik UserManagement, sediakan manifest/modul dan penyedia layanan eksplisit. Penemuan/ruang kerja registri lengkap tetap VS-015. Rute utama mendelegasikan halaman awal; pengendali tipis menggunakan kueri aplikasi. Web langsung Inertia, tanpa REST internal.
3. Sesuaikan migrasi awal yang belum pernah diterapkan: users ULID sesuai kontrak; sessions.user_id ULID; roles/permissions dan seluruh pivot Spatie ULID; pemilik token Sanctum ULID, kunci internal token mengikuti pustaka. Model soft delete, status aktif, pembatasan atribut, hash/atribut rahasia. Isi awal hanya peran super-admin secara idempoten, tanpa kata sandi/admin bawaan atau data palsu produksi.
4. Hubungkan PostgreSQL lokal dan buktikan migrasi/pemulihan pada basis data pengujian milik tugas. Pemeriksaan hanya-baca telah memastikan nusacore dan nusacore_testing belum ada pada PostgreSQL 14.5, 127.0.0.1:5432. Boleh membuat dua basis data lokal baru dengan nama tersebut; jangan mengubah basis data lain. Tolak tindakan destruktif pada basis data yang sudah ada/berisi. Pengujian memakai transaksi; pemulihan migrasi hanya pada basis data pengujian baru sebelum data contoh dibuat. Tidak menjalankan migrate:fresh atau menghapus basis data lama.
5. Integrasikan Inertia React TypeScript dan Ziggy pada halaman awal berbahasa Indonesia yang responsif, tanpa menampilkan versi/diagnostik internal. Sediakan interaksi sederhana untuk membuktikan hidrasi. SSR mengikat 127.0.0.1; bangun bundel klien/server dan jalankan proses lokal tersembunyi. Uji HTML sebelum JavaScript, hidrasi, navigasi Ziggy, desktop/seluler/gelap, kegagalan SSR serta pemulihannya. Tata letak/navigasi modul lengkap tetap VS-003.
6. Implementasikan php artisan nusacore:setup --check hanya-baca: PHP/ekstensi, PostgreSQL, penyimpanan, APP_KEY, manifest, SSR, dan bukti penjadwal. Tanpa bukti berarti peringatan, bukan sehat. Mode pemasangan memerlukan interaksi serta konfirmasi terpisah sebelum migrasi dan admin pertama, tidak menimpa konfigurasi/kunci, tidak mereset tabel, tidak memasang lingkungan eksekusi, dan dapat diulang. Admin awal memakai masukan rahasia; akun nyata belum dibuat pada sesi ini karena identitasnya belum diberikan. Lindungi produksi dengan penolakan mutasi sampai prosedur operasi aman dipenuhi. Laporan aman tanpa teks kesalahan koneksi/kredensial.

Berkas terdampak: composer.json/lock, package.json/lock, vite.config.*, tsconfig.json, bootstrap/**, config/**, app/Core/**, app/Modules/System/{UserManagement,AccessControl}/**, app/Http/Middleware/**, database/{migrations,factories,seeders}/**, resources/{js,css,views}/**, routes/**, tests/**, .env.example, .gitignore, serta docsNusacore/implementation dan panduan terkait. .env, node_modules/vendor, bundel, log dan metadata proses tetap lokal/diabaikan. Tidak mengubah konfigurasi global PHP atau situs lain.

## API, otorisasi, dan batas pekerjaan

Tidak menambah titik akhir API produksi; Sanctum dipasang sebagai landasan dan diuji melalui relasi token. Rute registrasi dan rute csrf-cookie Sanctum yang tidak diperlukan tidak dibuka. Tidak membuat siklus login/token VS-002, UI peran/izin VS-010, diagnostik Web/doctor VS-015/016, media, fitur, atau audit penuh. Model status aktif/soft delete dan izin peran diuji sebagai landasan. Log kegagalan SSR memakai pesan aman, tanpa props/URL pribadi/jejak rahasia. Penanda fitur tidak dijadikan pengganti Policy/Gate.

## Pengujian dan bukti

check-plan sebelum perubahan kode/dependensi. Tulis uji yang gagal untuk perintah pemasangan dan relasi ULID, lalu jalankan pengujian terfokus setelah implementasi. Buktikan migrasi baru/rollback/migrasi ulang pada nusacore_testing yang dibuat khusus; pengisi peran berulang; peran/izin/token merujuk pengguna ULID; transaksi pengujian tidak meninggalkan akun. Uji setup --check tanpa perubahan berkas/data, pembatalan, larangan noninteraktif/produksi, kesalahan aman, admin pertama dan pengulangan. Uji respons Inertia, rute bernama dan ketiadaan registrasi/API tambahan. Jalankan satu rangkaian akhir PHP, Pint, TypeScript, build klien/SSR, audit Composer/npm, pemeriksa dokumentasi dan browser; ulangi hanya bila ada perubahan/kegagalan. Catat bukti aktual dan batasnya per G01–G09, REPORT/check-report dan serah terima.

## Risiko dan pemulihan

Perbedaan versi Inertia 3/Vite/TypeScript ditangani berdasarkan dokumentasi resmi dan paket terpasang, bukan pola lama. Jangan membuat fallback yang mengaku SSR berhasil bila hanya CSR. PostgreSQL yang dituju harus baru/kosong dan koneksi diverifikasi tanpa menampilkan rahasia. Komit pemulihan a0f6a00 mempertahankan pemasangan awal; kembalikan hanya berkas tugas secara selektif jika perlu, jangan reset --hard. Cadangkan metadata basis data sebelum mutasi; rollback pengujian hanya pada basis data tugas dan sebelum akun nyata ada. Tidak menghapus data produksi atau basis data lain. Proses SSR hanya boleh dihentikan/dijalankan ulang jika milik proyek ini. Commit/push TASK-003 belum termasuk izin pengiriman TASK-002; simpan hasil lokal untuk ditinjau.

## Sumber resmi

- https://laravel.com/inertia/docs/server-side-setup
- https://laravel.com/inertia/docs/client-side-setup
- https://laravel.com/inertia/docs/server-side-rendering
- https://github.com/tighten/ziggy
- https://laravel.com/php/docs/13.x/sanctum
- https://laravel.com/php/docs/13.x/eloquent#uuid-and-ulid-keys
- https://github.com/spatie/laravel-permission/tree/8.6.0
- Metadata paket resmi Packagist dan registry.npmjs.org, diperiksa 9 Desember 2026.
