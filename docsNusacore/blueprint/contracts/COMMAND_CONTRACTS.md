# Kontrak Perintah NusaCore — CT-001–027

**Status:** Acuan dasar v1.0.2. Kontrak adalah aturan bisnis yang digunakan bersama oleh antarmuka Web dan API bila diizinkan. Setiap implementasi wajib memiliki aktor, prasyarat, masukan, validasi, otorisasi, proses, transaksi, hasil, kasus gagal, audit, serta pengujian. Pengendali tidak boleh menduplikasi aturan Aksi lapisan aplikasi.

## Skema kontrak bersama

Setiap CT menggunakan pengenal formal `id`, `owner_module`, `purpose`, `actors`, `preconditions`, `input`, `validation`, `authorization`, `steps`, `transaction`, `idempotency`, `output_web`, `output_api`, `errors`, `audit`, `test_cases`, `related_BR`, dan `related_VS`. Artinya: identitas/pemilik/tujuan, aktor/prasyarat, masukan/validasi/otorisasi, proses/transaksi/pengulangan aman, keluaran menurut jalur, kesalahan/audit/pengujian, dan keterlacakan kebutuhan/VS. Skema ini wajib dirinci saat menyusun kontrak implementasi; jangan mengganti nama atribut teknis saat menerjemahkan.

Semua mutasi memeriksa pengguna aktif/tidak terhapus, Policy/Gate sisi server, kesalahan aman, dan penyamaran log. API memeriksa kemampuan Sanctum serta izin pengguna terkini. Pengendali tidak menduplikasi aturan aksi lapisan aplikasi. CT tanpa eksposur yang disetujui tidak mempunyai API.

## CT-001 — Autentikasi Pengguna

- **Aktor/jalur:** pengunjung web; masukan surel, kata sandi, dan opsi ingat saya.
- **Aturan:** pembatasan percobaan, verifikasi kata sandi, akun aktif dan tidak terhapus, regenerasi sesi setelah berhasil; pesan gagal tidak membocorkan apakah surel terdaftar.
- **Hasil:** pengalihan halaman atau pesan validasi; tidak menyediakan masuk token API publik. Catat hasil masuk dengan identitas yang disamarkan dan tanpa kredensial.
- **Uji:** masuk benar/salah, akun nonaktif/terhapus, pembatasan percobaan, regenerasi sesi. **VS-002**.
- **Rincian yang dipertahankan:** Normalisasi spasi/huruf pada surel konsisten dengan kebijakan keunikan. Hasil masuk mencatat waktu, IP, dan agen pengguna secara terbatas serta tersamar. Uji juga akun tidak dikenal; hasil Web mengarah ke halaman tujuan yang diizinkan.

## CT-002 — Keluar Pengguna

- **Aktor:** pengguna web terautentikasi. Akhiri sesi, perbarui token CSRF, dan tutup impersonasi yang aktif secara aman.
- **Hasil/uji:** halaman terlindungi tidak dapat diakses menggunakan sesi lama; audit akhir impersonasi terjaga. **VS-002/014**.
- **Rincian yang dipertahankan:** Keluar membatalkan sesi Laravel dan mengganti token CSRF; impersonasi ditutup terlebih dahulu atau diakhiri secara paksa dengan aman. Uji pemakaian ulang kuki lama.

## CT-003 — Membuat Pengguna

- **Aktor:** admin dengan izin; tersedia pada Web dan API. **Masukan:** nama, surel, status awal, kata sandi sesuai prosedur aman; peran hanya melalui otorisasi penugasan terpisah.
- **Aturan:** surel unik termasuk akun terhapus sementara; hash kata sandi, atribut yang boleh diisi, transaksi relasi, audit perubahan tanpa rahasia.
- **Hasil:** Web mengalihkan dengan notifikasi singkat dan sorotan baris, API mengembalikan HTTP 201 tanpa hash. **Uji:** valid, duplikat, akses ditolak, eskalasi peran, avatar tidak sah. **VS-009**.
- **Rincian yang dipertahankan:** Avatar bersifat opsional dan tervalidasi. Penugasan peran saat pembuatan hanya bila izin penugasan tersendiri dimiliki; jangan menaikkan hak otomatis. Transaksi menyimpan akun dan relasi yang diizinkan. Kegagalan mencakup 403, 422, dan konflik; audit tanpa rahasia wajib diuji.

## CT-004 — Mengubah Pengguna

- **Aktor:** admin berwenang melalui Web/API. Hanya atribut yang diizinkan dapat diubah; penugasan peran bukan bagian perintah ini.
- **Aturan:** validasi unik surel, penanganan data yang berubah bersamaan, audit selisih aman; hasil Web/JSON sesuai jalur.
- **Uji:** izin, data hilang/terhapus, masukan tidak sah, pengisian atribut massal, sorotan baris. **VS-009**.
- **Rincian yang dipertahankan:** Izin tindakan adalah `system.users.update`; perubahan profil sendiri memakai CT-022. Masukan hanya atribut profil/status dan avatar yang diizinkan. Dokumentasikan kebijakan perubahan serentak; simpan hanya atribut yang berubah. Uji surel duplikat dan avatar tidak sah.

## CT-005 — Menghapus Sementara dan Memulihkan Pengguna

- **Aktor:** admin Web berizin; tidak diekspos pada REST v1.
- **Aturan:** penghapusan sementara, perlindungan super-admin terakhir, larangan tindakan yang menghilangkan akses admin terakhir, retensi hubungan audit dan surel unik saat pemulihan.
- **Uji:** hapus/pulih, riwayat audit tetap ada, penolakan pada API, perlindungan admin terakhir. **VS-009**.
- **Rincian yang dipertahankan:** Masukan adalah ULID target dan konfirmasi wajib; pemulihan berdasarkan ULID. Jangan menghapus permanen pengguna. Tolak penghapusan diri sendiri yang menghilangkan akses administrator aktif. Akun terhapus hilang dari daftar aktif; pemulihan hanya bila keadaan dan keunikan identitas valid.

## CT-006 — Menetapkan atau Mencabut Peran

- **Aktor:** admin Web dengan izin akses. **Masukan:** ULID pengguna, daftar ULID peran, mode tambah/cabut/ganti.
- **Aturan:** penjaga autentikasi sesuai, tidak menghilangkan super-admin aktif terakhir, tidak menugaskan peran di luar wewenang, penyegaran tembolok Spatie, audit sebelum/sesudah.
- **Uji:** penugasan, pencabutan, duplikasi, eskalasi, izin efektif pada permintaan berikutnya. **VS-010**.
- **Rincian yang dipertahankan:** Izin penugasan adalah `system.roles.assign`; pemeriksaan ulang mencakup kemampuan token yang tidak dapat melewati izin pengguna. Rute mutasi peran melalui API v1 tidak tersedia dan ketiadaannya diuji.

## CT-007 — Membuat dan Mengubah Peran

- **Aktor:** admin Web berizin. Validasi nama/penjaga autentikasi unik, daftar izin harus terdaftar di kode, peran terlindungi tidak dapat diubah sembarangan.
- **Aturan:** sinkronisasi izin peran dalam transaksi, perubahan diaudit; tidak menyediakan mutasi API v1.
- **Uji:** duplikasi, peran dilindungi, izin tidak dikenal, audit. **VS-010**.
- **Rincian yang dipertahankan:** Lindungi penggantian nama/penghapusan peran sistem sesuai konfigurasi. Jangan membuat kunci izin sembarang; semua referensi harus ada dalam registri kode. Uji kunci yang sudah tidak terdaftar.

## CT-008 — Sinkronisasi Izin dari Kode

- **Aktor/jalur:** perintah internal/CLI terotorisasi, bukan API. Definisi izin berasal dari Registri Modul.
- **Aturan:** upsert idempoten berdasarkan nama dan penjaga autentikasi; perubahan atau izin yang hilang dilaporkan, tidak otomatis menghapus izin yang dipakai; tembolok dibersihkan bila berubah.
- **Uji:** dijalankan berulang, kunci baru/hilang, dependensi gagal. **VS-001/010/015**.
- **Rincian yang dipertahankan:** Masukan berasal dari registri/manifest kode; simulasi opsional disediakan sesuai kebutuhan. Laporkan penambahan dan entri lama. Jangan menghapus penugasan atau izin yang masih digunakan secara diam-diam. Perintah internal dapat dijalankan proses terjadwal yang disetujui.

## CT-009 — Pratinjau Izin Efektif

- **Aktor:** Web/API yang berwenang. Masukan target ULID dan opsi modul; melihat izin pengguna lain memerlukan otorisasi khusus.
- **Aturan:** hasil dihitung dari penjaga autentikasi/peran sisi server aktual, data alasan dibatasi; pratinjau hanya informasi, bukan penentu keamanan.
- **Uji:** diri sendiri/orang lain, perubahan peran, data terlarang, token tanpa izin. **VS-010**.
- **Rincian yang dipertahankan:** ULID target dapat tidak diisi untuk diri sendiri; modul dapat dibatasi. Daftar peran dan alasan hanya disertakan bila peminta berhak melihatnya.

## CT-010 — Mengubah Pengaturan Global Bertipe

- **Aktor:** admin Web; API hanya boleh membaca nilai yang diizinkan.
- **Aturan:** kunci harus terdaftar, tipe/rentang tervalidasi; ukuran halaman bawaan harus termasuk pilihan; nilai sensitif disamarkan; perubahan diaudit dan tembolok disegarkan.
- **Bawaan:** minimum pencarian 3 (1–10), jeda pencarian 350 ms (100–2000), ukuran halaman 10, pilihan `[10,25,50,100]`, retensi log 365/180 hari.
- **Uji:** tipe salah, kunci asing, ukuran tidak konsisten, eksposur API, pengaturan sah. **VS-011**.
- **Rincian yang dipertahankan:** Nilai disimpan dalam transaksi. Batas keamanan tidak boleh melebihi maksimum yang dibekukan tanpa ADR yang disetujui. Kunci `security.impersonation.max_minutes` bernilai awal 15 dengan batas server 15 menit; opsi ukuran halaman harus tidak kosong, terurut, dan unik.

## CT-011 — Memulai Impersonasi

- **Aktor/jalur:** operator Web dengan izin khusus; wajib alasan. Target diri sendiri, tidak aktif, terhapus, atau berhak lebih tinggi ditolak.
- **Aturan:** maksimum 15 menit, tanpa perpanjangan otomatis/sesi bertingkat; simpan aktor asli/efektif, waktu, sesi, dan alasan. Semua perubahan keamanan/peran/kata sandi/hapus pengguna dilarang; tindakan tulis lain harus masuk daftar izin.
- **Uji:** izin, alasan, target, sesi bertingkat, waktu habis, API tidak tersedia. **VS-014**.
- **Rincian yang dipertahankan:** Catat sumber, penanda sesi, waktu mulai, dan kedaluwarsa. Ikat impersonasi pada sesi Web server; penanda tidak dapat digunakan ulang melalui API. Alasan harus bermakna dan tidak kosong.

## CT-012 — Menghentikan Impersonasi

- **Aktor:** operator yang sedang berimpersonasi atau mekanisme penghentian saat kedaluwarsa.
- **Aturan:** pulihkan identitas asli dari sesi server, akhiri penanda, catat alasan selesai; perintah berulang aman. Tombol berhenti tetap terlihat.
- **Uji:** berhenti manual, kedaluwarsa, keluar, riwayat aktor. **VS-014**.
- **Rincian yang dipertahankan:** ID sesi aktif diambil dari sesi server, bukan ID sembarang dari klien. Penanda dicabut saat keluar/kedaluwarsa. Penghentian sesi yang sudah berakhir tetap aman dan idempoten; uji pula navigasi kembali pada peramban.

## CT-013 — Melihat Log Audit

- **Aktor:** auditor/admin dengan izin melalui Web atau API hanya-baca. Penyaring tanggal, aktor, modul, kejadian, dan subjek dibatasi daftar izin.
- **Aturan:** halaman dibatasi, atribut rahasia disamarkan, log tidak dapat diedit, aktor asli/efektif jelas; titik akhir mutasi tidak tersedia.
- **Uji:** penyaring, halaman, izin gagal, penyamaran, aktor ganda. **VS-013**.
- **Rincian yang dipertahankan:** Batasi rentang tanggal dan ukuran halaman; gunakan penyaring berindeks dan daftar izin pengurutan. Policy membatasi cakupan data. API tidak menyediakan ekspor/mutasi audit secara umum.

## CT-014 — Melihat Log Masuk

- **Aktor:** auditor/admin berizin melalui Web/API hanya-baca. Penyaring waktu, hasil, pengguna, dan paginasi aman.
- **Aturan:** identitas percobaan gagal disamarkan; IP/agen pengguna dibatasi; jangan menyimpan kata sandi, OTP, atau token.
- **Uji:** masuk berhasil/gagal, penyaring, akses tanpa izin, tidak ada rahasia. **VS-012**.
- **Rincian yang dipertahankan:** IP dan agen pengguna adalah data sensitif dengan pemeriksaan izin melihat tersendiri; jangan hanya menyembunyikannya di UI. Uji paginasi serta penyamaran percobaan dari identitas yang tidak dikenal.

## CT-015 — Menemukan dan Mendaftarkan Modul

- **Aktor:** pemuat internal dan pembaca metadata terotorisasi. Masukan manifest dari kode.
- **Aturan:** kunci unik, graf dependensi valid, rute bernama ada, izin terdaftar; kegagalan manifest dilaporkan; API hanya mengungkap metadata yang diizinkan.
- **Uji:** duplikasi, dependensi hilang, modul nonaktif, penyaringan metadata. **VS-015**.
- **Rincian yang dipertahankan:** Penemuan manifest dan pembaruan tembolok harus deterministik. Periksa keberadaan rute menu, deklarasi izin, graf dependensi, dan navigasi modul nonaktif.

## CT-016 — Memeriksa Kesehatan Sistem

- **Aktor:** operator/admin; API terbatas untuk diagnostik minimum. Periksa PostgreSQL, SSR, antrean, dan penjadwal sesuai pemasangan.
- **Aturan:** informasi sensitif tidak diungkap; proses pemeriksaan tidak memperbaiki atau mengubah sistem.
- **Uji:** sehat/gangguan, izin, penyamaran. Diagnostik lanjutan dirinci pada CT-024. **VS-015**.
- **Rincian yang dipertahankan:** Jangan ungkap variabel lingkungan mentah, kredensial, atau teks koneksi. Bedakan status minimum API dari rincian operator berizin. Masukan lingkup pemeriksaan dapat dibatasi; uji pemulihan/operasional terkait pada VS-016.

## CT-017 — Menyimpan dan Memulihkan Tampilan Tabel

- **Aktor:** pengguna Web terautentikasi. Masukan `tableId`, nama, penyaring, urutan, kolom, ukuran halaman, dan penanda bawaan.
- **Aturan:** data milik pengguna, penyaring/kolom daftar izin, unik menurut pemilik/tabel/nama; tampilan tersimpan tidak melewati cakupan data server; sesuaikan kolom setelah hak akses dicabut.
- **Uji:** pemilik berbeda, skema berubah, penyaring pulih, izin berubah. **VS-006/009**.
- **Rincian yang dipertahankan:** Pulihkan bagian tampilan yang masih dapat diakses dan beri tahu pengguna bila skema berubah atau ada kolom yang tidak tersedia. Uji pilihan bawaan, kepemilikan, serta pencabutan izin.

## CT-018 — Mengubah Preferensi UI

- **Aktor:** pengguna Web sendiri. Pilih tema, satu dari 11 aksen, dan bilah samping terlipat.
- **Aturan:** preferensi pengguna mengesampingkan bawaan global hanya bagi dirinya; pilihan nilai tetap tervalidasi dan SSR/hidrasi konsisten; warna aksi mengikuti aksen tanpa mengubah makna lencana semantik.
- **Uji:** muat ulang, isolasi pengguna, aksen salah, kontras gelap. **VS-003/011**.
- **Rincian yang dipertahankan:** Tema hanya terang/gelap dan aksen memakai 11 kunci yang dibekukan. Kepadatan tampilan boleh menjadi preferensi opsional bila didukung. Data awal SSR harus sama dengan hasil hidrasi.

## CT-019 — Tindakan Massal Pengguna

- **Aktor:** admin Web dengan izin; masukan daftar ULID dan tindakan yang didukung.
- **Aturan:** batasi jumlah, periksa setiap baris dan keadaan terkini; tetapkan kebijakan transaksi seluruhnya atau per unsur menurut aksi; laporkan hasil parsial, audit setiap perubahan. Tidak tersedia API massal v1.
- **Uji:** izin campuran, pilihan kedaluwarsa, batas, hasil parsial. **VS-006/009**.
- **Rincian yang dipertahankan:** Laporkan hasil tiap unsur, pertahankan pilihan baris yang gagal, dan audit setiap mutasi yang berhasil. Kebijakan transaksi seluruhnya atau hasil parsial harus ditentukan per tindakan. Uji umpan balik dan audit, bukan hanya jumlah baris berhasil.

## CT-020 — Ekspor Tabel

- **Aktor:** operator Web dengan izin ekspor. Masukan penyaring, kolom dan format yang didukung modul.
- **Aturan:** data mengikuti kueri dan cakupan otorisasi yang sama; batas ukuran, antrean untuk ekspor besar, perlindungan formula spreadsheet, audit metadata dan unduhan terbatas.
- **Uji:** kolom terlarang, konsistensi penyaring, berkas besar, masa berlaku unduhan. **VS-006**.
- **Rincian yang dipertahankan:** Format `xlsx`, `pdf`, atau `csv` hanya bila didukung modul. Larang SQL atau kolom keluaran sembarang. Lindungi dari injeksi formula lembar kerja, batasi baris/ukuran, gunakan antrean untuk data besar, dan batasi masa unduh. Uji variasi format dan konsistensi data ekspor.

## CT-021 — Menandai Notifikasi Dibaca

- **Aktor:** pemilik notifikasi pada Web; masukan ULID notifikasi atau seluruh miliknya.
- **Aturan:** hanya milik sendiri, perubahan dapat diulang, jumlah belum dibaca konsisten. Tidak menyediakan mutasi API v1.
- **Uji:** notifikasi sendiri/orang lain, permintaan berulang. **VS-003/008**.
- **Rincian yang dipertahankan:** Notifikasi yang tidak dapat diakses menghasilkan 404/403 menurut Policy. Uji penyegaran jumlah belum dibaca setelah tindakan berulang.

## CT-022 — Mengubah Profil Sendiri

- **Aktor:** pengguna terautentikasi melalui Web/API. Masukan nama tampilan, avatar, dan informasi kontak yang boleh diubah.
- **Aturan:** hanya milik sendiri, peran/izin/kata sandi tidak dapat diisi massal, validasi gambar dan ukuran, pengelolaan berkas aman, audit tanpa rahasia. Unggah API avatar memerlukan kontrak yang diizinkan secara eksplisit.
- **Uji:** Web/API, berkas salah, pengguna lain, kebijakan saat impersonasi. **VS-009**.
- **Rincian yang dipertahankan:** API memakai alur JSON/metadata; unggah berkas hanya jika kontrak profil secara tegas mendukungnya. Uji larangan pengguna lain dan kebijakan tulis saat impersonasi.

## CT-023 — Menjalankan Pemasangan Awal (A02)

- **Jalur:** CLI `nusacore:setup`; `--check` hanya memeriksa. Tidak ada titik akhir API.
- **Prasyarat:** akses administrator lokal dan konfigurasi yang sesuai. Admin pertama hanya dibuat bila belum ada admin valid.
- **Proses:** periksa lingkungan eksekusi/ekstensi, PostgreSQL, konfigurasi, penyimpanan, SSR, penjadwal; minta konfirmasi sebelum migrasi dan pembuatan admin; laporkan tahap berhasil/gagal tanpa rahasia.
- **Uji:** instalasi baru, pengulangan aman, pembatalan, kegagalan parsial, `--check` tanpa perubahan. **VS-001**.
- **Rincian yang dipertahankan:** Pemeriksaan awal tidak memasang paket diam-diam. Pengulangan tidak mereset migrasi atau menimpa konfigurasi. Kesalahan tahap, pembatalan, atau lingkungan tidak cocok dilaporkan tanpa klaim berhasil palsu.

## CT-024 — Menjalankan Diagnostik (A02)

- **Jalur:** CLI `nusacore:doctor` dan ruang kerja Web berizin. API kesehatan sistem tetap menampilkan informasi minimum yang telah disetujui.
- **Proses:** periksa lingkungan eksekusi, PostgreSQL, SSR, antrean, penjadwal, kapasitas penyimpanan/cakram, cadangan terakhir **terverifikasi**, dan keamanan dasar; laporkan sehat/peringatan/kritis dengan waktu dan anjuran aman.
- **Aturan:** hanya-baca, tidak memperbaiki otomatis, membatasi pemeriksaan mahal, dan menyamarkan rahasia.
- **Uji:** sehat/gangguan, cadangan tanpa bukti, akses ditolak, tidak ada kebocoran. **VS-015**.
- **Rincian yang dipertahankan:** Status mesin tetap `healthy`, `warning`, `critical` dengan label Indonesia sehat/peringatan/kritis. Bukti tidak tersedia tidak boleh menghasilkan sehat; batas/tembolok pemeriksaan harus mempunyai jangka pendek yang terdefinisi.

## CT-025 — Mengelola Lampiran Media (A02)

- **Jalur:** layanan internal Media Inti; bukan API media generik.
- **Proses:** unggah/lampirkan/ganti/hapus/baca metadata; validasi MIME, konten, ekstensi, ukuran; privat sebagai bawaan; unduh berdasarkan otorisasi pemilik sumber daya.
- **Aturan:** penggantian gagal tidak menghapus media lama, berkas yatim dibersihkan aman, adaptor penyimpanan dapat diganti. Avatar merupakan pengguna pertama layanan ini.
- **Uji:** avatar sah/tidak sah, akses media orang lain, penggantian gagal, penyimpanan privat. **VS-004/009**.
- **Rincian yang dipertahankan:** Media publik hanya melalui persetujuan tegas. Penyimpanan lokal adalah bawaan, S3/MinIO opsional. Pemindaian virus hanya kemungkinan integrasi, bukan kemampuan yang diasumsikan sudah ada. Adaptor Spatie memakai skema yang diuji dengan versi pustaka aktual.

## CT-026 — Mengubah Penanda Fitur (A02)

- **Jalur:** admin Web berizin; tidak ada API mutasi. Hanya kunci terdaftar dan dapat disunting boleh diubah.
- **Aturan:** nilai nilai pengganti disimpan sebagai pengaturan bertipe; fitur efektif memerlukan modul aktif **dan** penanda fitur aktif **dan** Policy/Gate mengizinkan. Perubahan diaudit dan tembolok disegarkan. Penanda fitur tidak boleh menonaktifkan aturan keamanan inti.
- **Uji:** akses URL saat fitur nonaktif, fitur aktif tanpa izin, kunci salah, tembolok, audit, palet perintah. **VS-011**.
- **Rincian yang dipertahankan:** Nilai pengganti yang tidak ada memakai nilai bawaan manifest kode; kunci tidak dikenal dan penanda yang tidak boleh disunting ditolak. Uji manifest hilang, keadaan lama dalam tembolok, tampilan menu/perintah, serta URL/API fitur yang relevan.

## CT-027 — Memeriksa Kompatibilitas (A02)

- **Jalur:** CLI hanya-baca `nusacore:about` dan `nusacore:doctor`.
- **Proses:** laporkan versi fondasi/cetak biru/skema dan ketidakcocokan lingkungan eksekusi, dependensi, dan layanan. Jangan melakukan peningkatan kode sumber atau migrasi secara otomatis.
- **Uji:** versi sesuai/tidak, konfigurasi hilang, keluaran aman, tidak mengubah data. **VS-001/016**.
- **Rincian yang dipertahankan:** Ketidakcocokan fondasi/lingkungan/skema harus menggagalkan pemeriksaan dengan petunjuk aman dan menghentikan kelanjutan otomatis. Jangan memasang paket, mengubah kode sumber, atau menjalankan migrasi otomatis.

## Kontrak lintas jalur

REST API v1 hanya mengekspos operasi yang tercantum dalam `api/API_EXPOSURE_MATRIX.md`; jalur Web memakai sesi Laravel dan Inertia langsung. Semua perubahan memerlukan otorisasi sisi server dan audit yang relevan. Siklus token Sanctum disebut `API-AUTH-001`: token bernama, kemampuan terbatas, kedaluwarsa, dapat dicabut, dan rahasianya hanya diperlihatkan sekali.

## Penerimaan dan persetujuan

Setiap CT wajib dipetakan ke kebutuhan BR/NFR, VS, pengujian positif/negatif, serta bukti aktual. Implementasi tidak boleh dimulai sebelum PLAN dan APPROVAL terkait disahkan manusia. Keterangan lebih rinci untuk A02 terdapat dalam dokumen pengoperasian, domain media/fitur, dan peningkatan versi.
