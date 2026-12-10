# PLAN — Pengendalian Akses Web

Task ID: TASK-014
Vertical Slice: VS-010
Status: APPROVED untuk Web; API ditunda atas pilihan pengguna
Versi: 1, 10 Desember 2026 (Asia/Jakarta).

## Persetujuan dan kebutuhan

Instruksi “commit dan pusshh dulu bro, lalu lanjut ke task 14” mengizinkan pengiriman API TASK-013 (df71f67) lalu TASK-014. Jawaban lanjutan “Kerjakan Web dulu, tunda perluasan API” secara tegas membatasi pekerjaan saat ini pada Web. Tidak menerapkan A06 atau mengubah delapan kemampuan token. VS-010 keseluruhan tetap PARTIAL sampai keputusan/implementasi API baca kelak; tidak mengulang pertanyaan yang telah dijawab.

Pemetaan: BR-021–030/037/039/094/095; NFR-001–009/011–015; CT-006/007/008/009/017/022; ADR-001–004/007–009/012/014–019/021–023, A02/A03/A05, NC-UI-001–015, VS-010. Tabel/pivot Spatie ULID sudah ada, tanpa migrasi/dependensi. Web langsung Inertia/Ziggy, tidak REST internal.

## Hasil Web

1. Tabel peran dan daftar izin memakai NusaDataTable/konfigurasi server/tampilan pribadi. Tambah/lihat/edit peran popup tengah, matriks izin dikelompokkan berdasarkan sumber daya dengan pencarian/pilih kelompok. Nama dan guard web unik, permission_ids harus ULID terdaftar di kode. Peran super-admin dilindungi konfigurasi dari rename/edit/hapus. Peran beranggota tidak dihapus; penghapusan peran kosong memerlukan konfirmasi.
2. Izin system.roles.view/create/update/delete/assign serta system.permissions.view, Policy/server/UI/nav/palet berizin. Delegasi hanya subset izin efektif aktor, termasuk izin peran lama ketika mengedit, menghapus atau mengubah penugasan. Hanya aktor super-admin yang boleh menetapkan/mencabut peran super-admin. Tidak ada jalan pintas Gate super-admin atau hak otomatis dari nama peran.
3. Popup penugasan peran dari detail pengguna: tambah/cabut/ganti, pilihan ULID unik guard web, target belum terhapus, versi peran-target wajib. Kunci peran super-admin lalu target lalu peran lain dalam urutan ID; sama dengan MutateUser. Cegah pencabutan super-admin aktif terakhir. Perubahan peran/izin segera berlaku pada permintaan Web/Bearer berikutnya melalui cache Spatie dan model segar.
4. Pratinjau izin efektif: diri sendiri terbatas; melihat target lain serta alasan/peran memerlukan system.permissions.view. Pilihan target melalui pengguna/detail atau pencarian daftar server, modul opsional tervalidasi registri. JSON props hanya identitas minimum/kunci/label izin serta alasan aman, tanpa kredensial/log/atribut pribadi lain. Pratinjau bukan sumber keputusan izin.
5. Registri izin fondasi dari manifest kode aktif dan izin Core/Tables, bukan registri modul penuh VS-015. CLI nusacore:permissions-sync --dry-run serta sinkronisasi idempoten upsert, laporkan baru/lama tanpa menghapus penugasan/izin lama. Semua mutasi role/assignment/sync memiliki audit kritis dua aktor; CLI memakai aktor null. Perubahan serentak versi ditolak dengan pesan formulir. Audit gagal membatalkan transaksi.
6. Data demo aditif lokal: enam izin baru pada super-admin dan peran demo terverifikasi, dua contoh peran berizin terbatas tanpa akun baru/penugasan admin. Tidak mereset role/perms lama; contoh yang sudah ada tidak ditimpa. Tanpa mengubah password, akun aktif, media, preferensi atau log lama. Panduan bergambar, ikon berwarna, pintasan N/E/G→R/G→I dan linimasa diperluas secara relevan.

## Berkas, risiko dan pemulihan

AccessControl Domain/Policies/Application/Http/Routes/Console/Providers/module; config/access-control.php; seeders aditif; Core/Tables definisi/rute untuk roles dan permissions tanpa ekspor/bulk baru; UserData.can.assign_roles dan detail popup penugasan; ShellState/UiAuthorization/Ziggy/ikon/perintah/panduan; ActivityPresentation; halaman Roles/Permissions; tes dan docs. Tidak mengubah API/token/Fortify/media/upload atau VS lain. Risiko utama eskalasi melalui delegasi, pemalsuan target/guard/izin, cache lama, admin terakhir, konflik versi/audit gagal. Pemulihan selektif kode dan pencabutan enam izin aditif pada akun demo jika perlu; jangan menghapus data/log pengguna. Commit/push hasil baru tidak otomatis diizinkan.

## Bukti dan batas selesai

Satu tes merah jalur/otorisasi sebelum kode. Setelah fitur Web lengkap, uji baru akses/delegasi/peran terlindungi/unik/atribut/guard/penugasan tambah-cabut-ganti/versi/admin terakhir/efektif diri-lain/cache/pivotULID/sync dry-run-idempoten/legacy/audit gagal/tabel-tampilan/seed berulang. Regresi hanya UiAuthorization, Web CRUD pengguna/admin terakhir karena penugasan/props dan kontrak API sembilan rute tetap (tidak perlu mengulang suite Identity/media/crop/tabel notifikasi). TypeScript/Pint PHP terdampak/satu build klien-SSR, browser alur role/popup/matriks/penugasan/preview/panduan/pintasan/320 dan konsol. Ulang hanya kasus gagal pada sumber yang diperbaiki. Data runtime sebelum/sesudah, pengguna perlengkapan sendiri saja; jangan mengubah akun lain. SSR 13715 setelah pemilik diverifikasi, jangan sentuh 13714; pekerja ekspor tidak berubah.

Bagian Web selesai ketika seluruh fitur/bukti terarah di atas terpenuhi dan dokumentasi diperbarui. REPORT VS tetap PARTIAL karena API sengaja ditunda; check-report dicatat menolak COMPLETE dengan alasan ini, bukan dipalsukan. Tidak menerapkan kemampuan roles:read/permissions:read, batas sepuluh, rute API roles/permissions atau mutasi peran API.

## Penyesuaian visual berdasarkan instruksi terbaru pengguna

Pengguna meminta menu Peran dan izin mengikuti https://nusacore-ui-review-ino-20261127.affectionatecrest3.chatgpt.site/ serta memeriksa mockup sebelum pekerjaan UI berikutnya. Rujukan dibaca melalui Chrome DevTools: pratinjau di atas (mode peran/pengguna, menu, tindakan, catatan), tiga statistik, daftar peran kiri dan matriks izin kanan. Bahasa tetap Indonesia. Tambah/lihat/ubah identitas peran tetap popup; matriks tersimpan memakai aksi update dan aturan delegasi yang sama, bukan jalur mutasi baru. Statistik penugasan menghitung pivot akun aktif yang belum dihapus. Pilihan pratinjau pengguna memerlukan izin pengguna dan izin pratinjau, pencarian minimum tiga karakter, maksimum 30 identitas minimum; tanpa data kredensial. Preview peran hanya memakai izin terdaftar dari kode dan pemeriksaan view Policy; bukan impersonasi atau perubahan sesi. Daftar tabel tetap menyediakan pencarian, paginasi dan tampilan pribadi melalui komponen bersama, dengan penyajian daftar ringkas. Matriks hanya menampilkan tindakan yang benar-benar terdaftar, termasuk tindakan tambahan di kolom tersendiri. Tidak menambahkan ekspor matriks atau API dari simulasi mockup. Verifikasi tambahan dibatasi kueri pratinjau/statistik/props, tipe dan build setelah perubahan sumber, serta alur visual browser yang terdampak.


Koreksi pengguna terbaru: “ikuti saja seperti mockup bro. kalo tidak ada popup ya jangan gunakan poup”. Pemeriksaan tombol Tambah Role pada mockup memperlihatkan dialog ringkas nama saja. Implementasi mengikuti ini: dialog tambah hanya nama; baca/ubah izin pada matriks tetap di halaman; nama peran dapat diubah lewat bagian pengelolaan di halaman, penghapusan dikonfirmasi di tempat. Tidak mempertahankan popup detail/edit peran dari rancangan sebelumnya. Instruksi terbaru ini mengesampingkan preferensi popup sebelumnya untuk menu ini.
