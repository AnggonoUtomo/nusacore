# REPORT — Pengaturan Global Web

Task ID: TASK-016
Vertical Slice: VS-011
Status: PARTIAL

Bagian Web selesai lokal. VS keseluruhan belum COMPLETE karena API baca pengaturan memerlukan keputusan perluasan kontrak token yang belum dijawab. API Role & permission tetap ditunda pengguna. Tidak menerapkan kemampuan baru atau mengklaim G09 selesai.

Pemetaan BR-051–059/121–125, BR-060 menunggu API; NFR-001–009/011–015/027; CT-010/026, ADR-010/027, A02/A03, NC-UI dan instruksi kelanjutan dalam APPROVAL.md. Rencana/check-plan tersedia sebelum kode. Pengiriman TASK-015 selesai e3ec4fe dan b214922 sebelum tugas ini.

Registri bertipe13nilai/5kelompok, izin baca/ubah/penanda terpisah, migrasi global_settings ULID/JSONB/FK, penyimpanan atomik dengan versi/kunci transaksi/audit dua aktor, tembolok satu permintaan dan efek pada seluruh tabel. Bawaan tampilan tidak menimpa preferensi pribadi. Core/Features mengikuti manifest/dependensi dan Policy; ekspor pengguna/notifikasi mati ditolak pada UI/URL/pekerja/unduhan, inti dilindungi. Formulir langsung mengikuti mockup, pratinjau lokal, Ctrl+S, guard/fokus, panduan bergambar dan responsif. Tidak membuat pengaturan simulasi SMTP/URL/organisasi; retensi belum menghapus log dan impersonasi belum tersedia.

Perintah pengujian dan hasil aktual: sembilan tes fitur pengaturan unik dan sembilan regresi terdampak akhirnya lulus melalui pemanggilan terarah; sembilan Node lulus, TypeScript/Pint dan build klien+SSR akhir lulus. Hanya kasus gagal/sumber berubah yang diulang. Browser membuktikan simpan/persistensi/pemulihan nilai, validasi/fokus, guard kelompok, penanda/ekspor, pratinjau, palet/panduan,320/768/1440 dan konsol bersih. Bukti/perintah/kegagalan awal ada di EVIDENCE.md dan berkas hasil aktual; tidak mengulang suite lama.

Gerbang penerimaan G01–G09: G01 lapisan modular dan Web langsung; G02 migrasi/pemulihan DB pengujian dan seed idempoten/ULID, data lama terjaga; G03 izin tersendiri/modul/penanda/Policy/URL ditolak; G04 tipe/kunci/rentang/opsi/versi/transaksi/cache/bawaan/personal; G05 mockup/formulir/pintasan/fokus/guard/panduan/responsif; G06 build klien-SSR/hidrasi/13715 lulus; G07 audit kritis dua aktor/rollback/UTC eksplisit, log lama dipertahankan; G08 persetujuan nyata/PLAN/bukti/status/serah terima tersedia, check-report memang menolak status PARTIAL; G09 OPEN, API pengaturan belum diizinkan/diterapkan. Check-report tidak dipalsukan menjadi COMPLETE.

Penyimpangan tercatat: --env=testing awal masih membaca DB lokal. Tabel baru masih kosong; tidak ada data/tabel lama dihapus. Pengujian migrasi yang sah memakai DB_DATABASE=nusacore_testing dan DB_URL kosong secara tegas. Fokus browser diperbaiki; asersi props.auth lama disesuaikan dengan kontrak Inertia::always yang sudah ada. Pergeseran waktu pada writer audit baru diperbaiki dengan ISO8601 UTC eksplisit; penulis log historis di luar cakupan tidak diubah. Lihat bukti terperinci.

Data akhir10migrasi/15pengguna/4peran/22izin/13pengaturan/1preferensi/26notifikasi/1media/audit53/login116; token/view/jobs/failed0 dan testing kosong. Seluruh nilai pengaturan akhir kembali ke bawaan, digest konfigurasi/demo/preferensi/notifikasi/log lama sama. SSR13715 dan listener ekspor diverifikasi melalui jalur proses absolut;13714 tidak disentuh. Tanpa reset, dependensi baru, rotasi atau penghapusan log/media.

Pemulihan kode selektif; ekspor nilai baru sebelum rollback schema runtime yang disetujui, jangan menyentuh data lama. Hasil TASK-016 belum dikomit/dikirim; instruksi terakhir mengizinkan pengiriman TASK-015 dahulu lalu implementasi langkah berikutnya. Browser ditinggalkan pada /system/settings. Tidak memulai VS-012, tidak mengklaim p95/produksi/seluruh konkurensi/retensi otomatis atau API selesai.

[Panduan](../../GLOBAL_SETTINGS.md), [bukti](EVIDENCE.md), [rencana](PLAN.md), [persetujuan](APPROVAL.md).

Keputusan lanjutan pengguna: A07 menunda seluruh API hingga base Web selesai dan mengizinkan pengiriman TASK-016 lalu Web TASK-017. Dengan demikian bagian Web diterima, API menjadi pekerjaan fase berikutnya, dan tidak menunggu pertanyaan API lagi. Status VS tetap PARTIAL; hasil dikirim setelah pemeriksaan sidik sumber45berkas yang sama tanpa mengulang pengujian.

Pengiriman terverifikasi: **4a260af** telah dikirim ke origin/main. Web selesai, API ditunda pengguna berdasarkan A07.
