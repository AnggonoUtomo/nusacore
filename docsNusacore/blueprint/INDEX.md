# Indeks Master Blueprint

| Kelompok | Dokumen acuan |
|---|---|
| Istilah dan pengenal teknis | [Daftar Istilah](GLOSSARY.md) |
| Gambaran umum dan keputusan | `MASTER_BLUEPRINT.md`, `adr/ADR_REGISTER.md` |
| Kebutuhan dan keterlacakan | `requirements/REQUIREMENT_REGISTER.md`, `requirements/TRACEABILITY.md` |
| Domain, basis data, dan aturan tetap | `domains/DOMAIN_BOUNDARIES.md`, `database/DATABASE_CONTRACT.md`, `security/AUTHORIZATION_MATRIX.md` |
| Kontrak perintah | `contracts/COMMAND_CONTRACTS.md`, [API-AUTH-001](contracts/API-AUTH-001.md) |
| Antarmuka pengguna | `ui-ux/COMPONENT_CONTRACT.md`, `ui-ux/WORKSPACE_SPEC.md` |
| REST API | `api/API_STANDARDS.md`, `api/API_EXPOSURE_MATRIX.md`, `api/openapi.yaml` |
| Tahapan dan pengujian | `vertical-slices/VS_CATALOG.md`, `testing/ACCEPTANCE_GATES.md` |
| Pengoperasian | `deployment/RUNBOOK.md`, `../agent/workflow/WORKFLOW.md` |
| Amendemen A02 | `amendments/AMENDMENT-A02.md`, `operations/SETUP_AND_DIAGNOSTICS.md`, `domains/MEDIA_AND_FEATURE_FLAGS.md`, `deployment/UPGRADE_COMPATIBILITY.md` |
| Kemampuan token dan API pengguna A04 | [AMENDMENT-A04](amendments/AMENDMENT-A04.md), [API-USERS-001](contracts/API-USERS-001.md); disetujui pengguna 10 Desember 2026 |
| Popup dan pengolahan gambar A05 | [AMENDMENT-A05](amendments/AMENDMENT-A05.md), disetujui untuk revisi 2 TASK-013; A04 kemampuan token telah disetujui untuk kelanjutan API |
| Lima cakupan API baca A08 | [AMENDMENT-A08](amendments/AMENDMENT-A08.md), [API-SYSTEM-001](contracts/API-SYSTEM-001.md), TASK-022–026 |
| Standar bahasa A03 | `amendments/AMENDMENT-A03.md` |

**Urutan kewenangan:** amendemen dan ADR yang disetujui lebih tinggi daripada aturan CT, kemudian kontrak domain, lalu preferensi tampilan UI. Apabila terdapat pertentangan nyata, agen wajib melaporkannya dan meminta keputusan; jangan menyelesaikan konflik secara diam-diam.

**Rilis dokumen bukan bukti penyelesaian aplikasi:** direktori ini berisi acuan dan validator alur kerja. Fondasi VS-001, Identitas VS-002, Kerangka VS-003, Komponen Dasar/Media VS-004 dan Formulir VS-005 diselesaikan melalui TASK-002/003/004/005/006/008 dan tercatat di [status implementasi](../implementation/STATUS.md). Pekerjaan lanjutan tetap memerlukan rencana dan persetujuan sesuai cakupannya.

Catatan pelaksanaan CT-001/002: revisi TASK-007 memakai Fortify sebagai pelaksana sesi Web, tetap sesuai sesi Laravel/Sanctum pada kontrak beku. Lihat [integrasi autentikasi](../implementation/AUTHENTICATION.md); 2FA dan fitur tambahan belum aktif.

VS-006 selesai untuk pengembangan lokal melalui TASK-010: infrastruktur tabel bersama dengan konsumen notifikasi, CT-017/020 dan pola hasil massal CT-019. CRUD pengguna/tindakan pengguna khusus tetap VS-009. Baca [panduan tabel](../implementation/TABLES.md) dan [laporan](../implementation/tasks/TASK-010/REPORT.md).

Pelaksanaan VS-007 tersedia melalui TASK-011: [otorisasi UI dan registri perintah](../implementation/UI_AUTHORIZATION.md). Penjaga tampilan mengikuti Gate server dan izin terbaru pada respons parsial; tidak memperluas matriks API atau registri modul/fitur penuh.

Pelaksanaan VS-008 tersedia melalui TASK-012: [panduan bergambar dan linimasa aktivitas akun](../implementation/GUIDES_AND_ACTIVITY.md). Pembacaan audit dibatasi izin system.audit.view dan keterlibatan akun; API/ruang kerja audit penuh serta impersonasi aktif belum diperluas.

Urutan Web dahulu mengikuti [A07](amendments/AMENDMENT-A07.md). Sesudah Web ditutup, pengguna mengizinkan lima cakupan API melalui [A08](amendments/AMENDMENT-A08.md); TASK-022–026 melengkapi 20 operasi. Penerimaan terpadu akhir VS-016 selesai lokal melalui [TASK-027](../implementation/tasks/TASK-027/REPORT.md); penerapan produksi tetap terpisah.

Penegasan lokasi terbaru: [A09 — halaman System dan database modul](amendments/AMENDMENT-A09.md), sesuai instruksi pengguna 13 Desember 2026. [Panduan implementasi](../implementation/MODULE_STRUCTURE.md).

Aturan dua tingkat administrasi terbaru: [A10](amendments/AMENDMENT-A10.md); kedua peran hanya terlihat bagi super-system.

Backup & Restore dan layanan per instalasi: [A11](amendments/AMENDMENT-A11.md), [panduan](../implementation/BACKUP_RESTORE.md), sesuai instruksi TASK-032.

Password profil, MailHog/SMTP dan aktivasi akun: [A12](amendments/AMENDMENT-A12.md), [pegangan implementasi](../implementation/ACCOUNT_EMAIL.md). Skema terbaru 15; izin tetap 29.
