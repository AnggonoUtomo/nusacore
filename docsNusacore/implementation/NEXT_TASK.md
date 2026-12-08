# NEXT_TASK — Tugas Berikutnya

**Kandidat, BELUM DISETUJUI:** TASK-003 / VS-001 — Kelanjutan Fondasi.

TASK-002 telah menyelesaikan pemasangan Laravel PHP dan pemusatan dokumentasi sesuai persetujuan pengguna. Jangan mengulang pemasangan, menghapus `.env`, atau mengganti kunci aplikasi yang sudah dibuat. Baca [serah terima](SESSION_HANDOFF.md) dan [laporan TASK-002](tasks/TASK-002/REPORT.md).

Susun `docsNusacore/implementation/tasks/TASK-003/PLAN.md` dari kebutuhan VS-001 yang tersisa: arsitektur modular, kesesuaian model/migrasi ULID, koneksi PostgreSQL, Inertia React TypeScript dengan SSR, Ziggy, Sanctum sesuai kontrak, serta pemasangan awal/manifest yang diwajibkan A02. Rincikan kebutuhan, dependensi, berkas, risiko, migrasi/pemulihan, dan bukti G01–G09. Sesuaikan cakupan tugas dengan persetujuan nyata pengguna; jangan menandai VS selesai sebelum seluruh gerbangnya terpenuhi.

Sebelum migrasi apa pun, perbaiki model/migrasi bawaan yang masih menggunakan ID bilangan bulat dan dapatkan izin basis data. Jangan memakai skrip pemasangan yang otomatis bermigrasi. Pemasangan Node serta pengujian SSR belum pernah dilakukan pada TASK-002.

Acuan baru selalu dimulai dari `docsNusacore/INDEX.md`. Jalankan validator dari akar proyek melalui `bash docsNusacore/agent/scripts/check-plan DIREKTORI_TUGAS`. Jangan membuat kembali direktori dokumentasi lama pada akar. Commit/push pekerjaan TASK-002 dan berikutnya memerlukan izin yang sesuai.

Sasaran p95 ≤800 ms pada 10.000 data, jalur penerbitan token, dan operasional cadangan tetap berupa usulan/keputusan tertunda dalam MASTER_BLUEPRINT.
