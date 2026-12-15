# Indeks Dokumentasi NusaCore

Direktori `docsNusacore` adalah lokasi tunggal dokumentasi proyek sejak 9 Desember 2026. Semua rujukan pengembangan dan dokumentasi baru ditempatkan di sini. `AGENTS_NusaCore.md` dan `README.md` di akar menunjuk ke direktori ini; nama AGENTS.md disediakan untuk instruksi proyek turunan; `nusacore.json` tetap di akar karena merupakan manifest mesin aplikasi.

| Kebutuhan | Acuan |
|---|---|
| Referensi NusaCore dan urutan membaca | [AGENTS_NusaCore.md](AGENTS_NusaCore.md) |
| Panduan proyek dan pemasangan lokal | [README.md](README.md) |
| Indeks cetak biru | [blueprint/INDEX.md](blueprint/INDEX.md) |
| Rancangan utama | [MASTER_BLUEPRINT.md](blueprint/MASTER_BLUEPRINT.md) |
| Status implementasi | [STATUS.md](implementation/STATUS.md) |
| Tugas berikutnya | [NEXT_TASK.md](implementation/NEXT_TASK.md) |
| Serah terima sesi | [SESSION_HANDOFF.md](implementation/SESSION_HANDOFF.md) |
| Autentikasi Fortify dan perluasan berikutnya | [AUTHENTICATION.md](implementation/AUTHENTICATION.md) |
| Privasi riwayat, cache dan logout lintas tab | [SESSION_PRIVACY.md](implementation/SESSION_PRIVACY.md) |
| Penggunaan komponen dasar dan formulir | [UI_COMPONENTS.md](implementation/UI_COMPONENTS.md) |
| Panduan ruang kerja dan linimasa | [GUIDES_AND_ACTIVITY.md](implementation/GUIDES_AND_ACTIVITY.md) |
| Otorisasi UI, palet dan pintasan | [UI_AUTHORIZATION.md](implementation/UI_AUTHORIZATION.md) |
| Pengendalian akses, matriks dan pratinjau | [ACCESS_CONTROL.md](implementation/ACCESS_CONTROL.md) |
| Manajemen pengguna, profil dan avatar | [USER_MANAGEMENT.md](implementation/USER_MANAGEMENT.md) |
| Pengaturan Global dan penanda fitur | [GLOBAL_SETTINGS.md](implementation/GLOBAL_SETTINGS.md) |
| Log Masuk, privasi dan retensi | [LOGIN_LOGS.md](implementation/LOGIN_LOGS.md) |
| Log Audit, dua aktor dan retensi kritis | [AUDIT_LOGS.md](implementation/AUDIT_LOGS.md) |
| Impersonasi Web, pembatasan tindakan dan audit dua aktor | [IMPERSONATION.md](implementation/IMPERSONATION.md) |
| Registri Modul dan diagnostik Kesehatan Sistem | [MODULES_AND_HEALTH.md](implementation/MODULES_AND_HEALTH.md) |
| Infrastruktur tabel, tampilan dan ekspor | [TABLES.md](implementation/TABLES.md) |
| Lima cakupan API baca dan kemampuan token A08 | [API-SYSTEM-001](blueprint/contracts/API-SYSTEM-001.md), [OpenAPI](blueprint/api/openapi.yaml) |
| Kontrak media yang tersedia | [CORE_MEDIA.md](implementation/CORE_MEDIA.md) |
| Konsolidasi dan penerimaan terpadu VS-016 | [CONSOLIDATION.md](implementation/CONSOLIDATION.md) |
| Laporan penerimaan akhir G01–G09 | [TASK-027](implementation/tasks/TASK-027/REPORT.md), [gerbang](implementation/tasks/TASK-027/GATES.md) |
| Operasional SSR, antrean, cadangan dan pemulihan | [OPERATIONS.md](implementation/OPERATIONS.md) |
| Keterlacakan 130 BR dan 28 NFR | [IMPLEMENTATION_TRACEABILITY.md](implementation/IMPLEMENTATION_TRACEABILITY.md) |
| Indeks tugas dan bukti | [TASK_INDEX.md](implementation/TASK_INDEX.md) |
| Alur kerja dan templat | [WORKFLOW.md](agent/workflow/WORKFLOW.md) |
| Kelanjutan pekerjaan dan penanganan interupsi Codex | [CODEX_CONTINUITY.md](agent/workflow/CODEX_CONTINUITY.md) |
| Kesiapan penggunaan ulang templat TASK-028 | [Panduan](implementation/TEMPLATE_REUSE.md), [laporan COMPLETE](implementation/tasks/TASK-028/REPORT.md) |
| Struktur halaman System, migrasi dan seeder modul | [MODULE_STRUCTURE](implementation/MODULE_STRUCTURE.md), [A09](blueprint/amendments/AMENDMENT-A09.md) |
| Integrasi proyek turunan dan penambahan modul bisnis | [PROJECT_INTEGRATION](implementation/PROJECT_INTEGRATION.md) |
| Lembar integrasi dan instruksi proyek baru | [Lembar proyek](implementation/templates/PROJECT_BRIEF.template.md), [templat AGENTS.md](implementation/templates/AGENTS_PROJECT.template.md) |
| Password profil dan konfigurasi email/aktivasi | [ACCOUNT_EMAIL](implementation/ACCOUNT_EMAIL.md) |
| Backup manual/otomatis dan restore dengan konfirmasi | [BACKUP_RESTORE](implementation/BACKUP_RESTORE.md) |
| Baseline Laragon dan penggunaan templat per aplikasi | [TEMPLATE_BASELINE](implementation/TEMPLATE_BASELINE.md) |
| Kompatibilitas | [COMPATIBILITY_MATRIX.md](COMPATIBILITY_MATRIX.md) |
| Riwayat perubahan | [CHANGELOG.md](CHANGELOG.md) |
| Kebijakan rilis | [RELEASE_POLICY.md](RELEASE_POLICY.md) |
| Peningkatan versi | [UPGRADE.md](UPGRADE.md) |

Semua perintah berikut dijalankan dari akar proyek:

```bash
bash docsNusacore/agent/scripts/check-plan docsNusacore/implementation/tasks/TASK-002
bash docsNusacore/agent/scripts/check-report docsNusacore/implementation/tasks/TASK-002
python docsNusacore/implementation/tasks/TASK-001/verify_documentation.py --expect-clean
```

Rekaman tugas lama dan metadata salinan pemulihan dapat memuat jalur sebelum pemindahan sebagai bukti historis. Gunakan jalur pada indeks ini untuk pekerjaan baru.

Aturan peran developer/admin aplikasi: [A10](blueprint/amendments/AMENDMENT-A10.md), [panduan akses](implementation/ACCESS_CONTROL.md).
