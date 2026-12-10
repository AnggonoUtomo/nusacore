# NEXT_TASK — Tugas Berikutnya

Diperbarui: 10 Desember 2026 (Asia/Jakarta).

Pengguna menginstruksikan **seluruh API ditunda sampai base Web selesai** ([A07](../blueprint/amendments/AMENDMENT-A07.md)). TASK-016 Pengaturan Global Web selesai dan diizinkan commit/push, lalu lanjut **TASK-017 / VS-012 Log Masuk khusus Web**. Jangan menambah kemampuan/endpoint API atau menanyakan ulang usulan yang sudah ditunda. API yang sudah berjalan dipertahankan.

Baca kontrak CT-014/retensi, kebutuhan Log Masuk, mockup menu Login Log dan kode pencatatan yang sudah ada; tulis PLAN/APPROVAL/check-plan sebelum kode. Kerjakan tabel/penyaring/detail berizin, data contoh aditif, retensi dengan simulasi dan pengujian terisolasi, panduan/SSR. Jangan menghapus log runtime atau menjalankan seed keseluruhan/reset. Satu VS Web aktif; VS keseluruhan tetap PARTIAL bila API ditunda sesuai A07.

Pertahankan bukti lulus TASK-016 (SOURCE_FINAL45berkas); tidak mengulang tes/build/browser sebagai ritual. DB pengujian wajib DB_DATABASE=nusacore_testing dan DB_URL kosong, bukan --env=testing saja. Data akhir TASK-01610migrasi/15pengguna/4peran/22izin/13pengaturan/26notifikasi/1media/audit53/login116, testing kosong; nilai uji kembali bawaan. SSR hanya13715 setelah pemilik absolut diverifikasi,13714 tidak disentuh; pekerja ekspor hanya dihentikan bila benar milik NusaCore dan relevan.

Rekaman pengiriman terbaru: TASK-016 dikomit/dikirim **4a260af** ke origin/main sesuai instruksi pengguna. Keputusan A07 sudah menetapkan seluruh API ditunda sampai base Web selesai, mengesampingkan pernyataan “menunggu jawaban API” pada rekaman sebelumnya. Langkah aktif berikutnya adalah Web TASK-017 / VS-012 Log Masuk.
