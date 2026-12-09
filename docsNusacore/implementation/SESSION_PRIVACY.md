# Privasi Riwayat Halaman dan Logout

TASK-009 merevisi kerangka VS-003 serta integrasi CT-002. [Laporan](tasks/TASK-009/REPORT.md), [bukti](tasks/TASK-009/EVIDENCE.md).

## Penyebab yang dibuktikan

Fortify sudah melakukan logout guard, invalidasi sesi dan regenerasi CSRF. Permintaan segar ke halaman privat sesudah keluar ditolak server. Sebelumnya Inertia menyimpan props privat pada history.state; Back dapat menampilkan kembali salinan itu tanpa permintaan server. Cache tampilan ini berbeda dari sesi server yang masih sah.

## Perlindungan bersama

- Respons Web Laravel memakai Cache-Control private/no-store/no-cache/max-age=0/must-revalidate, Pragma no-cache dan Expires 0. Aset statis Apache tidak diubah.
- SessionLogoutResponse memanggil Inertia::clearHistory setelah Fortify membatalkan sesi. Halaman login tanpa autentikasi juga membersihkan riwayat/prefetch, termasuk ketika sesi berakhir melalui middleware.
- HTTPS memakai encryptHistory native Inertia. Kunci berada pada sessionStorage milik Inertia dan dirotasi saat clearHistory; ini memerlukan crypto.subtle/lingkungan aman. Tidak menyimpan token autentikasi di localStorage.
- HTTP lokal memakai PrivateHistoryVault: data halaman/draf hanya di peta memori dokumen, maksimal 100 entri. History API menerima penanda acak 128 bit, tanpa props/identitas/draf. replaceState memperbarui penanda yang sama agar pengetikan tidak membuang halaman sebelumnya. Entri terbuang/hilang meminta dokumen segar ke server.
- Listener popstate dipasang sebelum router.init. Penanda yang masih dimiliki akun aktif dipulihkan hanya dalam peristiwa di memori; penanda yang tidak ada/berbeda akun dan entri privat polos dari versi lama tidak dipercaya. Isi ditutup sebelum meminta ulang halaman. URL tetap berada pada daftar riwayat; jangan mengklaim seluruh riwayat browser dihapus.
- Ketika identitas hilang/berubah, peta/prefetch dikosongkan dan dokumen dimuat ulang dari server sehingga keadaan React/Inertia lama tidak diteruskan. BroadcastChannel nusacore-session hanya mengirim pesan logout tanpa identitas/rahasia; tab privat lain menutup isi dan meminta login. Dukungan tab ini diuji pada Chrome yang tersedia.
- Sebelum pagehide, seluruh body dokumen yang pernah memuat halaman privat ditutup dan diberi inert, termasuk dialog/menu/panduan yang berada pada portal di luar #app. pageshow yang dipulihkan dari cache dokumen (bfcache) meminta ulang ke server, termasuk bila dokumen sebelumnya sudah menjalankan pengalihan. Ini tidak bergantung pada CSS saja: sesi/Policy server tetap pemeriksaan akhir. Pengujian membuktikan navigasi lintas dokumen; tidak mengklaim semua mesin browser memakai bfcache pada percobaan tersebut.
- Salinan props awal SSR pada data-page/script dihapus setelah Inertia membacanya. useUnsavedChanges mengabaikan peringatan draf saat sesi telah berakhir agar tab tidak tertahan pada formulir milik sesi lama.

## Batas dan pemeliharaan

Kembali/Maju selama dokumen/sesi yang sama masih memulihkan draf nonrahasia; tab dimuat ulang, entri terbuang atau logout membuat memori itu hilang. HTTP tidak mengklaim enkripsi dan pemulihan posisi gulir dapat kembali ke awal karena state privat tidak disimpan secara persisten. Kata sandi/rahasia token tetap tidak diingat. Data yang pernah diunduh pengguna berizin tidak bisa ditarik dari tangkapan layar atau salinan di luar aplikasi.

Adaptor HTTP membungkus pushState/replaceState dan memutar ulang popstate di memori sesuai bentuk state Inertia 3.11. Saat memperbarui Inertia, tinjau kembali bentuk state, clearHistory, prefetch, remember dan urutan listener; jalankan tes vault serta browser logout/Back/tab/draf. Jangan mengganti implementasi paket vendor. Bundle yang masih terbuka sebelum pembaruan perlu dimuat ulang agar memakai perlindungan baru. HTTPS produksi beserta sertifikat/terminasi proksi tetap memerlukan bukti penerapan tersendiri; pengujian workspace berjalan pada HTTP lokal dan pengujian PHP memeriksa flag HTTPS.

Tidak ada API sesi baru, perubahan kemampuan token/Policy, migrasi, perubahan kunci/kredensial atau penghapusan log. Referensi: [Enkripsi riwayat Inertia](https://laravel.com/inertia/docs/history-encryption) dan sumber Inertia/Fortify terpasang.
