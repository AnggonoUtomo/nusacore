# NusaCore — Master Blueprint v1.0.2

Istilah teknis dijelaskan pada [Daftar Istilah](GLOSSARY.md).

**Status:** Rilis dokumen acuan pengembangan. **Arsitektur:** Dibekukan bersama A01, A02, dan A03. **Implementasi:** Belum diizinkan tanpa persetujuan PLAN per VS.

## 1. Tujuan dan ruang lingkup

NusaCore adalah fondasi aplikasi organisasi berskala besar untuk satu organisasi. NusaCore didistribusikan sebagai **templat proyek** yang dapat digunakan ulang pada PIMS, NusaLab, QMS, dan aplikasi turunan lain. Distribusinya tidak berupa layanan SaaS untuk banyak organisasi, paket Composer, atau sistem layanan mikro.

Fondasi meliputi Kerangka antarmuka, Identitas, Manajemen Pengguna, Pengendalian Akses, Pengaturan Global, Impersonasi, Log Audit, Log Masuk, Registri Modul, dan Kesehatan Sistem. Amendemen A02 menambah perintah pemasangan awal, diagnostik lanjutan, fondasi media, penanda fitur, serta kebijakan peningkatan versi tanpa membuat lima modul bisnis baru.

Di luar cakupan v1.0.2: registrasi pengguna publik, pengelolaan banyak organisasi, OAuth2 server publik, pengelola media penuh, peningkatan kode sumber otomatis, aplikasi Web yang memakai REST API miliknya sendiri, impersonasi API, dan fitur bisnis khusus pelanggan, mesin alur kerja generik, serta penagihan.

## 2. Teknologi dan keputusan pokok

| Bagian | Ketentuan |
|---|---|
| Sisi server | Laravel 13; versi PHP dipastikan sesuai persyaratan resmi saat implementasi |
| Web | Inertia React TypeScript dengan SSR, hidrasi, dan Ziggy konvensional |
| Basis data | PostgreSQL; ULID pada entitas NusaCore dan kunci asing terkait |
| Autentikasi | Sesi Laravel untuk Web; token Sanctum untuk klien eksternal |
| Otorisasi | Spatie Permission, Policy/Gate; izin didefinisikan dalam kode, peran dikelola melalui UI |
| Audit | Spatie Activitylog dan catatan khusus dua aktor serta masuk |
| Antarmuka | Tailwind/shadcn/ui, Sonner, 15 komponen Nusa, 11 warna aksen |
| Tembolok/antrean | Penggerak basis data dapat menjadi dasar; Redis opsional |
| Pengembangan | Langsung pada sistem operasi komputer/server, tanpa Docker |
| Penerapan | Server lokal pelanggan atau VPS; SSR menggunakan proses Node terkelola |
| Distribusi | Templat proyek dengan panduan penggunaan dan peningkatan versi |

**Larangan tegas:** `laravel/wayfinder` dan `laravel/boost` tidak boleh diinstal, dipanggil, diimpor, atau direkomendasikan sebagai bagian pengembangan. Pemeriksaan dependensi menjadi gerbang mutu. Setiap perubahan pada keputusan yang telah dibekukan harus melalui amendemen/ADR dan persetujuan pengguna.

## 3. Arsitektur modular

```text
app/
├── Core/
│   ├── Contracts/
│   ├── Media/
│   ├── Features/
│   └── Support/
└── Modules/
    ├── System/
    │   ├── Identity/
    │   ├── UserManagement/
    │   ├── AccessControl/
    │   ├── Impersonation/
    │   ├── GlobalSettings/
    │   ├── AuditLog/
    │   ├── LoginLog/
    │   ├── ModuleRegistry/
    │   └── SystemHealth/
    ├── Academic/
    └── Laboratory/
```

Setiap modul memakai bagian yang dibutuhkan dari `Application/{Actions,Queries,DTOs}`, `Domain/{Rules,Contracts}`, `Infrastructure`, `Http/{Web,Api/V1,Requests,Resources}`, `Policies`, `Providers`, `database/{migrations,seeders}`, `Routes`, dan `Tests` sesuai [A09](amendments/AMENDMENT-A09.md). Halaman fondasi berada di resources/js/Pages/System; lihat [panduan struktur](../implementation/MODULE_STRUCTURE.md). Jangan membuat direktori kosong semata-mata untuk memenuhi pola.

Pengendali menerima permintaan dan menyerahkan operasi ke aksi/kueri lapisan aplikasi. Aturan domain tidak bergantung pada HTTP atau React. Modul tidak boleh mengubah tabel modul lain secara langsung tanpa kontrak publik. Registri menggunakan manifest kode berisi kunci unik, namespace, dependensi, penyedia layanan, rute, izin, dan navigasi; menyembunyikan menu **bukan** pengganti otorisasi sisi server.

## 4. Dua antarmuka, satu aturan bisnis

**Web internal:** Inertia React SSR menggunakan sesi, rute Web Laravel, pengendali, dan respons Inertia atau pengalihan. Web **tidak memanggil REST API sendiri** untuk CRUD.

**Klien eksternal/seluler:** REST JSON `/api/v1` dengan token Sanctum Bearer, kemampuan, dan Policy/Gate. Kedua jalur memakai aksi/kueri lapisan aplikasi yang sama dengan validasi dan representasi respons sesuai jalur antarmuka. Titik akhir yang tidak tercantum dalam Matriks Eksposur API tidak boleh dibuat. Impersonasi hanya pada Web.

REST API menggunakan ULID sebagai teks, waktu ISO 8601 UTC, respons sumber daya `data`, daftar `data/meta/links`, dan kode status standar 201/204/401/403/404/409/422/429/500. Kesalahan tidak boleh membuka jejak kesalahan atau rahasia. Penyaring/pengurutan dibatasi pada atribut yang terdaftar; batas `per_page` API berdiri sendiri dari preferensi tabel Web. OpenAPI menjadi kontrak yang dilengkapi dan diuji per VS.

## 5. Identitas, peran, dan izin

Pembuatan akun hanya oleh admin. Pengguna nonaktif/terhapus tidak dapat masuk. Kata sandi di-hash dan tidak dicatat pada log. Izin memakai pola `module.resource.action` serta sinkronisasi dari kode; peran ditata melalui UI. Pemeriksaan akhir dilakukan oleh Policy/Gate pada server, termasuk terhadap token API. Perubahan izin harus berlaku pada permintaan berikutnya; akun super-admin aktif terakhir terlindungi dari kehilangan akses tanpa sengaja.

Impersonasi hanya dimulai operator berizin dengan alasan wajib, bukan terhadap diri sendiri, akun nonaktif/terhapus, atau pengguna dengan hak lebih tinggi. Durasi paling lama 15 menit tanpa perpanjangan otomatis atau sesi bertingkat. Aksi keamanan, kata sandi, peran/izin, dan penghapusan pengguna dilarang; tindakan tulis lainnya harus melalui daftar izin. UI wajib menampilkan identitas target dan tombol berhenti. Audit mencatat aktor asli serta aktor efektif.

## 6. Kontrak basis data

| Tabel | Kolom inti dan aturan |
|---|---|
| `users` | `id` ULID; `name`, `email` unik termasuk akun terhapus sementara, `email_verified_at`, `password`, `avatar_path` boleh kosong, `is_active`, `last_login_at`, `remember_token`, waktu pembuatan/perubahan, `deleted_at` |
| `roles`, `permissions` | `id` ULID, `name`, `guard_name`, waktu; unik berdasarkan `(name, guard_name)`; definisi izin berasal dari kode |
| `model_has_roles`, `model_has_permissions`, `role_has_permissions` | Kunci asing, relasi polimorfis, indeks, dan keunikan gabungan yang kompatibel dengan Spatie; `model_id` mendukung ULID |
| `global_settings` | `id` ULID, `key` unik, `group`, `type`, `value` JSONB, `is_public`, `is_editable`, `updated_by` ULID boleh kosong, waktu |
| `user_preferences` | `id` ULID, `user_id` unik dan berkunci asing, `theme`, `accent`, `sidebar_collapsed`, `preferences` JSONB, waktu |
| `saved_table_views` | `id` ULID, `owner_user_id` berkunci asing, `table_id`, `name`, `visibility`, `definition` JSONB, `is_default`, waktu; nama unik menurut pemilik/tabel |
| `impersonation_sessions` | `id` ULID, `original_actor_id` dan `target_user_id` berkunci asing, `reason`, `started_at`, `expires_at`, `ended_at`, `ended_reason`, `client_context` JSONB |
| `audit_logs` | `id` ULID, `actor_id`, `effective_actor_id`, `impersonation_session_id`, `source`, `module`, `event`, `subject_type`, `subject_id`, `old_values`/`new_values`/`context` JSONB, `created_at`; isi tidak dapat diedit melalui aplikasi |
| `login_logs` | `id` ULID, `user_id` boleh kosong, `identifier_masked`, `outcome`, `source`, `ip_address`, `user_agent`, `occurred_at`, `context` JSONB; tanpa kredensial rahasia |
| `notifications` | Struktur notifikasi Laravel; relasi pengguna mendukung ULID dan indeks status dibaca/belum dibaca |
| `personal_access_tokens` | Struktur Sanctum; relasi polimorfis pemilik mendukung ULID, token disimpan sebagai hash, kemampuan, waktu penggunaan/kedaluwarsa |
| `media` | Struktur Spatie Media Library yang kompatibel dengan relasi pemilik ULID; kunci utama internal pustaka tidak diubah sembarangan |

Seluruh waktu disimpan dalam UTC. Kunci asing, indeks, migrasi baru/pemulihan perubahan, dan pengisi data awal harus diuji. Penghapusan akun tidak boleh menghilangkan bukti audit. Audit operasional memiliki retensi awal 365 hari dan Log Masuk 180 hari; catatan kritis terkait akses/keamanan/impersonasi dikecualikan dari pembersihan biasa. Pembersihan terjadwal mempunyai mode simulasi dan laporan hasil.

Pengaturan global memiliki registri bertipe dengan nilai awal `ui.table.search_min_chars=3` (rentang 1–10), `ui.table.search_debounce_ms=350` (100–2000 ms), `ui.table.page_size_default=10`, `ui.table.page_size_options=[10,25,50,100]`, serta opsi menampilkan total baris. Nilai ukuran bawaan harus termasuk daftar opsi. Preferensi UI pengguna dapat mengesampingkan bawaan aplikasi; kunci API yang dapat dibaca harus masuk daftar izin.

## 7. Kontrak komponen UI

Lima belas komponen yang dibekukan:

| ID | Komponen | Kontrak dan kriteria penerimaan |
|---|---|---|
| NC-UI-001 | `NusaDataTable<T>` | `tableId` stabil, ULID baris, paginasi/pengurutan/pencarian/penyaringan di server, tampilan tersimpan, visibilitas kolom, pilihan massal, ekspor, sorotan baris sesudah perubahan selama 1–2 detik |
| NC-UI-002 | `NusaFormSheet` | Buka/tutup terkendali, modus buat/ubah, pengiriman dan status memuat, perlindungan perubahan belum disimpan; panel samping dipilih sesuai konteks |
| NC-UI-003 | `NusaConfirmDialog` | Tingkat keparahan, judul/deskripsi yang dapat diakses, konfirmasi tegas, status menunggu dan nonaktif |
| NC-UI-004 | `NusaPageHeader` | Jejak navigasi, judul, deskripsi, tindakan, dan pintasan sesuai konteks |
| NC-UI-005 | `NusaStatCard` | Indikator modul adaptif, tren/ikon yang dapat diakses, keadaan memuat/kosong/gagal |
| NC-UI-006 | `NusaPermissionGuard` | Mendukung aturan `permission`, `anyOf`, dan `allOf` untuk tampilan; otorisasi sisi server tetap wajib |
| NC-UI-007 | `NusaCommandPalette` | Ctrl+K, ikon berwarna tiap perintah, registri konteks/izin, kontras gelap, pintasan yang tidak berbenturan dengan peramban |
| NC-UI-008 | `NusaUserGuide` | Pemicu mengambang per ruang kerja; panel panduan berisi tangkapan layar, contoh bermakna, serta pintasan |
| NC-UI-009 | `NusaActivityTimeline` | Kejadian, aktor asli/efektif, waktu, perubahan, dan konteks impersonasi |
| NC-UI-010 | `NusaFormField` | Label, deskripsi, kesalahan, penanda wajib, dan hubungan aksesibilitas yang jelas |
| NC-UI-011 | `NusaStatusBadge` | Warna status mempertahankan makna semantik; aksen digunakan untuk tindakan/keadaan yang sesuai |
| NC-UI-012 | `NusaEmptyState` | Variasi tanpa data, tanpa hasil, tanpa akses, dan kesalahan; ajakan tindakan yang aman |
| NC-UI-013 | `NusaFilterToolbar` | Minimum karakter dan jeda pencarian dari pengaturan; kembali ke halaman pertama, batalkan/abaikan respons lama |
| NC-UI-014 | `NusaPagination` | Awal/sebelumnya/nomor/elipsis/berikutnya/akhir, total baris, menu tarik turun ukuran halaman |
| NC-UI-015 | `NusaAvatar` | Foto dari Fondasi Media atau inisial tetap sebagai cadangan; konsisten pada tabel dan bilah atas |

Tema mempunyai 11 aksen: `default`, `clean-default`, `grey`, `stone`, `forest`, `ruby`, `quartz`, `aurora`, `cooper`, `safron`, `plum`. Pemilihan aksen tidak langsung menutup menu tarik turun. Tombol, notifikasi singkat, petunjuk mengambang, dan sorotan mengikuti aksen; lencana status mempertahankan makna semantik. Bilah samping terang harus bersih, tombol lipat pada bilah navigasi atas, petunjuk mengambang tidak terpotong, kepala tetap diam dan berkesan kaca saat digulir, bilah gulir tersembunyi tanpa mematikan pengguliran. Avatar kanan atas menyediakan profil dan keluar. CRUD boleh memakai halaman, panel samping, atau dialog sesuai kompleksitas, serta mencegah kehilangan perubahan belum disimpan.

Pencarian di server baru dijalankan setelah ambang karakter dan jeda jeda pencarian terpenuhi; hasil permintaan lama tidak boleh menimpa hasil terbaru. Pencarian, penyaring, atau perubahan ukuran halaman mengembalikan halaman ke pertama. Paginasi menampilkan total, tombol navigasi lengkap, dan menu tarik turun ukuran. Hindari pintasan peramban Ctrl+N/Ctrl+E. Komponen harus aman untuk SSR, responsif, dan dapat dioperasikan dengan papan ketik.

## 8. Amendemen A02: lima fondasi operasional

1. **Pemasangan:** `nusacore:setup` melalui CLI, `--check` tanpa perubahan, konfirmasi sebelum migrasi/admin pertama, aman dijalankan ulang, dan laporan tahap.
2. **Diagnostik:** pemeriksaan lingkungan eksekusi, PostgreSQL, SSR, antrean, penjadwal, penyimpanan/cakram, cadangan terverifikasi, dan keamanan dasar; hanya-baca, berizin, status sehat/peringatan/kritis.
3. **Media:** layanan `Core/Media` membungkus Spatie Media Library; unggah/validasi/otorisasi/ganti/hapus, privat sebagai bawaan, avatar konsumen pertama; tidak ada pengelola media tersendiri.
4. **Penanda fitur:** registri kode dengan nilai pengganti pengaturan bertipe; kemampuan efektif hanya bila modul aktif **dan** fitur aktif **dan** pengguna berizin. Perubahan dicatat dan tembolok disegarkan; tidak ada API mutasi baru.
5. **Peningkatan versi:** manifest versi fondasi/cetak biru/skema, `nusacore:about`, `nusacore:doctor`, changelog, matriks kompatibilitas, dan prosedur penggabungan manual. Dilarang memperbarui kode sumber khusus pelanggan secara otomatis.

Rincian operasional tersedia pada `amendments/AMENDMENT-A02.md` dan dokumen kontrak yang dirujuknya.

## 9. Katalog dan keterlacakan

Cetak biru memuat **BR-001–130**, **NFR-001–028**, **CT-001–027**, **ADR-001–028**, serta **VS-001–016**. Seluruh ID harus stabil. Setiap kebutuhan wajib memiliki pemilik, CT/VS terkait, kasus uji, dan bukti hasil. Rincian terdapat pada `requirements/REQUIREMENT_REGISTER.md`, `contracts/COMMAND_CONTRACTS.md`, `adr/ADR_REGISTER.md`, `vertical-slices/VS_CATALOG.md`, dan `requirements/TRACEABILITY.md`.

Penambahan A02 tidak mengubah jumlah VS. VS-001 menambahkan pemasangan awal/manifest, VS-004 media, VS-009 integrasi avatar, VS-011 penanda fitur, VS-015 diagnostik, dan VS-016 kebijakan peningkatan versi. API Fondasi Sumber daya tetap seperti matriks yang telah disetujui.

## 10. Gerbang penerimaan

| Gerbang | Bukti yang wajib tersedia |
|---|---|
| G01 Arsitektur | Batas modul, tidak ada Wayfinder/Boost, Inertia bukan pemakai REST internal |
| G02 Basis data | Migrasi/pemulihan perubahan, relasi ULID, pengisi data awal, indeks, integritas media |
| G03 Otorisasi | Policy/Gate dan kemampuan token, uji akses ditolak, penanda fitur |
| G04 Fungsional | CT termasuk masukan, kondisi gagal, transaksi, dan perilaku idempoten |
| G05 UI/UX | 15 komponen, keadaan UI, 11 aksen, kontras, papan ketik, pratinjau desain |
| G06 SSR | Perenderan server, hidrasi, akses API peramban yang aman, pemulihan proses |
| G07 Audit | Dua aktor, Log Masuk, penyamaran rahasia, retensi kritis |
| G08 Tata kelola | PLAN disetujui, pemeriksaan, REPORT, serah terima, kompatibilitas |
| G09 REST API | OpenAPI, eksposur yang diizinkan, kemampuan token, respons/error dan pengujian |

Kegagalan gerbang membuat VS tetap terbuka. Jangan menyatakan fitur atau versi pustaka teruji tanpa perintah, lingkungan, hasil, dan bukti pengujian aktual.

## 11. Alur kerja Codex standar PIMS

1. Baca AGENTS.md proyek bila tersedia, referensi AGENTS_NusaCore.md, Indeks, STATUS, dan satu VS yang dipilih.
2. Siapkan `PLAN.md` yang memuat BR/CT/ADR/UI/API, berkas, migrasi, risiko, batas pekerjaan, serta tes.
3. Minta persetujuan nyata pada `APPROVAL.md`; jalankan `check-plan`.
4. Implementasikan **satu VS sampai tuntas**, termasuk UI, data demo, API jika diekspos, serta seluruh pengujian.
5. Buat `REPORT.md`, jalankan `check-report`, selesaikan acceptance gate, lalu perbarui STATUS/NEXT_TASK/SESSION_HANDOFF/TASK_INDEX.
6. Commit/push hanya apabila diizinkan. Konflik kontrak memerlukan usulan amendemen dan persetujuan; agen tidak boleh mengambil keputusan sepihak.

## 12. Penerapan dan pemeliharaan

Penerapan menggunakan web server/PHP-FPM, PostgreSQL, proses SSR Node terkelola, penjadwal/pekerja antrean sesuai kebutuhan, HTTPS, pencadangan, pemulihan, dan pemantauan. Prosedur harus dapat dijalankan pada server lokal pelanggan/VPS tanpa Docker. Cadangan tidak dianggap terverifikasi hanya karena jadwal berjalan; uji pemulihan diperlukan. Kegagalan SSR harus terdeteksi, sedangkan mekanisme cadangan hanya boleh diklaim jika diuji.

Paket cetak biru ini merupakan acuan pengembangan. Pemasangan dan fondasi VS-001 yang telah diizinkan dicatat dalam `docsNusacore/implementation/tasks/TASK-002/` dan `TASK-003/` di direktori tugas yang sama; pekerjaan berikutnya mengikuti cakupan persetujuan yang berlaku. Status implementasi aktual tersedia pada [STATUS](../implementation/STATUS.md).

## 13. Standar bahasa A03

Seluruh dokumentasi dan instruksi Codex menggunakan bahasa Indonesia baku, jelas, dan konsisten. Nama kelas, metode, berkas, API, serta pengenal teknis dipertahankan. Koreksi editorial tidak boleh mengubah kontrak bisnis atau nomor ID. Lihat `amendments/AMENDMENT-A03.md`.

## 14. Rincian acuan yang dipertahankan

Struktur pendukung yang digunakan sesuai kebutuhan:

```text
app/Core/{Contracts,Media,Features,Support,Exceptions,Concerns}
app/Modules/System/<ModuleName>/module.php
app/Modules/{Academic,Laboratory}/<ModuleName>
resources/js/{Layouts,Components/Nusa,Pages,Hooks,Types}
routes/{web,api}.php
```

Berkas rute utama hanya menjadi pintu masuk yang mendelegasikan ke rute modul. Lapisan aplikasi mengoordinasikan transaksi/otorisasi; domain tidak bergantung pada jalur HTTP/UI. Abstraksi repositori hanya dibuat bila ada kebutuhan nyata. Manifest menyimpan nama, versi, penanda fitur, kapabilitas dan integrasi kesehatan selain penyedia layanan/rute/izin; penemuan deterministik, tembolok terdefinisi, dan migrasi modul dijalankan secara tegas/idempoten.

Kontrak kolom, indeks gabungan, keunikan, dan pengaturan awal lengkap ada pada [Kontrak Basis Data](database/DATABASE_CONTRACT.md). Termasuk `security.impersonation.max_minutes=15`, opsi ukuran halaman yang tidak kosong/terurut/unik, dan larangan penghapusan audit berantai. Penghapusan log kritis memerlukan prosedur administrasi yang disetujui secara terpisah.

Kontrak komponen beserta keadaan, aturan `permission`/`anyOf`/`allOf`, serta pintasan lengkap ada pada [Kontrak Komponen UI](ui-ux/COMPONENT_CONTRACT.md). Ctrl+K membuka palet, `/` memfokuskan pencarian bila aman, `?` membuka panduan; N/E/G→D/U hanya pada konteks yang mendukung dan di luar kolom masukan/editor. Impersonasi menampilkan hitung mundur durasi. CT-017 memberi tahu perubahan skema tampilan tersimpan; CT-019 mempertahankan pilihan baris gagal dan hasil tiap unsur.

Data contoh harus manusiawi, lengkap per modul, dan dapat diisi ulang secara idempoten hanya pada lingkungan pengembangan yang disetujui. Jangan menyimpan token/kata sandi produksi. Kredensial super-admin pengembangan berasal dari pemasangan lokal/variabel lingkungan yang terdokumentasi; tidak ada kata sandi bawaan publik yang ditanam dalam kode dan tidak ada pengisian data contoh otomatis di produksi.

Pada Web gunakan sesi/CSRF dan rute Inertia langsung. Pemeriksaan cakupan server berlaku juga pada pengisian atribut massal, tampilan tersimpan, notifikasi, ekspor, dan pekerjaan latar belakang. Token disimpan sebagai hash dan dapat dicabut. Kesalahan API selain validasi memakai `code` stabil dan `message` aman bila relevan; kemampuan token tidak melewati izin terkini. Setiap pasangan metode/jalur memiliki pengujian kontrak dan tidak boleh melampaui matriks eksposur.

## 15. Sasaran dan keputusan yang masih menunggu

Butir berikut dipulihkan dari catatan peninjauan sebelumnya dan **belum diputuskan**; pemulihan dokumentasi bukan persetujuan atas isinya:

| Butir | Usulan/pertanyaan yang dipertahankan | Status dan tindak lanjut |
|---|---|---|
| Sasaran kinerja daftar pengguna | Usulan p95 ≤ 800 ms pada server acuan dengan 10.000 data pengguna dan indeks yang sesuai; interaksi umum tetap tanggap setelah hidrasi | USULAN, BELUM DISETUJUI. Tetapkan kumpulan data, spesifikasi server, dan profil pengukuran; perubahan target memerlukan bukti terukur serta persetujuan pengguna |
| Jalur penerbitan token | Token pertama melalui Web; penerbitan berikutnya boleh melalui API terautentikasi dengan kemampuan khusus dan izin pengguna terkini | DISETUJUI pengguna, 9 Desember 2026: Web + API terautentikasi. Kemampuan/masa berlaku turunan tidak melampaui token asal. Lihat [API-AUTH-001](contracts/API-AUTH-001.md) dan [persetujuan TASK-004](../implementation/tasks/TASK-004/APPROVAL.md). Penerbitan anonim tetap dilarang |
| Operasional cadangan | Apakah penetapan jadwal dan penanggung jawab mengikuti panduan operasional aplikasi turunan? | MENUNGGU PENETAPAN per penerapan. Panduan tetap mewajibkan penanggung jawab, jadwal, retensi, enkripsi, dan uji pemulihan |

Arsitektur/UI, A01/A02, B01–B03, ADR-023–028, dan matriks API telah dicatat sebagai keputusan yang disetujui pada acuan sebelumnya. Persetujuan itu tidak mengizinkan implementasi tugas aplikasi. Versi PHP/Node/Laravel/PostgreSQL/Spatie/Sanctum/Inertia dan perintah operasional nyata diverifikasi saat pekerjaan implementasi terkait disetujui, bukan dianggap telah diuji oleh rilis dokumen.


Pelaksanaan kemampuan token VS-009 mengikuti [A04](amendments/AMENDMENT-A04.md), disetujui pengguna 10 Desember 2026: profile:write, users:read/create/update dan maksimal delapan kemampuan dipilih secara tegas; token lama tidak berubah. [API-USERS-001](contracts/API-USERS-001.md) merinci jalur profil/pengguna yang sudah ada pada matriks; tidak menambah API media, hapus/pulih atau penugasan peran.
