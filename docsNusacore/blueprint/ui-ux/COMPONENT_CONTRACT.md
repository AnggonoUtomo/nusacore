# Kontrak Komponen UI v1.0 — Dibekukan bersama A01 dan A02

Versi kontrak komponen tetap v1.0; dokumen ini dipelihara dalam paket v1.0.2. UI berarti antarmuka pengguna; SSR berarti perenderan awal pada server. Kelima belas pengenal komponen berikut dipertahankan.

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

## Keadaan dan interaksi bersama

Dokumentasikan keadaan memuat, kosong, gagal, nonaktif, serta berhasil/perubahan belum disimpan bila relevan. Semua komponen harus mendukung papan ketik, fokus/label jelas, kontras cukup, dan perenderan awal SSR yang aman.

Sebelas kunci aksen tetap: `default`, `clean-default`, `grey`, `stone`, `forest`, `ruby`, `quartz`, `aurora`, `cooper`, `safron`, `plum`. Pemilihan aksen tidak langsung menutup menu. Tombol, notifikasi singkat, petunjuk mengambang, dan sorotan mengikuti aksen; lencana status tetap membedakan makna. Ikon berwarna tetap dapat diakses, termasuk pada palet perintah mode gelap.

Bilah samping terang bersih; tombol lipat berada di bilah navigasi atas. Saat dilipat, ikon dan petunjuk mengambang tidak terpotong. Kepala bilah samping/bilah atas melekat dengan efek kaca saat digulir. Bilah gulir boleh disembunyikan tanpa mematikan pengguliran. Avatar kanan atas menyediakan profil/keluar; pusat notifikasi menampilkan data pengguna sendiri. Ekspor Excel/PDF mengikuti dukungan modul, izin, dan pemrosesan server.

Pembuatan, pembacaan, pengubahan, dan penghapusan (CRUD) memilih halaman, panel samping, atau dialog menurut kompleksitas. Lindungi navigasi/penutupan saat ada perubahan belum disimpan; jangan memaksakan semua formulir menjadi panel samping.

## Papan ketik, tabel, dan SSR

Ctrl+K membuka palet; `/` memfokuskan pencarian saat aman; `?` membuka panduan. Pintasan N, E, dan urutan G→D/U hanya berlaku pada konteks yang mendukung dan di luar kolom masukan/editor. Jangan mengambil alih Ctrl+N/Ctrl+E milik peramban. Tampilkan pintasan pada ruang kerja dan saring perintah menurut izin.

Minimum pencarian bawaan 3 karakter dan jeda 350 ms berasal dari pengaturan bertipe. Pencarian kosong mengatur ulang hasil. Pencarian, penyaring, atau ukuran halaman baru kembali ke halaman pertama; respons lama tidak menimpa hasil terbaru. Data paginasi dimuat server. Preferensi pengguna memakai pengaturan global sebagai cadangan.

Jangan mengakses `window`, `document`, atau `localStorage` saat perenderan server. Hidrasi harus konsisten dan umpan balik langsung dapat diakses. Gangguan SSR harus terdeteksi; mekanisme cadangan hanya boleh diklaim setelah diuji.

## Integrasi A02 dan acuan desain

`NusaAvatar` memakai layanan media bersama. Tabel, palet perintah, dan menu mengikuti penanda fitur efektif bersama izin, dengan pemeriksaan ulang pada server. Kesehatan Sistem memakai `NusaStatCard`/`NusaStatusBadge`. Tidak ada komponen ke-16 atau pengelola media umum.

[Purwarupa tampilan yang disetujui](https://nusacore-ui-review-ino-20261127.affectionatecrest3.chatgpt.site) merupakan acuan desain, bukan bukti implementasi basis data atau keamanan. Perubahan UI ditinjau terhadap acuan ini.

## Penerapan A05 pada TASK-013

[Amendemen A05](../amendments/AMENDMENT-A05.md) menambah varian presentation=dialog pada NC-UI-002 untuk popup tengah tambah/lihat/edit pengguna dan edit profil. mode view menyajikan informasi dan tombol Tutup; perlindungan fokus/draf tetap. ImageUploadField merupakan bagian formulir bersama di dalam NC-UI-010/015, bukan pengenal komponen ke-16. Crop/pratinjau gambar memakai sumber lokal sementara, dan kompresi WebP dilakukan saat simpan melalui layanan media bersama/Spatie.
