# Infrastruktur Tabel

TASK-010 menyelesaikan VS-006 dengan pusat notifikasi sebagai konsumen nyata pertama pada `/account/notifications`. `NusaDataTable<T>`, `NusaFilterToolbar` dan `NusaPagination` memenuhi NC-UI-001/013/014. TASK-013 menambahkan pengguna sebagai konsumen kedua; log organisasi dan pengaturan global lengkap tetap mengikuti VS masing-masing.

## Jalur data dan konfigurasi

Web memakai rute bernama Laravel/Inertia langsung; tidak ada REST API tabel baru. `NotificationTable` membentuk kueri dari relasi notifikasi milik akun. `TableRegistry` menerima `account.notifications` dan `system.users` secara tegas dengan Policy/kueri/kolom masing-masing; `TableDefinition` membatasi kolom/penyaring dan izin kolom. `TableState` memvalidasi pencarian, pengurutan, penyaring, ukuran dan kolom. Data baris diproyeksikan ke kolom yang diizinkan, bukan isi JSON notifikasi mentah.

Konfigurasi bertipe berada di `config/ui.php`, dengan kunci `ui.table.search_min_chars=3`, `search_debounce_ms=350`, `page_size_default=10`, `page_size_options=[10,25,50,100]`, `show_total_records=true`. `TableSettings` memvalidasi rentang/keunikan/urutan/keanggotaan bawaan dan dapat membaca pengganti milik pengguna pada `user_preferences.preferences.tables[tableId]`. Pengganti tidak sah kembali ke konfigurasi sah; konfigurasi aplikasi yang salah harus diperbaiki. UI registri Pengaturan Global tetap VS-011, bukan diam-diam dianggap selesai oleh berkas konfigurasi ini.

Pencarian judul/pesan memakai parameter SQL dan memperlakukan `%`, `_` serta garis miring sebagai teks literal. Kosong mengatur ulang; pencarian singkat ditolak server. Toolbar menunggu ambang/jeda, membatalkan kunjungan lama segera saat masukan berubah dan memakai nomor generasi untuk callback. Inertia membatalkan respons yang telah ditandai batal; `beforeUpdate` bukan peristiwa yang dapat dibatalkan pada versi 3.11, sehingga tidak dipakai sebagai penjaga palsu. Pencarian/penyaring/ukuran kembali ke halaman pertama. Nomor halaman di luar hasil dijepit ke halaman terakhir.

## Tampilan pribadi

`saved_table_views` memakai ULID, pemilik dengan kunci asing, nama unik per pemilik/tabel, `visibility=private`, definisi JSONB versi 1 serta satu bawaan per pemilik/tabel melalui indeks parsial. Perubahan bawaan mengunci baris akun. Server memeriksa kembali tabel/pemilik pada buat/ubah/hapus/muat. Menyembunyikan kolom bukan izin akses baru.

Tampilan memulihkan pencarian, penyaring, urutan, kolom dan ukuran, tanpa nomor halaman lama. Bagian yang tidak lagi tersedia akibat perubahan skema/izin/pengaturan dibuang atau memakai bawaan dan pengguna diberi tahu. Tidak membagikan tampilan antar akun. Tombol Atur ulang melewati tampilan bawaan untuk kembali ke keadaan awal; membuka halaman baru tanpa pilihan memuat bawaan pribadi.

## Pemakaian komponen

`NusaDataTable<T>` menerima `table: TablePayload<T>`, `result`, `tableExport`, `title`, `defaultViewLabel`, fungsi `renderCell` dan tindakan baris opsional. Deskripsi/petunjuk pencarian serta kontrak `bulkAction` berasal dari konsumen. Kolom dan URL tindakan berasal dari definisi server/rute bernama. Jangan menambahkan akses sumber daya tanpa Policy/kueri pemilik pada server.

Paginasi menyediakan awal/sebelumnya/nomor/elipsis/berikutnya/akhir dan menu ukuran, dengan `aria-current`. Kepala pengurutan memakai `aria-sort`. Pilihan maksimal 100 baris dapat melintasi halaman. Hasil `success/unchanged/failed` menghapus pilihan yang selesai dan mempertahankan pilihan gagal, termasuk di luar halaman. Baris `success` yang masih tampak disorot 1,5 detik. Satu tindakan baca juga mengirim hasil baris yang sama. HTTP tidak menaruh props privat pada `history.state`; adaptor TASK-009 tetap dipertahankan.

Toolbar/tampilan/paginasi tetap dapat digunakan pada 320 piksel. Penyaring disusun vertikal pada layar sangat sempit; tabel sendiri dapat digulir mendatar. Wadah gulir berposisi relatif agar label tersembunyi di kepala tabel tidak memperlebar dokumen. `/` memfokuskan pencarian tabel bila tersedia; Ctrl+K tetap membuka palet. Panel tampilan memakai NusaFormSheet dengan perlindungan draf dan pengembalian fokus melalui `fallbackFocusRef`; pemicu panel token lama tetap didukung.

## Izin, tindakan massal dan ekspor

Izin sumber daya tambahan berasal dari kode: `system.notifications.bulk_read` dan `system.notifications.export`. Pengisi izin idempoten menambahkan izin pada super-admin; pengisi demo lokal secara tegas memberikannya pada peran demo. API Identity tetap empat operasi. Mutasi pengguna massal CT-019 kini tersedia pada bagian Web TASK-013 (lihat [panduan pengguna](USER_MANAGEMENT.md)); VS-006 membuktikan pola hasil per unsur dengan tindakan baca notifikasi yang nyata.

Tandai pilihan dibaca memeriksa izin dan pemilik/keadaan terkini setiap baris, maksimal 100 ULID unik. Transaksi per unsur memungkinkan hasil parsial. Baris asing/hilang ditandai gagal tanpa membuka data; pengulangan pada baris dibaca tidak membuat audit ganda. Setiap perubahan massal berhasil mencatat audit. Tandai satu/semua yang sudah ada mempertahankan kontrak CT-021.

Konsumen notifikasi mendukung **CSV** saja melalui menu format berikon; belum mendukung XLSX/PDF. Ekspor mengikuti kueri pemilik/penyaring/urutan dan kolom yang sama, membatasi 10.000 baris/15 MiB serta melindungi formula lembar kerja. Maksimal 500 baris dibuat langsung; lebih besar masuk koneksi `database`, antrean `table-exports`, walaupun antrean bawaan lokal `sync`. Muatan pekerjaan terenkripsi, status diperbarui melalui props halaman Inertia dan pekerjaan memeriksa ulang akun/izin. Tidak membuat titik akhir status REST internal.

Berkas berada pada cakram lokal privat, bukan direktori publik. Unduhan memakai URL bertanda tangan maksimal 60 menit sejak permintaan dan tetap memerlukan sesi pemilik/izin terkini serta kolom yang masih tersedia. Audit ekspor menyimpan format/jumlah/kolom, tanpa isi notifikasi. Format ekspor, sumber kueri, pemetaan kolom dan Policy modul berikutnya harus didaftarkan secara tegas; nama komponen generik tidak otomatis mengekspos data modul lain.

## Konsumen pengguna pada TASK-013

UsersTable mencari nama/surel secara literal dan mendukung status all/active/inactive/deleted. Tampilan serta ekspor diarahkan ke users.index, bukan notifikasi. Ekspor memeriksa system.users.view DAN export pada permintaan, pekerjaan dan unduhan; metadata status menyimpan table_id. Konteks halaman tetap diperiksa ketika status kedaluwarsa sehingga tidak menuntut izin modul lain. CSV pengguna hanya memuat kolom yang diizinkan, bukan password/remember_token/roles/avatar/version. Audit ekspor menyebut table_id yang benar. Batas dan keamanan berkas fondasi tetap berlaku. Status baris/sorotan dan izin bulk_update khusus mengikuti [USER_MANAGEMENT](USER_MANAGEMENT.md).

## Pekerja dan pembersihan

Pekerja lokal Apache telah dijalankan untuk NusaCore saja; metadata proses di `storage/app/private/table-export-worker.json` bukan bukti layanan produksi otomatis. Pekerja `composer dev` didaftarkan melalui `DevCommands` Laravel untuk koneksi basis data dan antrean `default,table-exports`. Jangan menyalakan pekerja tambahan bila pekerja yang sesuai sudah berjalan.

```powershell
php artisan queue:work database --queue=table-exports --sleep=2 --tries=1 --timeout=60
php artisan nusacore:prune-table-exports --dry-run
php artisan nusacore:prune-table-exports
```

Pembersihan hanya menghapus CSV kedaluwarsa beserta manifest yang ditandatangani aplikasi dan cocok dengan pemilik/ID/hash berkas, di direktori privat yang telah diverifikasi. Tautan simbolis, berkas tanpa bukti kepemilikan, tanda tangan/hash tidak cocok dan berkas belum kedaluwarsa dilewati. Tidak menghapus direktori atau log. Penjadwalan pembersihan/pengelolaan pekerja produksi harus dipasang pada penerapan; belum diklaim tersedia otomatis. Restart pekerja setelah perubahan kode dengan memeriksa PID dan command line NusaCore; jangan menghentikan seluruh proses PHP atau pekerja proyek lain. SSR tetap 13715, 13714 tidak disentuh.

Pengisi `TableDemoSeeder` terpisah hanya untuk local/testing: menambah 24 notifikasi manusiawi secara idempoten tanpa mereset kredensial/preferensi/notifikasi lama. Bukti migrasi/testing, pengisian ulang, PHP/Node, browser, antrean nyata dan pembersihan data uji ada pada [TASK-010](tasks/TASK-010/REPORT.md).

Sumber resmi: [kunjungan dan pembatalan Inertia](https://laravel.com/inertia/docs/manual-visits), [URL bertanda tangan Laravel](https://laravel.com/php/docs/13.x/urls#signed-urls), [antrean Laravel](https://laravel.com/php/docs/13.x/queues), serta sumber Inertia 3.11/Laravel 13.45 yang terpasang.

## Pengaturan global TASK-016

TableSettings kini mengambil lima nilai ui.table.* dari registri Pengaturan Global dan menggabungkan preferensi tabel pribadi yang valid. Semua konsumen menggunakan jalur yang sama. Penanda ekspor diperiksa Policy pada tabel dan TableExports (termasuk pekerja/unduhan); nilai fitur dibaca ulang saat pemeriksaan pekerja yang panjang. [Panduan pengaturan](GLOBAL_SETTINGS.md) dan [bukti](tasks/TASK-016/EVIDENCE.md).


Penutupan TASK-017: penyaring cepat pada NusaDataTable digabungkan dari keadaan pilihan terbaru yang masih tertunda agar perubahan kedua tidak menghapus penyaring pertama. Kontrol tabel memakai name yang sesuai (view/search/filters[...]/per_page). Untuk halaman dengan pintasan ekspor, prop opsional exportMenu menyediakan pasangan open/onOpenChange agar menu Radix dibuka melalui keadaan React; konsumen tanpa prop tetap memakai menu tidak terkendali. Log Masuk memakai prop ini untuk E dan perintah ekspor pada palet.
