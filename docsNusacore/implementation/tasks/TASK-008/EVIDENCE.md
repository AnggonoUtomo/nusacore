# Bukti TASK-008 — VS-005

- [Persetujuan](APPROVAL.md), [rencana](PLAN.md), [laporan](REPORT.md).
- [Hasil pemeriksaan terfokus](TEST_RESULTS.json): tiga Node dan dua PHP/19 asersi, TypeScript/build/Pint/SSR.
- [Gabungan bukti browser](BROWSER_VERIFICATION.json): 25 pemeriksaan formulir yang telah lulus ditambah sembilan penutup. [Kegagalan historis](BROWSER_FAILURE.json) menyimpan 500, bukan bukti lulus keseluruhan; [penutup](BROWSER_COMPLETION.json) membuktikan jalur setelah perbaikan. Skrip native/CDP di direktori ini tidak mencetak kredensial/rahasia token.
- [Panel terang](panel-terang.png), [panel gelap seluler](panel-gelap-seluler.png), [hasil akhir](hasil-akhir.png), ditinjau visual tanpa rahasia.
- [Permintaan bersamaan sebelum](CONCURRENT_BEFORE.json), [sesudah](CONCURRENT_AFTER.json): masing-masing 18/18; tidak menyatakan gejala sesekali terulang deterministik. [SSR berhenti sesudah interupsi](CONCURRENT_SSR_STOPPED.json) merekam 200 tanpa SSR, lalu layanan dipulihkan.
- [Data awal](DATABASE_BEFORE.json), [data akhir](DATABASE_AFTER.json): tidak reset, token uji dicabut, log kritis dipertahankan. Preferensi akhir bukan klaim identik dengan snapshot awal.
- Bukti kerahasiaan, dokumentasi dan sumber yang dipertahankan tercatat pada PRIVATE_VERIFICATION.json, DOCUMENTATION_VERIFICATION.json dan PRESERVED_WORK_VERIFICATION.json setelah pemeriksaan akhir.

- [Pemeriksaan log lokal](LOCAL_LOG_VERIFICATION.json): kata sandi demo ditemukan pada satu log akses Apache saat uji sebelum perbaikan hidrasi. Nilainya tidak disalin, log tidak dihapus dan kredensial belum dirotasi; lihat pengungkapan pada REPORT. Ini terpisah dari pemeriksaan kebocoran berkas Git.
