# NEXT_TASK — Gunakan panduan pada aplikasi turunan

15 Desember 2026. Panduan integrasi selesai melalui [TASK-035](tasks/TASK-035/REPORT.md), setelah TASK-034 dikirim **2d69a87**. Pengiriman TASK-035 disetujui pengguna dan disertakan dalam commit penutupan ini; keberhasilan push diperiksa melalui Git. Cakupan panduan yang diminta tidak memiliki pekerjaan tertunda.

Mulai dari [PROJECT_INTEGRATION](PROJECT_INTEGRATION.md), isi [lembar integrasi](templates/PROJECT_BRIEF.template.md), lalu gunakan [TEMPLATE_REUSE](TEMPLATE_REUSE.md) untuk instalasi terpisah dan [templat AGENTS.md proyek](templates/AGENTS_PROJECT.template.md) untuk aturan aplikasi. Pilih satu alur bisnis pertama beserta peran, data dan kebutuhan API; server/OS/domain mengikuti proyek, dengan baseline pengembangan sebagai referensi.

Belum ada aplikasi/domain bisnis baru yang dipilih pengguna, sehingga tidak membuat repo, database, modul Katalog contoh atau deployment. Saat proyek ditentukan, buktikan instalasi dan fungsi milik proyek itu. Hasil runtime NusaCore tidak menjadi bukti lingkungan tujuan; SMTP online, restart/login OS, backup luar mesin dan restore skema aplikasi tujuan tetap perlu penerimaan sendiri.

Kode/runtime/data NusaCore tidak diubah pada TASK-035. Tidak perlu mengulang suite PHP, build atau browser TASK-034 untuk dokumentasi ini; verifikasi baru terbatas pada sumber acuan/contoh dan dokumentasi. Sumber pada commit2d69a87 dan bukti TASK-034 tetap menjadi baseline. Tidak ada AGENTS.md aktif baru atau perubahan memori.
