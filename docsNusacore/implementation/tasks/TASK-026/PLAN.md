# PLAN — API Registri Modul dan Kesehatan Sistem

Task ID: TASK-026
Vertical Slice: VS-015
Status: DISETUJUI sesuai instruksi pengguna 12 Desember 2026.

Pengguna meminta “ok bro, kerjakan lima cakupan API yang ditunda”. Ini izin pelaksanaan kelima cakupan secara berurutan setelah base Web ditutup/dikirim 5ee42a1. Satu VS dikerjakan pada satu waktu; tidak meminta ulang persetujuan yang sudah berlaku. Fase ini tidak mencakup commit/push atau produksi.

Pemetaan: BR-006/007/009/113/114/115, CT-015/016/024; NFR-003/015/018/019/020, G01/G03/G04/G07/G08/G09. Kontrak API-SYSTEM-001 dan amendemen A08 merinci operasi, kemampuan, izin, data serta batas paginasi. Kemampuan cakupan ini: modules:read, health:read. Semua operasi baca sesuai matriks yang dibekukan; Web tetap Inertia dan berbagi kueri/presentasi/Policy yang sudah ada.

Berkas: Routes/api.php, registrasi provider/manifest modul, kueri aplikasi untuk API, pengendali Api/V1 dan pengujian fitur/kontrak. Infrastruktur paginasi API bersama di Core/Api dipasang pada TASK-022; registri/penerbitan token, label tujuh kemampuan baru pada Account/Tokens, OpenAPI dan kontrak token diperluas aditif menurut A08. Maksimal 15 kemampuan; token lama tidak dimigrasi. Tidak menambah dependensi, migrasi, API tulis/ekspor/impersonasi, pembersihan log atau perubahan izin runtime.

Risiko: hak token tidak boleh menggantikan Policy/modul aktif, parameter bebas tidak boleh diterima, log/pengaturan/diagnostik internal tidak boleh bocor, batas Web tidak boleh mengubah paginasi API, token turunan tidak boleh menaikkan kemampuan/masa berlaku. Pertahankan cache privat/no-store, akun aktif, pencabutan hak segera dan batas60 permintaan/menit/pengguna. Pengaturan hanya daftar izin kode; log memakai presentasi aman yang sama dengan Web; metadata modul hanya yang diizinkan; health hanya status minimum.

Verifikasi: tulis kasus gagal sebelum implementasi, kemudian uji sukses/401/403/modul nonaktif/pencabutan izin, validasi parameter/paginasi/data kosong/detail404 dan penolakan metode yang tidak diekspos. Uji token15 kemampuan dan token lama/turunan pada pengujian terisolasi, tanpa token runtime. Uji kontrak seluruh 20 operasi vs OpenAPI. Regresi hanya area yang berubah. Label token memerlukan tipe/build/SSR dan pemeriksaan terarah form token satu kali setelah sumber frontend selesai. Bukti lulus Web/modul lain digunakan kembali. Bandingkan sidik data/konfigurasi sebelum/sesudah; testing memakai transaksi. Simpan REPORT/EVIDENCE serta perbarui status/serah terima/indeks.

Pemulihan: pulihkan berkas kode secara selektif terhadap commit5ee42a1; tidak ada rollback DB. Perubahan token yang sudah ada tidak dilakukan. Tidak menyentuh layanan/port proyek lain. Paket terlarang tetap dikecualikan.
