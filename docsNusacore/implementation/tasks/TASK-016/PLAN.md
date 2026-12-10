# PLAN — Pengaturan Global

Task ID: TASK-016
Vertical Slice: VS-011
Status: APPROVED untuk implementasi Web sesuai instruksi kelanjutan; perluasan kontrak token menunggu keputusan terpisah.
Versi: 1, 10 Desember 2026 (Asia/Jakarta).

Instruksi nyata “commit/push dulu bro, kemudian ke langkah berikutnya” mengizinkan pengiriman TASK-015 lalu satu langkah berikutnya dalam katalog: Pengaturan Global. VS-010 Web tersedia; API-nya tetap ditunda pengguna. Tidak membuka kembali keputusan itu.

Pemetaan: BR-051–060/094/095/121–125; NFR-001–009/011–015/027; CT-010/026; ADR-001–004/010/012/014–019/021/023/027, A02/A03, NC-UI-001–015. Pengaturan terdaftar dalam kode dengan tipe, bawaan, kelompok, editabilitas, daftar izin API dan validasi ketat. Nilai asing/tipe salah/rentang salah/ukuran halaman tidak konsisten ditolak atomik. Registri awal mencakup lima kunci tabel beku, ui.theme/accent, security.impersonation.max_minutes (maksimum 15), dua retensi log, serta penanda fitur ekspor pengguna/notifikasi dan satu penanda inti tidak dapat disunting. Tidak membuat konfigurasi SMTP/media/URL aplikasi yang tampak berfungsi tetapi belum dikonsumsi. Retensi/batas impersonasi belum menjalankan pembersihan/impersonasi VS mendatang dan diberi keterangan yang jelas.

## Hasil, berkas dan jalur

Modul GlobalSettings dengan manifest/Policy, registri, model, kueri, aksi transaksi, audit kritis dua aktor, rute Web settings.index (GET /system/settings) dan settings.update (PUT), pengendali tipis dan formulir Inertia/Ziggy. Core/Features menghitung modul/dependensi/penanda, lalu Policy/Gate tetap memeriksa izin. Penanda ekspor dipakai pada Policy pengguna/notifikasi, props/palet dan pekerja/unduhan TableExports melalui Policy yang sama. Modul nonaktif atau dependensi hilang gagal tertutup, termasuk URL langsung. Nilai dibaca melalui tembolok per permintaan agar permintaan berikutnya/pekerja tidak menyimpan keadaan lama; transaksi mutasi mengambil kunci advisory PostgreSQL dan membandingkan versi seluruh registri, perubahan serentak ditolak, audit gagal membatalkan data. Cache model/request disegarkan sesudah perubahan; bukan cache lintas proses tanpa invalidasi.

TableSettings mengambil nilai efektif global lalu override UI pribadi yang sah, berlaku pada seluruh tabel. Shell memakai bawaan tema/aksen global hanya bila preferensi pribadi belum tersedia; preferensi tersimpan tidak ditimpa. UI mengikuti mockup yang dibaca langsung: tiga statistik nyata, daftar kelompok kiri, formulir sesuai tipe dan pratinjau tabel/aksen serta ringkasan fitur aktif/nonaktif. Penyimpanan per kelompok, guard isian, fokus validasi, status memuat/berhasil, izin baca berbeda dari ubah; panduan bergambar/palet/pintasan Ctrl+S. Tidak memakai popup untuk formulir.

## Migrasi, data dan pemulihan

Satu migrasi aditif global_settings: ULID, key unik, group/type/value JSONB/is_public/is_editable/updated_by FK nullOnDelete/waktu. Tidak mengubah tabel lama. Uji migrate/down/up hanya migrasi baru di DB pengujian kosong; runtime migrate hanya berkas baru setelah bukti. Seeder izin idempoten menambah system.settings.view/update dan system.features.update (CT-026) pada super-admin dan demo lokal yang sudah berperan pengguna-demo; bukan eskalasi demo menjadi super-admin. Seeder pengaturan hanya firstOrCreate bawaan, tidak menimpa override/kredensial/preferensi/notifikasi/log/media lama. Pemulihan kode selektif; rollback runtime hanya bila disetujui dan nilai diekspor dahulu, bukan hapus data sebagai ritual. Tanpa dependensi baru; Wayfinder/Boost tetap dilarang.

## API dan batas

GET /api/v1/settings sudah tercantum matriks, hanya daftar izin aman dan Bearer+Policy. Kemampuan settings:read belum ada dalam kontrak delapan kemampuan. Pertanyaan khusus dikirim kepada pengguna; jangan menerapkan kemampuan/batas baru sebelum jawaban nyata. Jika API ditunda atau belum dijawab, selesaikan Web, laporkan VS PARTIAL dan check-report apa adanya. API Role & permission/A06 lama tetap ditunda. Tidak menambah API mutasi pengaturan/media atau pekerjaan VS lain; tidak commit/push hasil TASK-016 otomatis.

## Pengujian dan batas selesai

Satu tes merah rute sebelum kode. Setelah Web lengkap, tes terarah izin baca/ubah/inaktif, tipe/kunci/rentang/opsi/versi, transaksi-audit/cache, nilai global dan preferensi pribadi, dependensi/modul/fitur nonaktif serta aktif tanpa izin, URL ekspor/pekerja/unduhan, inti tak dapat dimatikan, seed idempoten dan ULID/FK. Regresi terbatas tabel/palet/otorisasi/SSR yang terdampak. Satu pemeriksaan tipe/build klien-SSR, Pint berkas PHP terdampak; browser simpan/muat ulang/kembali nilai semula, validasi/guard/tab/read-only/panduan/320px/konsol. Pertahankan bukti lulus yang tetap valid, ulang hanya kegagalan atau sumber berubah. Snapshot data sebelum/sesudah tanpa rahasia. Restart SSR13715 hanya setelah pemilik absolut cocok;13714 tidak disentuh. Pekerja ekspor harus dimuat ulang secara tertib karena Policy/Settings berubah; verifikasi proses NusaCore dahulu. Tidak reset/seed ulang keseluruhan/rotasi rahasia/hapus log. Tidak mengklaim p95/produksi/retensi otomatis/impersonasi tersedia.

Referensi persetujuan manusia: APPROVAL.md, instruksi pengguna langsung dalam sesi ini.

## Catatan pelaksanaan

Migrasi awal dengan --env=testing ternyata memakai DB lokal dari .env; tabel baru masih kosong dan tidak ada tabel/data lama yang dihapus. Ini bukan bukti uji DB terisolasi. Pengujian migrasi kemudian diulang dengan APP_ENV=testing, DB_DATABASE=nusacore_testing dan DB_URL kosong secara tegas; down/up pada tabel baru di DB pengujian lulus. Runtime sudah memiliki migrasi aditif, tidak diulang lagi. Metadata pekerja lama menunjuk PID yang tidak lagi berjalan; tidak ada proses lain dihentikan. Listener ekspor NusaCore dimulai dengan jalur artisan absolut dan metadata privat diperbarui sesudah pemilik diverifikasi.
