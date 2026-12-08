# Daftar Kebutuhan NusaCore v1.0.2

**Status:** Rilis cetak biru · **Aturan:** Setiap ID tetap, dapat diuji secara mandiri, dan wajib dipetakan ke CT/VS serta bukti pengujian. Perubahan makna memerlukan persetujuan.

## Fondasi (BR-001–010)

| ID | Kebutuhan yang harus terpenuhi | Penanggung jawab / CT / VS |
|---|---|---|
| BR-001 | Pemasangan langsung pada sistem operasi dapat menjalankan Laravel dan Inertia sesuai prasyarat terdokumentasi. | Fondasi / VS-001 |
| BR-002 | Halaman Inertia pertama berhasil dirender melalui SSR dan dihidrasi tanpa ketidaksesuaian. | Kerangka antarmuka / VS-001, G06 |
| BR-003 | Koneksi, migrasi, dan pemulihan perubahan PostgreSQL dapat diuji. | Fondasi / VS-001, G02 |
| BR-004 | Rute bernama Laravel dapat digunakan melalui Ziggy tanpa Wayfinder. | Fondasi / VS-001, ADR-017/018 |
| BR-005 | Pemeriksaan dependensi menolak Wayfinder dan Laravel Boost. | Fondasi / VS-001/016, G01 |
| BR-006 | Manifest modul memiliki kunci unik, dependensi, dan penyedia layanan yang tervalidasi. | Registri / CT-015 / VS-015 |
| BR-007 | Navigasi modul mengikuti status aktif dan izin pengguna. | Registri/Kerangka antarmuka / CT-015 / VS-015 |
| BR-008 | Data demo lokal dapat dibuat berulang tanpa duplikasi dan menggunakan identitas yang wajar. | Fondasi / VS-001/016 |
| BR-009 | Pemeriksaan kesehatan basis data/SSR tidak membuka informasi rahasia. | Kesehatan sistem / CT-016 / VS-015 |
| BR-010 | Web dan API dapat memakai Aksi/kueri bisnis yang sama tanpa duplikasi aturan. | Fondasi / ADR-023 / VS-001/016 |

## Identitas dan Autentikasi (BR-011–020)

| ID | Kebutuhan | Penanggung jawab / CT / VS |
|---|---|---|
| BR-011 | Formulir dan titik akhir registrasi publik tidak tersedia. | Identitas / VS-002 |
| BR-012 | Pembuatan akun hanya dapat dilakukan administrator berwenang. | Pengguna / CT-003 / VS-009 |
| BR-013 | Kredensial pengguna aktif yang benar membentuk sesi aman dengan penggantian pengenal sesi. | Identitas / CT-001 / VS-002 |
| BR-014 | Kesalahan masuk tidak mengungkap apakah alamat surel terdaftar. | Identitas / CT-001 / VS-002 |
| BR-015 | Akun nonaktif atau terhapus sementara tidak dapat masuk. | Identitas / CT-001 / VS-002 |
| BR-016 | Percobaan masuk gagal berulang dibatasi kecepatannya. | Identitas / CT-001 / VS-002 |
| BR-017 | Keluar mengakhiri sesi dan menolak akses ulang ke halaman terlindungi. | Identitas / CT-002 / VS-002 |
| BR-018 | Kata sandi disimpan sebagai hash dan tidak pernah muncul pada respons/log. | Identitas/Pengguna / CT-003/004 |
| BR-019 | Penerbitan, daftar metadata, dan pencabutan token mengikuti kemampuan, kedaluwarsa, serta aturan rahasia hanya ditampilkan sekali. | API-AUTH-001 / VS-002 |
| BR-020 | Keberhasilan dan kegagalan masuk dicatat tanpa menyimpan kredensial. | LoginLog / CT-001 / VS-012 |

## Pengendalian Akses (BR-021–030)

| ID | Kebutuhan | Penanggung jawab / CT / VS |
|---|---|---|
| BR-021 | Kunci izin mengikuti pola `module.resource.action`. | Pengendalian akses / CT-008 / VS-010 |
| BR-022 | Daftar izin didefinisikan di kode dan sinkronisasinya dapat diulang. | Pengendalian akses / CT-008 / VS-010 |
| BR-023 | Admin berwenang dapat membuat/mengubah peran dengan nama dan penjaga autentikasi valid. | Pengendalian akses / CT-007 / VS-010 |
| BR-024 | Admin berwenang dapat menambah/mencabut peran pengguna. | Pengendalian akses / CT-006 / VS-010 |
| BR-025 | Setiap mutasi diperiksa oleh Policy/Gate di sisi server. | Pengendalian akses / G03 / VS-010 |
| BR-026 | Pengendali tampilan berbasis izin menyembunyikan/menonaktifkan kendali tanpa menggantikan otorisasi server. | UI / NC-UI-006 / VS-007 |
| BR-027 | Pratinjau izin efektif mencerminkan penugasan peran aktual. | Pengendalian akses / CT-009 / VS-010 |
| BR-028 | Super-admin aktif terakhir terlindungi dari kehilangan akses tanpa sengaja. | Pengendalian akses / CT-006 / VS-010 |
| BR-029 | Perubahan peran/izin berlaku pada permintaan web/API berikutnya. | Pengendalian akses / CT-006/008 / VS-010 |
| BR-030 | Kemampuan token tidak dapat melewati penolakan RBAC. | Pengendalian akses/API / G03/G09 |

## Pengguna (BR-031–040)

| ID | Kebutuhan | Penanggung jawab / CT / VS |
|---|---|---|
| BR-031 | Administrator berizin melihat daftar pengguna dengan paginasi, pencarian, penyaring, dan pengurutan di server. | Pengguna / VS-009, NC-UI-001 |
| BR-032 | Admin dapat membuat akun dengan surel unik tervalidasi. | Pengguna / CT-003 / VS-009 |
| BR-033 | Admin hanya dapat mengubah atribut pengguna yang diizinkan. | Pengguna / CT-004 / VS-009 |
| BR-034 | Penghapusan sementara pengguna tidak menghilangkan catatan audit. | Pengguna / CT-005 / VS-009 |
| BR-035 | Administrator berizin memulihkan pengguna terhapus sementara dengan aturan keunikan identitas. | Pengguna / CT-005 / VS-009 |
| BR-036 | Avatar menampilkan foto unggahan atau inisial tetap sebagai cadangan. | Pengguna / NC-UI-015 / VS-009 |
| BR-037 | Pembuatan/pengubahan berhasil memunculkan notifikasi singkat beraksen dan sorotan baris terdampak 1–2 detik. | UI/Pengguna / VS-009 |
| BR-038 | Ekspor dan tindakan massal hanya berlaku pada data yang diizinkan. | Pengguna / CT-019/020 / VS-009 |
| BR-039 | Mutasi pengguna menghasilkan audit perubahan yang telah disaring. | Pengguna/Audit / CT-003/004/005 |
| BR-040 | REST v1 menyediakan daftar/detail/buat/ubah, tanpa hapus/pulihkan pengguna. | Pengguna/API / VS-009, ADR-023 |

## Impersonasi (BR-041–050)

| ID | Kebutuhan | Penanggung jawab / CT / VS |
|---|---|---|
| BR-041 | Hanya operator web dengan izin khusus dapat memulai impersonasi. | Impersonasi / CT-011 / VS-014 |
| BR-042 | Operator wajib mengisi alasan bermakna yang tidak kosong. | Impersonasi / CT-011 / VS-014 |
| BR-043 | Target diri sendiri, nonaktif, terhapus, atau berhak lebih tinggi ditolak. | Impersonasi / CT-011 / VS-014 |
| BR-044 | Sesi berakhir paling lambat 15 menit tanpa perpanjangan otomatis. | Impersonasi / CT-011/012 |
| BR-045 | Impersonasi bertingkat ditolak. | Impersonasi / CT-011 |
| BR-046 | Ruang kerja selalu menampilkan identitas target dan tombol berhenti. | Kerangka antarmuka/Impersonasi / VS-014 |
| BR-047 | Perubahan kata sandi, keamanan, peran/izin, serta penghapusan pengguna dilarang. | Impersonasi / G03 / VS-014 |
| BR-048 | Tindakan tulis lain hanya boleh melalui daftar izin modul dan pemeriksaan sisi server. | Impersonasi / CT-011 / VS-014 |
| BR-049 | Audit menyimpan aktor asli, aktor efektif, dan referensi sesi. | Audit / CT-011/012 / VS-014 |
| BR-050 | REST API tidak menyediakan titik akhir maupun token impersonasi. | API / G09 / VS-014 |

## Pengaturan Global (BR-051–060)

| ID | Kebutuhan | Penanggung jawab / CT / VS |
|---|---|---|
| BR-051 | Kunci, tipe, dan nilai bawaan pengaturan didaftarkan dalam kode. | Pengaturan / CT-010 / VS-011 |
| BR-052 | Kunci tidak dikenal dan nilai dengan tipe salah ditolak. | Pengaturan / CT-010 / VS-011 |
| BR-053 | Minimal karakter pencarian dapat diatur; bawaan 3, rentang 1–10. | Pengaturan / CT-010 / VS-011 |
| BR-054 | Jeda pencarian dapat diatur; bawaan 350 ms, rentang 100–2000 ms. | Pengaturan / CT-010 / VS-011 |
| BR-055 | Jumlah baris bawaan dapat diatur; nilai awal 10. | Pengaturan / CT-010 / VS-011 |
| BR-056 | Pilihan baris berupa larik bilangan bulat; awal `[10,25,50,100]`. | Pengaturan / CT-010 / VS-011 |
| BR-057 | Jumlah baris bawaan harus termasuk dalam pilihan yang diizinkan. | Pengaturan / CT-010 / VS-011 |
| BR-058 | Preferensi pengguna mengesampingkan nilai UI global hanya untuk dirinya sendiri. | Preferensi / CT-018 / VS-011 |
| BR-059 | Perubahan pengaturan mengosongkan tembolok terkait dan berlaku pada permintaan baru. | Pengaturan / CT-010 / VS-011 |
| BR-060 | API hanya mengungkap kunci pengaturan yang masuk daftar izin. | Pengaturan/API / G09 / VS-011 |

## Log Audit dan Masuk (BR-061–075)

| ID | Kebutuhan | Penanggung jawab / CT / VS |
|---|---|---|
| BR-061 | Masuk melalui Web yang berhasil mencatat pengguna, sumber, dan waktu kejadian. | LoginLog / CT-001 / VS-012 |
| BR-062 | Masuk gagal dicatat tanpa kata sandi atau token rahasia. | LoginLog / CT-001 / VS-012 |
| BR-063 | Daftar Log Masuk memiliki penyaring berizin dan paginasi server. | LoginLog / CT-014 / VS-012 |
| BR-064 | API Log Masuk hanya-baca tetap memeriksa otorisasi. | LoginLog/API / CT-014 / VS-012 |
| BR-065 | Mutasi mencatat modul, kejadian, subjek, aktor, dan perubahan aman. | Audit / VS-013 |
| BR-066 | Perubahan audit tidak memuat kata sandi, token, atau pengaturan rahasia. | Audit / G07 / VS-013 |
| BR-067 | Mutasi saat impersonasi mencatat kedua aktor. | Audit / CT-011/012 / VS-013 |
| BR-068 | Audit dapat difilter berdasarkan aktor, tanggal, modul, dan kejadian. | Audit / CT-013 / VS-013 |
| BR-069 | Aplikasi tidak menyediakan penyuntingan catatan audit. | Audit / G07 / VS-013 |
| BR-070 | API audit hanya-baca membutuhkan izin khusus. | Audit/API / CT-013 / VS-013 |
| BR-071 | Retensi audit biasa memiliki nilai awal 365 hari. | Audit / VS-013 |
| BR-072 | Retensi Log Masuk memiliki nilai awal 180 hari. | LoginLog / VS-012 |
| BR-073 | Peristiwa akses/keamanan/impersonasi kritis tidak dibersihkan otomatis. | Audit / VS-013 |
| BR-074 | Pembersihan terjadwal menyediakan simulasi dan laporan hasil. | Audit/Pengoperasian / VS-013 |
| BR-075 | Penghapusan log kritis memerlukan prosedur administrasi yang disetujui secara terpisah. | Audit/Pengoperasian / VS-013 |

## Antarmuka Pengguna (BR-076–095)

| ID | Kebutuhan | Penanggung jawab / CT / VS |
|---|---|---|
| BR-076 | Seluruh ruang kerja menggunakan judul/aksi dari `NusaPageHeader`. | UI / NC-UI-004 / VS-003 |
| BR-077 | Bilah samping terang bersih, sedangkan tombol lipat berada pada bilah navigasi atas. | Kerangka antarmuka / VS-003 |
| BR-078 | Petunjuk mengambang bilah samping terlipat terlihat penuh dan mengikuti aksen. | Kerangka antarmuka / VS-003 |
| BR-079 | Kepala bilah samping dan bilah navigasi atas tetap diam serta menjadi efek kaca saat pengguliran. | Kerangka antarmuka / VS-003 |
| BR-080 | Bilah gulir boleh disembunyikan tanpa menghilangkan kemampuan pengguliran. | Kerangka antarmuka / VS-003 |
| BR-081 | Sebelas warna aksen menyelaraskan tombol, notifikasi singkat, dan petunjuk mengambang. | UI / CT-018 / VS-003 |
| BR-082 | Palet perintah dan dialog tetap terbaca dalam mode gelap. | UI / NC-UI-007 / VS-007 |
| BR-083 | Menu avatar kanan atas menyediakan profil dan keluar. | Kerangka antarmuka / NC-UI-015 / VS-003 |
| BR-084 | Palet perintah memiliki ikon, Ctrl+K, dan perintah sesuai izin. | UI / NC-UI-007 / VS-007 |
| BR-085 | Kombinasi peramban Ctrl+N dan Ctrl+E tidak digunakan. | UI / VS-007 |
| BR-086 | Operasi CRUD memakai halaman, panel samping, atau dialog sesuai kompleksitas. | UI / NC-UI-002/003 / VS-005 |
| BR-087 | Perubahan formulir yang belum disimpan melindungi navigasi maupun penutupan formulir. | UI / NC-UI-010 / VS-005 |
| BR-088 | Tabel memproses search, pengurutan, penyaring, dan paginasi di server. | UI / NC-UI-001 / VS-006 |
| BR-089 | Pencarian mengikuti minimal karakter/jeda pencarian serta mengatur ulang saat kosong. | UI / NC-UI-013 / VS-006 |
| BR-090 | Perubahan pencarian/penyaring/ukuran halaman kembali ke halaman pertama dan menghindari hasil kedaluwarsa. | UI / NC-UI-014 / VS-006 |
| BR-091 | Paginasi menyediakan total, tombol awal/sebelumnya/nomor/elipsis/berikutnya/akhir dan menu tarik turun ukuran. | UI / NC-UI-014 / VS-006 |
| BR-092 | Tampilan tersimpan, visibilitas kolom, dan tindakan massal menghormati izin. | UI / CT-017/019 / VS-006 |
| BR-093 | Ekspor tabel memakai menu tarik turun format dengan ikon dan pemeriksaan izin. | UI / CT-020 / VS-006 |
| BR-094 | Panduan ruang kerja menyediakan gambar, contoh, dan pintasan yang dapat diakses. | UI / NC-UI-008 / VS-008 |
| BR-095 | Kartu informasi, lencana, keadaan kosong, linimasa, dan notifikasi mencerminkan data modul. | UI / NC-UI-005/009/011/012 / VS-008 |

## Registri Modul dan Kesehatan Sistem (BR-096–105)

| ID | Kebutuhan | Penanggung jawab / CT / VS |
|---|---|---|
| BR-096 | Setiap modul memiliki manifest kode dan dependensi yang unik. | Registri / CT-015 / VS-015 |
| BR-097 | Penemuan modul memvalidasi penyedia layanan, rute, izin, dan navigasi. | Registri / CT-015 / VS-015 |
| BR-098 | Modul nonaktif hilang dari navigasi tanpa melewati otorisasi URL. | Registri / CT-015 / VS-015 |
| BR-099 | Sinkronisasi izin mengenali manifest modul aktif secara idempoten tanpa duplikasi. | Registri/Pengendalian akses / CT-008/015 / VS-015 |
| BR-100 | API registri modul hanya menyampaikan metadata yang diizinkan. | Registri/API / CT-015 / VS-015 |
| BR-101 | Kesehatan sistem memeriksa koneksi basis data. | Kesehatan sistem / CT-016 / VS-015 |
| BR-102 | Gangguan SSR dilaporkan tanpa membocorkan konfigurasi. | Kesehatan sistem / CT-016 / VS-015 |
| BR-103 | Kesehatan sistem melaporkan status penjadwal/pekerja antrean jika digunakan. | Kesehatan sistem / CT-016 / VS-015 |
| BR-104 | API kesehatan sistem hanya memberi status minimum yang terlindungi. | Kesehatan sistem/API / CT-016 / VS-015 |
| BR-105 | Panduan penerapan menjelaskan mulai ulang, diagnostik, dan pemulihan tanpa Docker. | Kesehatan sistem/Pengoperasian / VS-016 |

## Tambahan A02 — Pemasangan (BR-106–110)

| ID | Kebutuhan | Penanggung jawab / CT / VS |
|---|---|---|
| BR-106 | `nusacore:setup --check` memeriksa prasyarat tanpa mengubah data atau berkas. | CT-023 / VS-001 |
| BR-107 | Pemasangan awal memeriksa PHP, ekstensi, PostgreSQL, konfigurasi, penyimpanan, SSR, dan penjadwal. | CT-023 / VS-001 |
| BR-108 | Migrasi dan pembuatan admin pertama memerlukan konfirmasi. | CT-023 / VS-001 |
| BR-109 | Pemasangan dapat diulang tanpa menduplikasi administrator awal, mereset migrasi, atau mengungkap rahasia. | CT-023 / VS-001 |
| BR-110 | Pemasangan awal melaporkan tahap berhasil/gagal dan tindakan manual yang tersisa. | CT-023 / VS-001 |

## Tambahan A02 — Diagnostik (BR-111–115)

| ID | Kebutuhan | Penanggung jawab / CT / VS |
|---|---|---|
| BR-111 | Kesehatan Sistem menampilkan versi lingkungan eksekusi, PostgreSQL, SSR, antrean, dan penjadwal. | CT-024 / VS-015 |
| BR-112 | Diagnostik memeriksa kapasitas/writable penyimpanan dan status yang aman. | CT-024 / VS-015 |
| BR-113 | Kartu cadangan menampilkan bukti dan waktu cadangan terakhir yang terverifikasi, bukan sekadar jadwal pekerjaan. | CT-024 / VS-015 |
| BR-114 | Setiap pemeriksaan menghasilkan status sehat/peringatan/kritis, waktu pemeriksaan, serta panduan yang disaring. | CT-024 / VS-015 |
| BR-115 | Penyegaran diagnostik hanya-baca, berizin, dan tidak memperbaiki server otomatis. | CT-024 / VS-015 |

## Tambahan A02 — Media (BR-116–120)

| ID | Kebutuhan | Penanggung jawab / CT / VS |
|---|---|---|
| BR-116 | Fondasi menyediakan kontrak unggah, lampirkan, ganti, dan hapus media. | CT-025 / VS-004 |
| BR-117 | Server memvalidasi media berdasarkan MIME, isi sebenarnya, ekstensi, dan ukuran. | CT-025 / VS-004 |
| BR-118 | Unduh dan perubahan media privat memerlukan otorisasi sumber daya pemilik. | CT-025 / VS-004/009 |
| BR-119 | Avatar pengguna memakai fondasi media dan inisial sebagai cadangan. | CT-025 / VS-009 |
| BR-120 | Kegagalan penggantian menjaga media lama dan membersihkan berkas yatim secara aman. | CT-025 / VS-009 |

## Tambahan A02 — Penanda Fitur (BR-121–125)

| ID | Kebutuhan | Penanggung jawab / CT / VS |
|---|---|---|
| BR-121 | Kode mendefinisikan nama, nilai bawaan, editabilitas, dan dependensi penanda fitur. | CT-026 / VS-011 |
| BR-122 | Admin hanya dapat mengubah nilai pengganti pada penanda terdaftar yang boleh disunting. | CT-026 / VS-011 |
| BR-123 | Modul/fitur nonaktif ditolak sisi server walaupun URL diakses langsung. | CT-026 / VS-011 |
| BR-124 | Fitur aktif tetap memerlukan Policy/Gate; UI mengikuti status efektif. | CT-026 / VS-011 |
| BR-125 | Perubahan penanda fitur diaudit dan tembolok terkait disegarkan. | CT-026 / VS-011 |

## Tambahan A02 — Kompatibilitas (BR-126–130)

| ID | Kebutuhan | Penanggung jawab / CT / VS |
|---|---|---|
| BR-126 | Manifest menyimpan versi fondasi, cetak biru, dan skema. | CT-027 / VS-001/016 |
| BR-127 | `nusacore:about` menampilkan versi tanpa mengubah sistem. | CT-027 / VS-016 |
| BR-128 | `nusacore:doctor` melaporkan ketidakcocokan versi/dependensi. | CT-027 / VS-016 |
| BR-129 | Rilis menyediakan riwayat perubahan, matriks kompatibilitas, panduan peningkatan, dan kebijakan rilis. | CT-027 / VS-016 |
| BR-130 | Peningkatan versi memerlukan penggabungan manual terawasi tanpa menimpa kode aplikasi turunan. | CT-027 / VS-016 |

## Kebutuhan Nonfungsional (NFR-001–028)

| ID | Kebutuhan yang diuji | Bukti yang direncanakan / gerbang |
|---|---|---|
| NFR-001 | Semua mutasi terlindungi melalui Policy/Gate sisi server. | Uji penolakan rute / G03 |
| NFR-002 | Kemampuan token dan RBAC diperiksa bersama pada setiap permintaan. | Uji token dan izin tiap permintaan / G09 |
| NFR-003 | Hash, token, dan konfigurasi rahasia tidak muncul pada respons/log. | Uji penyamaran respons/log / G07/G09 |
| NFR-004 | Seluruh relasi entitas NusaCore mempertahankan integritas ULID. | Uji migrasi baru dan pemulihan / G02 |
| NFR-005 | Sinkronisasi peran/izin dapat diulang tanpa penghapusan destruktif otomatis. | Uji sinkronisasi berulang / G02/G03 |
| NFR-006 | Formulir memiliki label, pesan kesalahan, dan kendali fokus yang baik. | Pemeriksaan papan ketik manual / G05 |
| NFR-007 | Tema terang/gelap dan aksen mempertahankan kontras yang terbaca. | Pemeriksaan visual tema/aksen / G05 |
| NFR-008 | SSR Inertia terhidrasi tanpa ketidaksesuaian HTML. | Uji awal SSR / G06 |
| NFR-009 | Kode perenderan server tidak mengakses API peramban secara langsung. | Uji SSR dan telaah statis / G06 |
| NFR-010 | Prosedur mulai ulang, deteksi gangguan, dan pemulihan SSR terdokumentasi dan dapat diuji. | Latihan pemulihan layanan / G06 |
| NFR-011 | Batas kueri pencarian dan paginasi mencegah pemindaian data tanpa batas. | Data awal besar dan telaah kueri / G04 |
| NFR-012 | Pengurutan dan penyaring API hanya menerima atribut pada daftar izin. | Uji atribut tidak sah/injeksi / G09 |
| NFR-013 | Masuk, penerbitan token, dan titik akhir berat memiliki rate limit. | Uji respons 429 / G09 |
| NFR-014 | Titik akhir eksternal tercakup OpenAPI dan pengujian kontrak. | Laporan cakupan spesifikasi / G09 |
| NFR-015 | Audit terlacak pada jalur Web maupun API. | Uji kedua jalur Web/API / G07 |
| NFR-016 | Pemulihan cadangan PostgreSQL dapat diuji pada lingkungan referensi. | Latihan pemulihan cadangan / G08 |
| NFR-017 | Pengembangan lokal dapat berjalan tanpa Docker. | Daftar periksa pemasangan / G01 |
| NFR-018 | Wayfinder/Boost tidak terdapat pada dependensi maupun impor. | Pemeriksaan kode dan manifest / G01 |
| NFR-019 | Setiap VS mempunyai PLAN, persetujuan, REPORT, dan serah terima. | Keluaran check-plan/check-report / G08 |
| NFR-020 | Web dan API tidak menduplikasi aturan pada Aksi lapisan aplikasi. | Telaah arsitektur / G01 |
| NFR-021 | Pemasangan awal `--check` tidak mengubah data; mutasi memerlukan konfirmasi. | Uji integrasi CLI tanpa perubahan / G01/G04 |
| NFR-022 | Pemasangan awal ulang menjaga data/rahasia dan melaporkan kegagalan parsial. | Uji pengulangan/kegagalan / G02/G04 |
| NFR-023 | Diagnostik menyamarkan rahasia dan membatasi informasi berdasarkan izin. | Uji pembatasan rincian/rahasia / G03/G07 |
| NFR-024 | Pemeriksaan diagnostik dibatasi, hanya-baca, dan melaporkan keadaan belum diketahui ketika bukti tidak tersedia; jangan memberi status sehat palsu. | Uji layanan gagal dan bukti tidak tersedia / G04 |
| NFR-025 | Media privat, berizin, tervalidasi, dan aman saat gagal diganti. | Uji keamanan media / G02/G03 |
| NFR-026 | Penanda fitur ditegakkan sisi server bersama RBAC dan pembaruan tembolok. | Uji penolakan titik akhir fitur / G03 |
| NFR-027 | Peningkatan versi tidak menimpa kode sumber khusus atau memasang paket terlarang. | Telaah peningkatan versi / G01/G08 |
| NFR-028 | Klaim kompatibilitas harus disertai bukti pengujian nyata. | Bukti versi/lingkungan aktual / G08 |

**Keterlacakan:** 130 BR dan 28 NFR wajib dipetakan ke pelaksana, CT/VS, pengujian, dan bukti penerimaan. Register ini menjadi acuan saat menulis PLAN per VS; pengembangan belum diizinkan hanya karena dokumen tersedia.
