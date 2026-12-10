# Bukti TASK-009

- [Rencana](PLAN.md), [persetujuan nyata](APPROVAL.md), [laporan](REPORT.md).
- [Reproduksi sebelum](BROWSER_BEFORE.json): server menolak permintaan segar, tetapi riwayat masih menampilkan halaman privat.
- [Pemeriksaan awal sesudah perbaikan](BROWSER_AFTER.json): 25 pernyataan dari stdout aktual; fungsi lulus, tangkapan akhir awal gagal sehingga perintah awal bukan exit 0. [Pemeriksaan penutup](BROWSER_COMPLETION.json) lulus pada sumber akhir dengan proses exit 0, tanpa mengulang ikon/tab/draf yang tidak berubah.
- [Hasil terfokus PHP/Node/TypeScript/build/Pint](TEST_RESULTS.json).
- [Ikon terang](ikon-terang.png), [ikon gelap seluler](ikon-gelap-seluler.png), [profil akhir](profil-ikon-akhir.png), [sesudah keluar](keluar-riwayat-aman.png), tanpa kredensial/rahasia token.
- [Kontras token ikon](ICON_CONTRAST.json): 14 pasangan statis, minimum 4,75:1.
- [Data sebelum](DATABASE_BEFORE.json), [sesudah](DATABASE_AFTER.json), [snapshot hash](WORKTREE_BEFORE.json). PRESERVED_WORK_VERIFICATION.json memastikan bukti TASK-008/dependensi/media tidak berubah; PRIVATE_VERIFICATION.json memeriksa nilai privat tidak berada dalam berkas Git/bukti; DOCUMENTATION_VERIFICATION.json memeriksa kontrak/tautan.

- [Pemeriksaan tambahan portal](BROWSER_PORTAL.json): lima pemeriksaan lulus dengan tab berdraf, aturan CSS/kejadian DOM hidden-inert dan GET login ditahan 1.500 ms; tanpa evaluasi data pada konteks yang telah dibongkar.

Tindak lanjut rotasi yang disetujui: ROTATION_OPERATION.json dan ROTATION_VERIFICATION.json membuktikan pemutusan tujuh sesi/remember serta HTTP kata sandi lama ditolak dan baru diterima. ROTATION_FAILURE.json merekam penolakan prasyarat sebelum mutasi karena sesi file. Helper satu kali rotate_local_demo.php dan verify_demo_rotation.py tidak mengeluarkan rahasia.
