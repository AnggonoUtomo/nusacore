# Alur Kerja Bertahap Standar PIMS

1. Baca AGENTS.md proyek bila tersedia, referensi `docsNusacore/AGENTS_NusaCore.md`, `docsNusacore/INDEX.md`, `docsNusacore/implementation/STATUS.md`, dan VS kandidat.
2. Susun PLAN dengan pemetaan BR/CT/ADR/UI/API serta pengujian; minta APPROVAL manusia.
3. `check-plan TASK_DIR` wajib lulus. Pemeriksaan struktur **bukan** pengganti persetujuan.
4. Kerjakan **satu** VS yang disetujui hingga tuntas, termasuk UI, pengisi data awal, Web/API yang diekspos, dan pengujian.
5. Buat REPORT, jalankan `check-report`, tinjau bukti penerimaan, lalu perbarui STATUS/NEXT_TASK/HANDOFF/TASK_INDEX.
6. Minta izin sebelum commit/push Git atau menambah dependensi.

Tidak ada otomasi yang boleh mengarang persetujuan. Jika kontrak yang dibekukan bertentangan dengan kebutuhan baru, hentikan pekerjaan sampai ADR/amendemen ditinjau dan disetujui.

Untuk menjaga bukti dan melanjutkan pekerjaan setelah interupsi, ikuti [panduan kelanjutan Codex](CODEX_CONTINUITY.md). Panduan ini tidak menjamin ketersediaan jawaban layanan dan tidak menggantikan batas izin proyek.

## Batas pemeriksaan otomatis

`check-plan` dan `check-report` memeriksa struktur isian, bukan membuktikan kebenaran persetujuan atau hasil. Dari akar proyek, panggil keduanya melalui `bash docsNusacore/agent/scripts/check-plan DIREKTORI_TUGAS` atau `bash docsNusacore/agent/scripts/check-report DIREKTORI_TUGAS`; direktori tugas berada di `docsNusacore/implementation/tasks/`. Nama kolom mesin dan status dijelaskan pada [Daftar Istilah](../../blueprint/GLOSSARY.md). Pemeriksa wajib menolak hasil meskipun skrip lulus bila pemetaan CT/ADR/UI/API, otorisasi, strategi uji, bukti aktual, dampak migrasi/SSR/API, atau pembaruan serah terima belum lengkap. Penyimpangan cakupan tanpa persetujuan tetap menghalangi penyelesaian.

Persetujuan yang sudah diberikan pengguna dalam percakapan dapat dicatat dengan kutipan dan sumber; jangan membuat keputusan persetujuan sendiri. Lulus pemeriksaan struktur tidak mengizinkan commit/push tanpa izin pengguna. Diagram menjalankan persetujuan sebelum `check-plan`.
