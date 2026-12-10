# Otorisasi UI dan Perintah Ruang Kerja

TASK-011 menyelesaikan VS-007, NC-UI-006/007 dan petunjuk NC-UI-004. [Kontrak beku](../blueprint/ui-ux/COMPONENT_CONTRACT.md) tetap berlaku. Otorisasi server melalui Policy/Gate menjadi sumber kebenaran; menyembunyikan tombol tidak memberikan atau mencabut izin.

## Izin efektif dan penjaga tampilan

`UiAuthorization` mengirim `auth.permissions`: kunci izin yang terdaftar dalam manifest Identity/AuditLog aktif dan TableRegistry, lalu diizinkan Gate untuk aktor aktif/tidak terhapus. Daftar tidak memuat model izin, penugasan pengguna lain, atau nama peran sebagai dasar keputusan UI. Registri modul penuh tetap VS-015; registri penanda fitur tetap VS-011. Jangan menambahkan sakelar di browser untuk mengaktifkan modul/fitur yang ditolak server.

`HandleInertiaRequests` memakai `Inertia::always` untuk auth, sehingga respons parsial tabel/preferensi juga membawa izin terbaru. Penjaga menu/palet/tindakan membaca props itu pada setiap render. Perubahan izin terlihat pada respons berikutnya; tidak ada pemantauan perubahan saat halaman sepenuhnya diam. Navigasi token tetap diperiksa Gate pada server dan `permission` pada browser, termasuk ketika daftar navigasi lama dipertahankan oleh pemuatan parsial.

```tsx
<NusaPermissionGuard permission="system.tokens.create">
    <button>Buat token</button>
</NusaPermissionGuard>

<NusaPermissionGuard
    anyOf={['system.notifications.export', 'system.notifications.bulk_read']}
    allOf={['system.tokens.view']}
    fallback={<p>Akses belum tersedia.</p>}
>
    <RingkasanTindakan />
</NusaPermissionGuard>
```

`permission` memerlukan satu izin, `anyOf` sedikitnya satu dari daftar, `allOf` seluruh daftar. Bila beberapa properti disediakan, semuanya digabung dengan DAN. Daftar kosong yang diberikan secara tegas ditolak, bukan dianggap bebas akses. Tanpa aturan, hanya aktor terautentikasi yang dapat melihat isi. Pengganti bawaan `null`; bila memakai pengganti berupa tombol, pemanggil wajib memberinya keadaan nonaktif dan penjelasan yang jelas. `usePermission(rule)` tersedia untuk kapabilitas komponen. Ini tidak menggantikan pemeriksaan kepemilikan atau Policy atas unsur tertentu.

Menu akun menggunakan penjaga; daftar navigasi menggunakan fungsi aturan yang sama. Halaman token menggabungkan hasil Policy halaman dengan izin terbaru untuk buat/cabut, dan menyembunyikan seluruh isi bila izin melihat dicabut. Notifikasi menggabungkan `table.can` dengan izin bulk/ekspor terbaru. Dialog pilihan ditutup dan pilihan dikosongkan ketika hak massal hilang; status/tautan ekspor tidak ditampilkan ketika izin ekspor hilang. Penolakan server tetap berlaku walaupun props dimanipulasi.

## Registri dan pintasan

`WorkspaceCommandsProvider` menggabungkan navigasi yang diberikan server, perintah halaman melalui `ApplicationLayout commands`, dan panduan yang sudah tersedia. `availableCommands` menyaring autentikasi, izin, `available` dan `contexts`. `id` wajib unik. Jika dua perintah memakai pintasan sama, perintah yang didaftarkan lebih dahulu mempertahankan pintasannya; perintah lain tetap dapat dipilih dari palet. Jangan mendaftarkan tindakan yang belum tersedia.

```tsx
<ApplicationLayout title="Contoh" commands={[{
    id: 'example.create', label: 'Buat data', group: 'Halaman ini', icon: 'key',
    permission: 'example.records.create', contexts: ['Example/Index'],
    available: canCreate, shortcut: 'n', run: openCreate,
}]}>
    <NusaPageHeader title="Contoh" description="Data yang dapat Anda akses." />
</ApplicationLayout>
```

Contoh tersebut bukan modul atau izin baru yang diaktifkan. Setiap modul nyata harus menyediakan izin/Policy/rute server dahulu. Tidak ada fungsi `run` yang dijalankan saat SSR. `NusaPageHeader` memperoleh petunjuk dari registri; `shortcuts` eksplisit tetap dapat mengganti daftar, dan `[]` menyembunyikannya.

| Pintasan | Perilaku sekarang |
|---|---|
| Ctrl+K / Command+K | Buka palet di luar masukan/editor dan lapisan dialog/menu |
| / | Fokus pencarian pada notifikasi; pada halaman lain membuka palet |
| ? | Buka panduan awal ruang kerja |
| G lalu D | Buka beranda, batas urutan 900 ms |
| N | Buka panel buat token hanya pada halaman token dan dengan izin melihat serta membuat |
| E, G lalu U | Belum diaktifkan karena tindakan ubah/daftar pengguna belum tersedia |
| Ctrl+N, Ctrl+E | Tetap milik peramban; aplikasi tidak mencegah perilaku bawaannya |

Urutan dibatalkan saat fokus/konteks/izin berubah, jendela kehilangan fokus, tombol tidak cocok, komposisi atau pengulangan tombol. Pintasan tidak berjalan di input/textarea/select/editor, combobox, menu, drawer dan dialog. Penangan membaca daftar perintah terbaru agar izin yang dicabut tidak tertinggal dalam fungsi lama.

Palet menyediakan combobox/listbox, ikon berwarna yang sama dengan ruang kerja, pencarian nama/kelompok, ArrowUp/Down, Enter, Escape, keadaan tanpa hasil, dan petunjuk pintasan. Pilihan aktif digulir ke area terlihat. Escape memulihkan fokus ke pemicu; eksekusi perintah tidak merebut fokus tujuan. Formulir/panduan tetap memakai dialog dan perlindungan draf yang sudah ada. Panduan bergambar dan linimasa aktivitas akun tersedia melalui VS-008; lihat [panduan dan aktivitas](GUIDES_AND_ACTIVITY.md).

## Bukti dan batas

[Laporan](tasks/TASK-011/REPORT.md) mencatat empat tes PHP/32 asersi, empat tes Node, build/TypeScript/Pint, pemeriksaan browser dan tangkapan terang/gelap/320 piksel. Simulasi pencabutan pada browser mengubah props respons yang diterima browser, tidak mengubah hak DB pengguna lokal; penolakan server dibuktikan terpisah melalui basis data testing transaksional. Tidak ada migrasi, izin/data contoh baru, API baru, atau perubahan fitur Fortify. Bukti TASK-009/010 yang tidak terdampak dipertahankan.
