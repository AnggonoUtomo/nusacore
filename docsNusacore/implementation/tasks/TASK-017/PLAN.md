# PLAN — Log Masuk Web

Task ID: TASK-017
Vertical Slice: VS-012
Status: APPROVED khusus Web berdasarkan instruksi kelanjutan dan A07.
Versi: 1, 10 Desember 2026 (Asia/Jakarta).

Instruksi “tahan semua API ... commit/push hasil task16 lalu kerjakan step berikutnya” mengizinkan pengiriman TASK-016 (4a260af/973c9de) lalu satu VS Web berikutnya: Log Masuk. API seluruh modul ditunda sampai base Web selesai, tidak ditanyakan ulang atau ditambah kemampuan token. VS keseluruhan tetap PARTIAL, Web dapat selesai menurut A07.

Pemetaan: BR-061/062/063/072/073/074/075/076/084/088–095; NFR-001–009/011/013/015/018–020; CT-001/014/017/020; ADR-001–004/012/014–019/021/023; A02/A03/A07. BR-064/G09 ditunda. Mockup Login Log dibaca langsung melalui Chrome halaman2: tiga statistik30hari, tabel waktu/identitas/IP/peramban/hasil, pencarian/status/ekspor, tanpa popup detail. Detail aman dibuat halaman biasa melalui tautan waktu.

## Hasil dan berkas

LoginLog module/provider/model/Policy/query/DTO/Web controller/routes; GET login-logs.index /system/login-logs dan login-logs.show /system/login-logs/{log}. Tidak ada rute edit/hapus/bulk. Izin system.login_logs.view, view_sensitive dan export terpisah, modul/dependensi/account aktif diperiksa. IP/peramban tidak ada di props/kolom/CSV tanpa izin sensitif. Percobaan gagal/diblokir selalu memakai identitas tersamar, tidak dapat dicari melalui nama/email asli. IP tetap anonim, agen hanya keluarga peramban, context tidak diserialisasi. Nama pengguna hanya untuk berhasil/keluar, termasuk akun terhapus sementara; tidak menyertakan email/kredensial. Pencatatan Fortify tetap, writer LoginLog baru memakai UTC ISO8601 eksplisit; log historis tidak ditulis ulang. Seluruh catatan autentikasi kritis yang sudah ada dan klasifikasi writer dilindungi tetap dipertahankan.

NusaDataTable menggunakan tableId system.login_logs, pengaturan global, pencarian aman parameter/literal, urut daftar izin, paginasi dan tampilan tersimpan pribadi. Penyaring hasil/sumber/periode (hari ini/7/30/90/180/365hari, bawaan30, batas waktu server)/pengguna (maksimal100identitas yang pernah berhasil masuk/keluar). Jangkauan tidak tak terbatas dan identitas gagal tidak bocor melalui opsi/search. Tiga statistik30hari independen penyaring: berhasil, gagal/diblokir, pengguna berhasil unik. Ekspor CSV melalui Core TableExports dengan izin tersendiri, kolom/penyaring sama, batas baris/ukuran/antrean/unduhan privat/formula; izin diperiksa lagi saat pekerja dan unduh. Penanda fitur ekspor Log Masuk terdaftar di manifest mengikuti A02 (baru14nilai global, tanpa menimpa13nilai lama). Data detail/halaman/panduan/palet berikon dan pintasan /,E ekspor berizin mengikuti server, bahasa Indonesia. Tidak membuat API atau popup detail.

## Retensi dan data

Satu migrasi indeks aditif login_logs(occurred_at,id) dan(outcome,occurred_at); tidak mengubah kolom/isi lama. Down/up hanya migrasi baru di DB pengujian yang dipilih tegas DB_DATABASE=nusacore_testing, DB_URL kosong. Runtime hanya migrasi baru setelah bukti.

Retensi membaca logs.login.retention_days=180 dari SettingsValues. CLI nusacore:login-logs-prune bawaan simulasi, --dry-run eksplisit; penghapusan memerlukan --apply DAN --confirm=HAPUS_LOG_MASUK_NONKRITIS. Hanya context.critical JSONfalse eksplisit dan lebih tua dari batas yang boleh dibersihkan; true/null/hilang/malformed tetap. Pembersihan bertahap dibatasi, dikunci dalam transaksi, audit kritis CLI tanpa rahasia; kegagalan audit rollback. Penjadwal harian hanya dry-run. Tidak menurunkan status kritis log lama/writer autentikasi, tidak menjalankan apply pada runtime. Uji apply hanya di DB pengujian dalam transaksi.

Seeder izin/demo aditif lokal: tiga izin pada super-admin dan peran demo yang sudah sah, tidak menjadikannya super-admin. Maksimal12log simulasi teridentifikasi context demo stabil, empat hasil, contoh browser anonim, tanpa akun/password baru; run ulang tidak menimpa/menghapus catatan. Snapshot sebelum/sesudah, simpan seluruh log lama/media/preferensi/notifikasi/kredensial. Tidak reset/rotasi/seed keseluruhan. Tanpa dependensi baru, Wayfinder/Boost dilarang. Pemulihan kode/indeks selektif, jangan rollback isi log runtime. Penghapusan demo/retensi runtime di luar persetujuan ini.

## Bukti dan batas selesai

Satu tes merah rute sebelum kode. Tes terarah akses/izin sensitif/kolom hilang setelah pencabutan/penyaringan identitas gagal, pencatatan empat hasil tanpa rahasia/UTC, tabel/periode/status/pengguna/literal/urut/page/saved-view/kepemilikan, ekspor kolom/izin pekerja-unduh/formula/penanda, seed idempoten, retensi batas/criticaltruefalseunknown/simulasi/konfirmasi/auditrollback. Regresi hanya jalur autentikasi/pencatatan dan TableExports/tabel/otorisasi yang berubah. Tipe/Pint/satu build klien-SSR, browser lihat/saring/detail/kembali/ekspor/panduan/320/768/1440/gelap/konsol. Ulang hanya kasus gagal atau sumber terdampak, bukan suite keseluruhan. Tidak perlu p95/seluruh konkurensi/produksi atau penghapusan runtime untuk mengklaim Web selesai.

SSR hanya13715, hentikan setelah jalur pemilik absolut cocok,13714 tidak disentuh. Worker queue:listen NusaCore memuat kode segar per pekerjaan, tidak perlu restart bila listener masih sesuai. Laporan Web selesai/VS PARTIAL sesuai A07, check-report apa adanya, perbarui status/serahterima/indeks/panduan. Hasil TASK-017 tidak otomatis dikomit/dikirim.

Referensi persetujuan manusia: APPROVAL.md, kutipan instruksi pengguna langsung.
