# REPORT — Log Masuk Web

Task ID: TASK-017
Vertical Slice: VS-012
Status: PARTIAL

Diperbarui: 12 Desember 2026 (Asia/Jakarta).
**Bagian Web selesai lokal dan penerimaan browser ditutup.** Status keseluruhan VS tetap PARTIAL karena API hanya-baca ditunda pengguna berdasarkan A07. G05 dan hidrasi G06 yang sebelumnya terbuka sudah dipenuhi. Implementasi awal dikirim melalui b35d3ec; hasil penutupan berikut belum dikomit/dikirim.

Pemetaan BR-061/062/063/072–076/084/088–095; NFR-001–009/011/013/015/018–020; CT-001/014/017/020; ADR-001–004/012/014–019/021/023; A02/A03/A07. PLAN versi 1, persetujuan kelanjutan pengguna dan check-plan tersedia. Instruksi terbaru membatasi pekerjaan pada penutupan TASK-017; tidak memulai VS lain.

## Hasil akhir

/system/login-logs menampilkan tiga statistik 30 hari, tabel baca saja dengan pencarian/periode/hasil/pengguna/sumber, pengurutan, paginasi dan tampilan pribadi. Detail berupa halaman biasa, menu tetap aktif dan kembali mempertahankan konteks. Izin baca, data sensitif dan ekspor terpisah; modul/akun/fitur/Policy diperiksa server. Identitas gagal/diblokir selalu tersamar, tanpa nama/ID akun atau context/kredensial. IP anonim dan keluarga peramban dibatasi; pencatatan Fortify baru memakai UTC ISO8601. Log historis dipertahankan.

CSV memakai penyaring/kolom yang sama, pelindung formula, batas 10.000 baris/15 MiB, antrean di atas 500 baris, berkas privat dan pemeriksaan izin saat pekerja/unduh. Halaman WIB, CSV berlabel UTC. Retensi membaca pengaturan global, bawaan perintah/jadwal hanya simulasi; apply memerlukan konfirmasi tegas, JSON critical:false yang lebih tua dari batas, maksimal 1.000 baris, kunci/transaksi/audit kritis. Uji apply hanya pada DB pengujian; tidak ada penghapusan runtime.

Penerimaan langsung melalui Chrome DevTools membuktikan susunan mockup menu Login Log (tiga statistik/tabel/pencarian/penyaring/ekspor), pencarian identitas tersamar, penyaring berurutan, detail/kembali, palet, pintasan / dan E, panduan ?/tombol mengambang serta pemulihan fokus. Tampilan320/768/1440 dan mode gelap diperiksa. Pada320 dokumen305 piksel, tabel269/553 piksel menggulir di wadah; ArrowRight benar-benar menggeser40 piksel. Dua gambar aplikasi nyata tersedia di public/guides/log-masuk.png dan log-masuk-detail.png, ditinjau dan terbukti dimuat pada panduan.

Temuan browser dikoreksi: penggabungan penyaring cepat menggunakan pilihan terbaru yang masih tertunda; kontrol tabel/palet diberi name; menu Log Masuk tetap aktif pada detail; pintasan E membuka menu ekspor melalui keadaan React yang terkendali, menggantikan klik programatis yang tidak membuka pemicu Radix. Perubahan bersama tetap pada komponen tabel, palet dan layout; enam berkas TSX berubah, tanpa perubahan PHP/kontrak API.

## Bukti dan gerbang

Perintah pengujian dan hasil aktual: bukti 10 tes Log Masuk dan 6 regresi backend/62 asersi sebelumnya dipertahankan karena sumber PHP tidak berubah. Penutupan menjalankan dua tes SSR toolbar/paginasi yang terdampak, TypeScript, build klien/SSR dan render server baru; semua lulus. Build akhir klien 7,78 detik/SSR 738 ms. Build sebelumnya diulang hanya setelah temuan pintasan/palet/navigasi mengubah sumber. Browser membuktikan CSV 8 baris sesuai tampilan, berkas 559 byte dengan8 baris Gagal, unduhan HTTP200. Konsol akhir pada halaman/palet/panduan bersih tanpa pesan. Semua rincian terdapat pada EVIDENCE.md dan CLOSURE_BROWSER.json; tidak menjalankan seluruh suite atau migrasi/seed ulang.

Gerbang penerimaan G01–G09: G01 modular/Inertia/Ziggy langsung lulus; G02 indeks aditif/ULID/seed idempoten/preservasi lulus dari bukti sebelumnya; G03 izin/kolom sensitif/modul/fitur/pekerja/unduh lulus dari bukti sebelumnya; G04 kueri/tampilan/detail/CSV/retensi lulus; G05 mockup/keyboard/responsif/panduan bergambar lulus; G06 build/render server dan hidrasi/interaksi browser lulus; G07 critical/rollback audit/preservasi log lulus; G08 PLAN/persetujuan/bukti/serah terima tersedia, check-report tetap menolak PARTIAL sebagaimana A07; G09 ditunda pengguna. Tidak memalsukan status COMPLETE untuk meloloskan validator.

Batas yang dicatat: Chrome memberi peringatan keamanan saat mengunduh melalui HTTP lokal. Unduhan tetap200 dan berkas sesuai; tidak mengklaim penerapan HTTPS produksi. Setelah navigasi penutup, halaman/palet/panduan tidak menghasilkan galat/peringatan/issue konsol. Kegagalan awal alat (new_page timeout, jalur screenshot ditolak, pilihan select harus memakai label, Shift+/ dipahami sebagai /) dicatat sebagai masalah alat; diperbaiki melalui navigasi halaman yang sudah ada, penyalinan byte screenshot asli ke workspace, label opsi dan tombol ? yang tepat. Tidak menyatakan seluruh rangkaian awal tanpa kegagalan.

## Data dan pengoperasian

Snapshot akhir 11 migrasi/15 pengguna/4 peran/25 izin/14 pengaturan/1 preferensi/26 notifikasi/1 media/audit 55/login 130; token/tampilan/antrean/gagal 0 dan basis data pengujian kosong. Dibanding awal penutupan, satu audit ekspor ditambahkan; satu login untuk penerimaan ditambahkan terhadap snapshot implementasi awal. Digest .env/akun demo/notifikasi/prefix log lama tetap. Nilai tema/aksen/sidebar kembali light/quartz/tidak terlipat. Digest preferensi berubah karena metadata waktu simpan saat uji gelap/terang, bukan kehilangan pilihan; tidak memundurkan waktu/version data.

SSR yang sempat berhenti dipulihkan pada 13715, lalu bundle dimuat ulang setelah pemilik absolut diverifikasi. Proses akhir SSR 2348 dan pekerja ekspor PID 5156 terverifikasi menunjuk NusaCore; 13714 tidak disentuh. Pekerja memakai queue:work tersembunyi agar tidak memunculkan CMD berulang; harus dimuat ulang secara terarah bila kode ekspor berubah. Tidak ada dependensi baru, reset, rotasi, seed keseluruhan, hapus log/media atau retensi apply runtime.

Browser ditinggalkan pada /system/login-logs, lebar 1440, light/quartz, panduan tertutup dan pilihan tabel bawaan. Langkah berikutnya hanya menunggu arahan pengguna; tidak memulai TASK-018. Pemulihan perubahan frontend selektif dan gambar/dokumen; jangan menghapus data runtime untuk membatalkan penutupan.

[Panduan](../../LOGIN_LOGS.md), [bukti](EVIDENCE.md), [rencana](PLAN.md), [persetujuan](APPROVAL.md).
