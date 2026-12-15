# NEXT_TASK — Fondasi selesai, penggunaan ulang per proyek

15 Desember 2026. Cakupan pengguna selesai lokal melalui [TASK-034](tasks/TASK-034/REPORT.md): password pada profil, pengaturan MailHog/SMTP dan aktivasi email yang benar-benar berjalan. TASK-032/033 sudah dikomit/push **4c5eda2**; TASK-034 belum dikomit/push. Tidak ada implementasi dari cakupan ini yang masih tertunda.

Fondasi NusaCore sudah cukup untuk base template. Gunakan [TEMPLATE_REUSE](TEMPLATE_REUSE.md), [struktur modul](MODULE_STRUCTURE.md), [standar UI](UI_COMPONENTS.md) dan [pegangan akun/email](ACCOUNT_EMAIL.md) sebagai dokumen integrasi. Server/OS/domain dipilih per aplikasi sesuai baseline pengembangan; tidak menetapkan satu tujuan untuk seluruh proyek.

Pada proyek turunan: buat instalasi/database/APP_KEY/storage/cache/cookie/SSR yang terpisah, isi AGENTS.md proyek, setup/build dan migrasi 15 baseline; konfigurasi email/pengirim/APP_URL tujuan. Buktikan email uji, akun latihan/verifikasi, password/sesi/token, backup dan restore terisolasi milik aplikasi tersebut. SMTP online, HTTPS/kuki/debug, salinan luar mesin dan restart/login OS diterima di lingkungan tujuan. Arsip skema 13 tidak dapat dipulihkan ke kode skema 15; jangan melewati penjaga versi.

Runtime sumber terakhir sehat: SSR 13715, worker/penjadwal/autostart Windows tersedia, MailHog SMTP1025/UI8025; periksa proses/pemilik aktual sebelum operasi. Port13714 milik aplikasi lain. Akun developer terbaru anggono@mail.com dan preferensi pribadi dipertahankan. Akun QA TASK-034 sudah dihapus, bukti/audit privat tetap ada. Tidak reset, restore sumber, mengganti sandi admin/kunci atau mengirim email internet.

Untuk melanjutkan setelah interupsi, cocokkan [SOURCE.json](tasks/TASK-034/SOURCE.json) dan [VERIFICATION.json](tasks/TASK-034/VERIFICATION.json). Ulangi hanya pemeriksaan yang dibatalkan oleh perubahan sumber/lingkungan; jangan mengulang suite/build/browser yang tetap sah. AGENTS_NusaCore.md adalah referensi; instruksi AGENTS.md lama telah dicabut pengguna.

Backup sumber baru skema 15 telah dibuat dengan konfirmasi manual; checksum dan seluruh digest manifest cocok. Arsip tetap privat pada instalasi sumber. Tidak memulihkan database sumber; uji restore skema 15 dan salinan di luar mesin tetap tanggung jawab penerimaan lingkungan tujuan.
