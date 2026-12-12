# Panduan Ruang Kerja dan Linimasa Aktivitas

TASK-012 menyelesaikan VS-008: NC-UI-008 NusaUserGuide dan NC-UI-009 NusaActivityTimeline. [Kontrak komponen](../blueprint/ui-ux/COMPONENT_CONTRACT.md) tetap memuat 15 komponen. Tidak ada halaman log organisasi, API audit atau fitur impersonasi baru pada tahap ini.

## Panduan per halaman

`Support/WorkspaceGuides.ts` mengikat panduan pada komponen Inertia: Dashboard, Account/Profile, Account/Notifications, Account/Tokens, Users/Index dan Users/Show. Judul yang diterjemahkan tidak menjadi kunci registri. Setiap panduan memiliki pengantar, langkah, contoh, gambar dan keterangan. Langkah membaca aktivitas, membuat/mencabut token, tindakan massal dan ekspor disaring menggunakan aturan izin bersama. Panduan token tidak tersedia ketika izin melihat token hilang; konteks tidak dikenal tidak diam-diam memakai panduan beranda.

Pemicu mengambang, `?` dan perintah panduan pada palet tetap menuju panel yang sama. Daftar pintasan mengambil perintah yang telah lolos registri WorkspaceCommandsProvider. `N` muncul pada konteks token/pengguna berizin; `E` mengubah profil/detail pengguna, `G → U` membuka daftar pengguna, dan `/` memfokuskan pencarian pada notifikasi/pengguna, dan membuka palet pada halaman lain. Escape menutup panel dan mengembalikan fokus. Panduan menjelaskan aktor asli/efektif serta batas penggunaan pintasan saat mengetik atau berada dalam dialog/menu.

Gambar `public/guides/{beranda,profil,notifikasi,token,pengguna,pengguna-detail}.png` berasal dari aplikasi lokal dengan akun demo `demo@nusacore.test`. Semuanya telah ditinjau; tidak ada formulir kata sandi atau rahasia token yang terlihat. Ini aset aplikasi yang dibaca publik dan sengaja hanya berisi ilustrasi demo, bukan tangkapan data pengguna produksi. Keterangan menjelaskan bahwa kontrol pada akun nyata mengikuti izin. Dokumen/bukti pengembangan tetap berada di docsNusacore. Jika gambar gagal, langkah tetap tampil dan tersedia tombol coba muat gambar.

Untuk menambah panduan, daftarkan komponen yang benar, berikan gambar contoh yang aman, teks alternatif, keterangan dan langkah berizin. Jangan mengambil gambar saat token baru sedang ditampilkan. Ambil ulang ilustrasi hanya bila perubahan antarmuka membuatnya tidak sesuai; jangan mengganti gambar dengan data pribadi pengguna.

## Linimasa dan batas akses

Dasbor memuat props `activity` melalui OwnActivityTimeline di modul AuditLog. Gate `audit.viewOwnTimeline` memakai ActivityTimelinePolicy: akun aktif/tidak terhapus serta izin `system.audit.view` wajib. Tanpa izin, server mengirim state forbidden dengan daftar kosong dan tidak membaca tabel audit. Browser juga memeriksa izin auth terbaru agar respons parsial preferensi tidak mempertahankan baris lama yang sudah tidak boleh dilihat.

Kueri dibatasi pada kejadian yang aktor asli **atau** aktor efektifnya adalah akun masuk. Join mengambil nama kedua aktor sekaligus; tidak ada kueri per baris. Urutan waktu dan ULID menurun, ambil 11 untuk menampilkan 10 serta penanda masih ada data. Tidak menyediakan URL untuk memilih akun lain, filter log organisasi atau paginasi audit penuh. Perluasan tersebut tetap VS-013 dengan otorisasi yang sesuai.

| Kejadian terdaftar | Perubahan aman yang ditampilkan |
|---|---|
| users.created/updated/profile_updated/deleted/restored | Label nama/surel/keadaan yang diperbarui dan status aktif; tidak membuka nilai identitas mentah |
| token.created | Kemampuan dari daftar resmi dan waktu berakhir yang valid |
| token.revoked | Status dicabut; tidak mengasumsikan token sebelumnya masih aktif |
| notifications.marked_read | Belum dibaca → Sudah dibaca bila nilai read tepat true |
| tables.exported | Format CSV dan jumlah baris 0–10.000 bila bertipe integer |
| identity.demo_password_rotated | Keterangan kredensial diperbarui tanpa nilai rahasia |

Kejadian tidak terdaftar tidak dikirim. JSON mentah, snapshot atribut sembarang, old_values, context bebas, surel, IP/agen pengguna, ID sesi, nama token bebas dan nilai rahasia tidak menjadi props. Sumber dipetakan menjadi Web/API/CLI atau keterangan umum. Nama aktor dibatasi panjang dan dirender sebagai teks React. Aktor tanpa relasi memakai “Aktor tidak tersedia”; catatan tidak dihapus.

Aktor asli adalah pengguna pemulai tindakan; aktor efektif adalah identitas yang dipakai ketika tindakan berjalan. Pada kejadian biasa keduanya sama. Penanda impersonasi hanya tampil bila catatan mempunyai konteks sesi, tanpa membocorkan ID/alasan sesi. Dua aktor berbeda tanpa konteks sesi dijelaskan sebagai dua aktor tercatat. Ini representasi riwayat, bukan bukti alur impersonasi VS-014 sudah tersedia.

`NusaActivityTimeline` menerima ActivityPayload dan opsi loading/error/onRetry. Komponen memiliki keadaan kosong, tanpa akses, memuat serta gagal/coba lagi; data terakhir tetap terlihat ketika muat ulang gagal. Rincian perubahan memakai details/summary yang dapat dioperasikan dengan papan ketik. Waktu diformat dalam WIB. Muat ulang memakai router.reload hanya activity pada rute dashboard yang sudah ada, tanpa REST internal/progress global.

## Izin dan pengisi lokal

Manifest AuditLog mendaftarkan system.audit.view dan penyedia Gate. ActivityPermissionSeeder mengisi izin idempoten pada peran super-admin, juga dipanggil DatabaseSeeder. Akun biasa tidak mendapat izin otomatis. ActivityDemoSeeder terpisah memeriksa lingkungan local/testing serta akun demo aktif dengan peran pengguna-demo, kemudian memberikan izin untuk demonstrasi. Pengisi ini menolak produksi dan tidak membuat kejadian audit palsu, akun atau kata sandi baru.

```powershell
php artisan db:seed --class='App\Modules\System\AuditLog\Database\Seeders\ActivityDemoSeeder'
```

Operasi lokal TASK-012 sudah dijalankan dan diverifikasi dua kali; tidak perlu mengulangnya untuk memeriksa hasil yang sama. Jangan merotasi kredensial atau mereset preferensi/notifikasi agar ilustrasi menyerupai contoh. [Bukti pengisi](tasks/TASK-012/SEED_VERIFICATION.json) memastikan data pengguna/preferensi/notifikasi/audit/log masuk/token dan .env tetap selama pengisian izin.

[Laporan tugas](tasks/TASK-012/REPORT.md) membedakan bukti server/SSR, interaksi browser, simulasi izin pada props, dan perlengkapan dua aktor dalam testing transaksional. Bukti produksi/p95/layanan OS otomatis tetap berada di luar penerimaan tahap ini.
