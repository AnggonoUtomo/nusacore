# Komponen Dasar NusaCore

## Proporsi bersama — TASK-033

Skala isi menggunakan `--nusa-font-body` (14 px), `--nusa-font-small` (13 px) dan `--nusa-font-caption` (12 px). Isian formulir memakai 16 px agar tetap terbaca di perangkat seluler. Tombol utama, penyaring dan navigasi tabel memakai tinggi minimal `--nusa-control-height` (44 px).

Checkbox memakai `--nusa-check-size` (18 px), label minimal 44 px dan jarak teks 12 px. Gunakan `.check-label`, `.permission-choice` untuk nama/deskripsi bertingkat, atau `.settings-toggle`; bungkus keterangan dengan `span`. Jangan menerapkan lebar/padding isian teks pada checkbox atau menjadikan seluruh label pilihan `display:block`. Pada matriks/seleksi tabel, label menyediakan area klik; ukuran kotak tetap proporsional.

Kolom tabel mempertahankan lebar minimum dan bergulir di dalam region tabel pada layar kecil. Referensi cakupan dan bukti: [TASK-033](tasks/TASK-033/REPORT.md).

Kontrak beku tetap [COMPONENT_CONTRACT](../blueprint/ui-ux/COMPONENT_CONTRACT.md). Catatan ini menjelaskan komponen VS-004/005/006/007 yang tersedia dan telah dipakai, bukan menambah komponen ke-16 atau menyelesaikan seluruh tahap UI.

| Komponen | Pemakaian dan keadaan |
|---|---|
| NusaPageHeader — NC-UI-004 | Judul/deskripsi/eyebrow/aksi, icon opsional, `breadcrumbs` opsional dan daftar `shortcuts` sesuai konteks. Daftar kosong menyembunyikan pintasan. Bilah atas tetap menyediakan jejak navigasi kerangka. |
| NusaStatCard — NC-UI-005 | `title`, `description`, `value`, `icon`, `state`, `trend`, `onRetry`. Nilai nol sah ditampilkan sebagai nol. Memuat, kosong/tidak tersedia dan gagal tidak menampilkan angka lama atau angka palsu. Tren memuat label dan arah tanpa mengasumsikan naik selalu baik. Dipakai pada dasbor akun. |
| NusaStatusBadge — NC-UI-011 | Nada success/warning/danger/neutral/info; teks selalu menyebut status. Status utama mempertahankan warna semantik pada semua aksen. Dipakai pada profil dan token. |
| NusaEmptyState — NC-UI-012 | Variasi empty/search/forbidden/error, judul/deskripsi dan action opsional. Tidak membuat tombol yang tidak diizinkan secara otomatis. Dipakai pada daftar token/notifikasi. |
| NusaConfirmDialog — NC-UI-003 | Buka/tutup terkendali, trigger opsional, judul/deskripsi, label konfirmasi, tingkat keparahan, pending/disabled/error serta `fallbackFocusRef`. Dipakai untuk pencabutan token melalui Web. |
| NusaAvatar — NC-UI-015 | Nama, sumber foto dari jalur pemilik berizin, ukuran small/medium/large. Cadangan inisial tetap dan pemulihan gambar gagal; tanpa pembacaan penyimpanan peramban saat SSR. Foto pengguna yang diunggah tetap integrasi VS-009. |

NusaConfirmDialog memakai Radix AlertDialog yang telah terpasang. Fokus awal ada pada Batal; Tab tertahan di dialog. Escape/Batal membatalkan ketika tidak sedang memproses. Saat menunggu, fokus berada pada isi dialog dan kedua tombol dinonaktifkan agar tindakan tidak dikirim dua kali. Saat gagal, pesan setempat muncul dan fokus kembali ke konfirmasi untuk mencoba lagi. Setelah ditutup fokus kembali ke pemicu; jika pemicu hilang karena item dihapus, fokus menuju rujukan cadangan milik halaman.

Token desain dasar berada di `resources/css/tokens.css`; tata letak kerangka di `shell.css` dan komponen dasar di `components.css`. Gunakan variabel permukaan/teks/aksen/status/jarak/sudut/fokus/lapisan bersama. Lapisan dialog 140 harus berada di atas latar 130. Perubahan aksen tetap melalui UiPreferencesProvider; jangan mengembalikan penguncian kontrol atau menunggu server sebelum mengubah tampilan.

Dasbor tetap menampilkan data akun sendiri; statistik organisasi dan linimasa masa depan belum tersedia. Komponen tabel/penjaga izin mengikuti VS-006/007; panduan/linimasa menyeluruh mengikuti VS-008. Bukti SSR keadaan komponen, dialog browser dan lebar 320–1440 piksel ada pada [TASK-006](tasks/TASK-006/REPORT.md).

## Formulir bersama — VS-005

`NusaFormField` menerima id stabil, label, deskripsi/galat opsional, required, group dan fungsi children(control). Sebarkan control pada input/select/textarea agar id, required, aria-invalid dan aria-describedby selalu sesuai pesan yang tersedia. group menghasilkan fieldset/legend; sebarkan hubungan deskripsi/galat pada tiap kotak centang, dengan id unik. Penanda Wajib berupa teks; validasi server tetap sumber kebenaran. Dipakai pada login dan penerbitan token.

`NusaFormSheet` merupakan panel modal Radix terkendali melalui open/onOpenChange. mode create/edit/view mengatur konteks/label awal; presentation sheet/dialog memilih panel atau popup tengah; title, description, children, onSubmit dan onDiscard wajib; trigger opsional. Bila dibuka melalui tombol eksternal, gunakan fallbackFocusRef untuk mengembalikan fokus. dirty, pending, disabled, errors, error serta label tindakan bersifat opsional. errors yang berubah memfokuskan masukan tidak sah pertama. pending mengunci bidang/tindakan dan menahan penutupan. Konsumen tetap harus mencegah pengiriman ganda dan menyediakan pesan galat HTTP/jaringan tanpa menghilangkan masukan. Aksi bawah tetap terlihat saat isi digulir. Semua jalur tutup (Escape, latar, Batal, tombol tutup) meminta NusaConfirmDialog bila dirty. Pemicu konfirmasi boleh tidak ada untuk dialog yang dibuka secara terprogram; fallbackFocusRef mengembalikan fokus ke bidang/pemicu yang masih tersedia. Tidak membuat komponen dialog konfirmasi paralel.

`useUnsavedChanges(dirty, pending)` digunakan oleh konsumen formulir halaman/panel dan mengembalikan fungsi pembungkus pengiriman milik formulir. Peristiwa before Inertia memakai konfirmasi sinkron untuk navigasi/mutasi lainnya; saat pending ditolak. Pengecualian sempit hanya penyimpanan preferensi async/only ui/preserveState/preserveUrl. Pembungkus pengiriman sendiri melewati guard secara sinkron, bukan menonaktifkan perlindungan seluruh sesi. beforeunload memakai dialog bawaan peramban untuk muat ulang/tutup tab; teksnya ditentukan peramban.

Kembali/Maju (popstate) tidak bisa dibatalkan oleh Inertia. Formulir token memakai useForm/useRemember dengan kunci per akun untuk memulihkan nama/kemampuan/durasi dan keadaan panel saat kembali ke entri riwayatnya. Draf berisi masukan nonrahasia; tidak menyimpan token yang diterbitkan/kata sandi atau menggunakan localStorage. Sejak TASK-009, HTTP hanya menyimpan penanda riwayat dengan isi dalam memori, sedangkan HTTPS memakai enkripsi native; lihat SESSION_PRIVACY. Draf bukan cadangan lintas perangkat/tab. Konsumen lain wajib menentukan strategi untuk berkas atau rahasia; jangan mengingatnya secara otomatis. Login tidak memakai rememberKey dan tidak diberi peringatan perubahan kata sandi.

Pilihan pola: halaman login untuk autentikasi, panel token untuk isian singkat di samping daftar, dialog untuk pencabutan/keputusan tegas. Tambah/lihat/edit pengguna memakai halaman sejak TASK-015; edit profil/avatar tetap popup tengah; bagian unggahan ImageUploadField dipakai bersama (lihat [media](CORE_MEDIA.md)). Formulir masuk memiliki method POST dan action bernama; fieldset/tombol dinonaktifkan pada HTML SSR sampai JavaScript aktif agar pengiriman HTML bawaan tidak membawa kredensial ke URL. Tanpa JavaScript ada petunjuk mengaktifkannya. Fortify/CSRF tetap memvalidasi server.

## Ikon ruang kerja bersama

`WorkspaceIcon` adalah pembungkus internal, bukan komponen Nusa tambahan. kind home/user/bell/key/shield/guide/sparkles menentukan gambar dan warna; size small/medium/large mengatur ukuran. Nilai asing memakai home sebagai cadangan. Ikon dekoratif aria-hidden karena nama halaman/tindakan tetap ditulis. Semua warna terang/gelap berada pada token workspace di components.css; jangan membuat pemetaan baru untuk sidebar/palet/kartu. NusaPageHeader menerima icon sesuai ruang kerja; label aksi/tombol tetap memakai aksen. Sidebar aktif mempertahankan warna identitas ikon dan status tetap semantik. Bukti visual/kontras pada [TASK-009](tasks/TASK-009/REPORT.md).

Penyimpanan draf lewat useRemember pada HTTP kini ditangani [privasi riwayat](SESSION_PRIVACY.md): data privat hanya dalam memori dokumen dan penanda pada history.state, bukan props persisten. Kembali/Maju pada sesi/dokumen yang sama tetap memulihkan draf; logout/muat ulang/entri terbuang tidak menjanjikan pemulihan. HTTPS memakai enkripsi native Inertia. Guard perubahan menerima kejadian nusacore:session-ended agar tidak mempertahankan formulir milik sesi yang sudah berakhir.

## Tabel bersama — VS-006

NusaDataTable<T> (NC-UI-001), NusaFilterToolbar (NC-UI-013) dan NusaPagination (NC-UI-014) dipakai pusat notifikasi dengan data server/pemilik, pencarian berambang/jeda, pengurutan/penyaring, kolom/tampilan pribadi/default, pilihan massal berizin, hasil per unsur dan ekspor CSV privat. Kontrak props, konfigurasi, rute, keselamatan unduhan dan operasi pekerja dijelaskan di [TABLES](TABLES.md). Tidak memakai REST internal atau menyimpan props privat pada history.state. Penjaga izin tersedia melalui VS-007; linimasa tetap VS-008; fondasi tabel ini tidak membuka CRUD pengguna.

## Otorisasi dan perintah — VS-007

NusaPermissionGuard (NC-UI-006) dan NusaCommandPalette (NC-UI-007) memakai izin efektif terbaru dan registri konteks bersama. NusaPageHeader mengambil petunjuk dari registri, termasuk N pada token dan / pada notifikasi. Lihat [panduan otorisasi UI](UI_AUTHORIZATION.md) untuk aturan permission/anyOf/allOf, pendaftaran perintah, penanganan fokus dan batas pintasan. Tidak menambah komponen ke-16 atau menyelesaikan panduan/linimasa VS-008.

## Panduan dan linimasa — VS-008

NusaUserGuide (NC-UI-008) menyediakan gambar nyata demo, langkah/contoh sesuai konteks/izin, pemulihan gambar gagal dan pintasan dari registri bersama. NusaActivityTimeline (NC-UI-009) dipakai dasbor dengan kejadian audit nyata milik akun/izin audit, kedua aktor, waktu WIB dan perubahan yang disaring. Keadaan kosong/tanpa akses/memuat/gagal tetap tersedia. Lihat [panduan pengembang](GUIDES_AND_ACTIVITY.md). Impersonasi aktif dan ruang kerja log audit penuh tetap VS masing-masing.

## Riwayat popup dan gambar — TASK-013 revisi 2; pengguna diganti TASK-015

NusaFormSheet mempertahankan perilaku lama sebagai bawaan presentation=sheet. Pada revisi 2 pengguna/profil memilih dialog, dengan ukuran tengah dan isi dapat digulir tanpa menutup tombol tindakan. mode=view tidak mengirim formulir dan menampilkan Tutup; onEdit opsional mendukung E hanya pada dialog baca teratas, dengan pengecualian masukan/komposisi/kombinasi peramban. submitDisabled menahan pengiriman gambar yang belum siap tanpa mematikan kontrol untuk memilih ulang berkas. Saat itu UserDetailsPopup merender selectedUser di atas tabel. Komposisi tersebut telah dihapus pada TASK-015 dan users.show kini merender Users/Show sebagai halaman biasa.

ImageUploadField menyediakan validasi pemilihan, pembesaran/posisi, canvas potongan dan pratinjau avatar. UserEditor memanggil prepareImageCrop saat Simpan lalu memakai jalur multipart yang sama. Kata sandi dan gambar tidak masuk draf; status pending mencakup persiapan crop. Penyimpanan tetap Spatie melalui Core/Media, dengan kompresi WebP bersama. Lihat [panduan media](CORE_MEDIA.md) dan [bukti revisi 2](tasks/TASK-013/R2_EVIDENCE.md).

## Halaman pengguna — TASK-015, instruksi terbaru

Tambah/lihat/edit pengguna kini halaman biasa, menggantikan popup khusus pengguna pada catatan revisi 2 di atas. UserEditor berbagi bidang, draf nonrahasia, validasi serta pengolahan gambar antara UserFormContainer halaman dan profil dialog. UserFormContainer merupakan komposisi internal, bukan komponen NC-UI ke-16; memakai NusaFormField dan useUnsavedChanges yang sama. Formulir halaman mempunyai POST, penguncian kontrol SSR sampai hidrasi, fokus galat dan tombol Simpan/Batal. Users/Show tidak mengambil tabel; tautan users.create/edit/show dan tombol kembali membawa konteks daftar lokal. Profil, dialog konfirmasi hapus/pulih dan penugasan peran tidak diubah menjadi halaman oleh instruksi ini.
