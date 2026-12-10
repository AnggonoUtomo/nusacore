# Bukti TASK-016 — Pengaturan Global Web

## Batas dan sumber

HEAD/origin b214922 setelah pengiriman TASK-015 e3ec4fe dan catatannya. PLAN/APPROVAL/check-plan tersedia sebelum kode. Mockup pengguna dibaca pada menu Global Settings dan kelompok Security melalui Chrome DevTools yang terhubung, halaman2. Pola statistik/kelompok kiri/formulir langsung dipakai, tanpa menyalin nilai simulasi atau menampilkan SMTP/URL/organisasi yang belum dikonsumsi. A02/CT-010/026 dan registri bertipe tetap menjadi kontrak data/izin.

## Pengujian terarah

- RED.txt: satu tes akses merah (404, jalur belum ada) sebelum kode.
- MIGRATION_TEST.txt adalah rekaman awal yang **bukan bukti isolasi DB**: --env=testing masih membaca nama database lokal dari .env. Tabel baru masih kosong; tidak ada tabel/data lama dihapus. Setelah diagnosis, DB_DATABASE=nusacore_testing dan DB_URL kosong/APP_ENV=testing ditetapkan secara tegas; MIGRATION_TEST_CORRECTED.txt membuktikan down/up migrasi baru pada DB pengujian. Runtime memiliki satu migrasi aditif dan tidak diulang lagi.
- TESTS.txt: delapan tes gagal karena tabel belum ada di DB pengujian (perbaikan lingkungan di atas). TESTS_R2.txt: tujuh tes baru lulus, satu gagal pada cara asersi kunci JSON bertitik; asersi diperbaiki menggunakan objek values utuh. TESTS_R3.txt: satu tes tersebut lulus/27 asersi. Tidak mengulang tujuh tes hijau.
- Sembilan tes fitur pengaturan unik akhirnya lulus: akses baca/ubah/fitur terpisah; nilai bertipe/audit/ULID/idempoten/permintaan berikutnya;18 variasi masukan salah; konflik versi dan audit gagal; preferensi pribadi/bawaan pertama/isolasi akun; fitur ekspor mati menolak URL/unduhan/pekerja dan menyaring izin UI, aktif tanpa izin tetap ditolak; manifest hilang/nonaktif serta inti tidak dapat dimatikan; seed aditif/idempoten; waktu audit UTC eksplisit.
- REGRESSION.txt: delapan dari sembilan kasus terdampak lulus, satu asersi lama mengharapkan props.auth tidak ada meski otorisasi UI sudah memakai Inertia::always sejak TASK-011. Asersi diperbarui memeriksa identitas/izin minimum, profile/ziggy tetap absen. REGRESSION_R2.txt: kasus itu lulus/11 asersi. Sembilan kasus regresi unik (otorisasi UI4, aturan tabel2, preferensi2, sinkronisasi izin1); tidak mengulang kasus hijau.
- AUDIT_TIME_RED.txt: satu kasus tambahan menemukan pergeseran tujuh jam pada binding Carbon tanpa zona ketika sesi PostgreSQL Asia/Jakarta. Writer pengaturan diperbaiki mengirim UTC ISO8601 eksplisit. AUDIT_TIME_GREEN.txt: dua kasus/8 asersi lulus (waktu audit dan rollback audit). Hanya jalur writer pengaturan baru diubah; log historis/penulis lama tidak dimutasi. Catatan audit pengujian browser awal dipertahankan sebagai riwayat, bukan diedit.
- NODE.txt: sembilan tes Node lulus (izin/perintah/pintasan termasuk Ctrl+S dan panduan/SSR linimasa). TYPECHECK awal menemukan defaults() yang tidak ada pada InertiaReact terpasang; diganti setDefaults(), TYPECHECK_R2/FINAL mencatat exit0. Tipe diperiksa lagi hanya setelah sumber frontend berubah.
- BUILD.txt/R2/FINAL adalah build klien+SSR aktual. Pengulangan hanya setelah perbaikan fokus validasi dan keterangan pintasan Ctrl+S, bukan ritual. PINT/PINT_FINAL lulus pada sumber PHP relevan, perbaikan terakhir hanya import/format tes. DEPENDENCIES.txt: tidak ada paket terlarang/dependensi baru. API_ROUTES.json mempertahankan sembilan operasi, kontrak token tidak diubah.

## Browser nyata

Halaman1, akun demo yang sudah masuk; Chrome1440×900. /system/settings tampil dengan5kelompok/13nilai/3statistik, menu/palet berikon berwarna, formulir biasa tanpa dialog. Data berasal dari server.

1. Ctrl+S dari kolom minimum0 mengirim permintaan dan menampilkan kesalahan Indonesia. Pemeriksaan awal menemukan fokus belum pindah; diperbaiki memakai efek setelah form.errors/processing diperbarui. Pada sumber akhir, activeElement.name=ui.table.search_min_chars dan aria-invalid=true, tanpa dialog.
2. Jeda350→400 disimpan melalui tombol; pindah ke Pengguna dan kembali memperlihatkan nilai tersimpan400. Pembacaan TableSettings proses baru membuktikan400 efektif. Nilai dikembalikan350 memakai Ctrl+S; tampilan tidak kotor lagi.
3. Draf450 lalu pindah kelompok menampilkan konfirmasi; penolakan mempertahankan kelompok/draf. Batalkan perubahan memulihkan350, lalu perpindahan kelompok berhasil tanpa konfirmasi.
4. Fitur ekspor pengguna true→false disimpan, ringkasan2aktif/1nonaktif dan tombol Format ekspor hilang pada halaman Pengguna. Kembali ke Pengaturan lalu true disimpan kembali; ringkasan3aktif/0nonaktif. Inti keamanan disabled pada kontrol. Semua13nilai akhir sama dengan bawaan registri; tidak ada percobaan SMTP/pembersihan/impersonasi.
5. Pratinjau Gelap/Forest memberi warna rgb(21,128,61), sedangkan tema pribadi tetaplight/aksenquartz. Draf dibatalkan, tanpa menulis preferensi atau nilai global tampilan. Palet Ctrl+K pencarian pengaturan berisi settings.index dan settings.save pada DOM. Tidak mengklaim seluruh teknologi bantu diuji dari snapshot aksesibilitas.
6. Ukuran320: documentwidth320, kontrolselect237×46, tanpa dialog/luapan;768:width753 dan dua kolom kelompok;1440:width1425. settings-320.png diperiksa visual. Panduan ? menampilkan langkah berizin, contoh, batas fitur masa depan dan gambar /guides/pengaturan.png termuat naturalWidth1425. Gambar berasal dari tangkapan layar asli aplikasi. Final browser kembali /system/settings1440, tidak kotor, terhidrasi dan konsol tanpa error/warn. Setelah teks panduan akhir berubah, build/SSR/hidrasi/konsol diperiksa pada sumber akhir; alur simpan yang tidak berubah tidak diulang.

## Data dan lingkungan eksekusi

DATA_BEFORE/AFTER: migrasi9→10; izin19→22; global_settings13baru; pengguna15/peran4/preferensi1/notifikasi26/media1 tetap. Audit47→53, login116 tetap, token/view/jobs/failed0. Snapshot sebelumTASK-016 sudahaudit47 (bukan46 pada penutupanTASK-015); aktivitas sesi bersama dipertahankan. Digest .env/identitas-kredensial demo/preferensi/notifikasi/prefix seluruh log lama sama. DB pengujian kosong setelah transaksi. Tidak ada reset, kata sandi baru, rotasi, penghapusan log/media atau seed keseluruhan.

SSR13715 hanya dihentikan setelah jalur absolut pemilik NusaCore cocok; dimulai ulang sesudah build yang mengubah bundle. RUNTIME_FINAL mencatat pemilik aktual, inertia:check-ssr lulus,13714 tidak disentuh. Metadata pekerja lama PID1232 tidak lagi memiliki listener; tidak ada proses aplikasi lain dihentikan. Listener baru10832 memakai php + jalur artisan absolut NusaCore, database/table-exports, kode segar per pekerjaan, metadata privat diperbarui. Tidak menambahkan/memproses pekerjaan uji runtime atau mengklaim ekspor besar fisik sudah dibuktikan ulang.

## Tinjauan akhir

Skill code-review-and-quality dipakai untuk ketepatan, keterbacaan, batas modul, keamanan dan biaya permintaan. Metadata visibilitas/editabilitas DB tidak memperluas registri; tidak ada Gate bypass; kunci advisory/versi/otorisasi dalam transaksi; penanda ekspor tetap memakai Policy dan otorisasi ulang unduhan/pekerja; rahasia baru tidak ditambahkan; Web memakai Ziggy/Inertia. Tidak ada temuan penghalang Web tersisa. Ini tinjauan sendiri, bukan klaim tinjauan independen atau uji semua konkurensi/p95/produksi. Bukti lulus dipertahankan dalam SOURCE_FINAL.json.

VS keseluruhan PARTIAL: API pengaturan membutuhkan keputusan khusus settings:read/batas9. Pertanyaan telah dikirim, belum ada jawaban saat penutupan Web. Jangan menganggap diam sebagai persetujuan. API Role & permission tetap ditunda sesuai pilihan pengguna terdahulu. Tidak memulai VS-012 atau mengirim TASK-016 otomatis.
