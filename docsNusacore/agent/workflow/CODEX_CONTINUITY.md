# Kelanjutan pekerjaan dan penanganan interupsi Codex

Disetujui pengguna pada 12 Desember 2026 melalui [APPROVAL TASK-021](../../implementation/tasks/TASK-021/APPROVAL.md). Panduan ini melengkapi aturan proyek. Batas satu VS, persetujuan sesuai cakupan, A07, larangan paket dan perlindungan data tetap berlaku.

## Hal yang diketahui dari kejadian sebelumnya

Pengguna menerima pesan pembatasan konten Codex saat pembaruan Laravel yang telah disetujui. Pemicu persis klasifikasinya tidak tersedia. Belum ada bukti bahwa langkah pengguna salah, workspace rusak atau akun dibatasi. Pembaruan Laravel kemudian berhasil dilanjutkan; hasil teknis dan diagnosis ada pada [laporan pembaruan](../../implementation/tasks/TASK-021/LARAVEL_UPDATE_REPORT.md) dan [catatan insiden](../../implementation/tasks/TASK-021/CODEX_RECOVERY.md).

Aturan lokal tidak dapat menonaktifkan pemeriksaan layanan atau menjamin tidak ada pemblokiran berikutnya. Panduan ini memperjelas pekerjaan dan menjaga kelanjutannya; efektivitasnya dalam mengurangi salah klasifikasi belum terbukti.

## Saat mengerjakan tugas

1. Sebutkan hasil konkret yang diminta, berkas/paket sasaran, lingkungan milik proyek dan persetujuan yang berlaku. Contoh: “Lanjutkan TASK-021 pada NusaCore lokal: perbarui laravel/framework ke versi yang disetujui, pertahankan paket lain, tanpa migrasi, lalu uji integrasi terdampak pada nusacore_testing.” Ini penjelasan cakupan, bukan jaminan bahwa layanan akan menerima permintaan.
2. Baca aturan wajib secara lengkap sesuai AGENTS. Untuk penelusuran lanjutan, cari berkas yang relevan lebih dahulu dan baca bagian yang diperlukan. Ringkas keluaran panjang dengan temuan serta lokasi bukti; jangan memasukkan .env, kredensial, seluruh log privat atau data pribadi ke percakapan.
3. Untuk pembaruan dependensi, gunakan sumber resmi, versi sasaran yang disetujui, simulasi perubahan paket dan pemeriksaan kompatibilitas. Saat pemeriksaan keamanan diperlukan, jelaskan tujuan perbaikan dan batas pengujiannya. Gunakan kasus lokal terbatas yang benar-benar diperlukan; hindari pengujian terhadap sistem lain di luar izin. Pertahankan pemeriksaan keamanan yang relevan.
4. Simpan keadaan pekerjaan dan bukti di direktori tugas: cakupan/persetujuan, perubahan, hasil aktual, sumber yang diuji, kegagalan terbuka, batas data/layanan, serta langkah berikutnya. Bedakan keadaan aktif dari riwayat. Jangan menganggap keluaran yang tidak tampil sebagai bukti bahwa operasi gagal atau berhasil.
5. Pertahankan bukti pengujian yang sudah lulus selama sumber dan lingkungan terkait tetap cocok. Ulang hanya area yang berubah, gagal atau kehilangan dasar bukti. Jangan meminta ulang persetujuan yang sudah berlaku; perluasan cakupan tetap mengikuti prosedur proyek.

## Jika pesan pembatasan muncul lagi

1. Jika sesi masih memungkinkan, simpan pesan persis, tanggal/waktu dan zona waktu, model yang dipilih serta ID percakapan/permintaan yang tersedia. Jangan mengarang ID, penyebab, status akun atau hasil operasi.
2. Jelaskan bahwa pembatasan konten layanan berbeda dari galat perintah, kegagalan pengujian, persetujuan proyek atau penolakan eksekusi alat. Sebutkan lapisan yang teramati dan bagian yang belum diketahui.
3. Periksa keadaan aktual sebelum melanjutkan: proses yang masih berjalan, perubahan berkas/lock dan bukti terakhir. Jangan mengulang pemasangan, migrasi atau tindakan tulis hanya karena jawaban tidak terlihat. Lanjutkan pekerjaan yang diizinkan dan dapat dilakukan dengan aman sesuai keadaan yang terverifikasi.
4. Tinjau permintaan terhadap kebijakan layanan. Untuk pekerjaan yang diperbolehkan, gunakan cakupan konkret dan hanya konteks yang diperlukan sesuai panduan resmi. Jangan mencoba melewati pembatasan dengan penyamaran, penggantian kata, perubahan akun/model otomatis, penghapusan riwayat atau pelemahan pemeriksaan keamanan. Mengubah kalimat tidak menjamin jawaban dapat diberikan.
5. Bila pemblokiran berulang atas pekerjaan yang sah, siapkan laporan singkat yang sudah disamarkan melalui `/feedback` bila tersedia atau OpenAI Support. Pengiriman laporan kepada pihak lain membutuhkan instruksi pengguna. Daybreak tidak dijadikan prasyarat pemeliharaan Laravel berdasarkan pesan tersebut; persetujuan Daybreak pun tidak menjamin setiap permintaan dijawab.

## Melanjutkan di sesi ini atau sesi berikutnya

Baca bagian aktif STATUS, NEXT_TASK, SESSION_HANDOFF dan PLAN/APPROVAL tugas; cocokkan dengan keadaan berkas dan proses sekarang. Gunakan hasil yang terverifikasi terakhir, lalu kerjakan langkah yang masih terbuka dalam cakupan yang disetujui. Status PARTIAL dan alasan penundaan harus tetap dinyatakan apa adanya. Pernyataan pengguna akan melanjutkan proyek di sesi ini tidak otomatis mengizinkan seluruh VS, API, migrasi, penerapan atau commit/push berikutnya.

Sumber resmi: [pemeriksaan tambahan dan pelaporan kemungkinan kesalahan](https://help.openai.com/en/articles/20001326-additional-safety-checks-for-biological-and-cybersecurity-requests-in-chatgpt-codex-and-the-api), [penolakan prompt dan umpan balik Codex](https://help.openai.com/en/articles/9824988-why-was-my-prompt-blocked-in-chatgpt-or-codex).
