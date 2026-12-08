# NusaCore — Master Blueprint v1.0.2

**Status:** Rilis dokumen acuan pengembangan. **Implementasi aplikasi:** Belum dimulai.

Istilah dan pengenal teknis dijelaskan pada [Daftar Istilah](docs/blueprint/GLOSSARY.md). Rincian yang sempat hilang dari versi terdahulu dipulihkan dalam v1.0.2 pada 8 Desember 2026; sasaran yang belum disepakati tetap berstatus usulan.

NusaCore adalah rancangan *fondasi siap dikembangkan* Laravel 13, Inertia React TypeScript, dan PostgreSQL untuk organisasi tunggal. Distribusinya berupa **templat proyek**, bukan layanan SaaS atau paket Composer.

## Cara menggunakan

1. Baca [`AGENTS.md`](AGENTS.md) dan [`Indeks Blueprint`](docs/blueprint/INDEX.md).
2. Pelajari kebutuhan BR/NFR, kontrak perintah (CT), keputusan arsitektur (ADR), serta tahapan implementasi (VS).
3. Pilih **satu** VS. Susun `PLAN.md`, mintakan persetujuan manusia melalui `APPROVAL.md`, kemudian jalankan `agent/scripts/check-plan`.
4. Kerjakan sisi server, UI/UX, API yang diizinkan, pengisi data awal, dan pengujian. Buat `REPORT.md`, jalankan `check-report`, lalu perbarui dokumen serah terima.

## Ketentuan utama

- Laravel 13, PostgreSQL, Inertia React TypeScript dengan SSR, dan Ziggy konvensional.
- Web Inertia **tidak menggunakan REST API internal**. REST API `/api/v1` tersedia untuk klien eksternal dan aplikasi seluler, memakai Sanctum dan logika bisnis bersama.
- Arsitektur modular monolit, organisasi tunggal, ULID, Spatie Permission/Activitylog, dan pengaturan global bertipe.
- Lima belas komponen UI dibekukan; 11 warna aksen; pengolahan tabel dilakukan di server.
- A02: perintah pemasangan awal, diagnostik, fondasi media, penanda fitur, dan kebijakan peningkatan versi.
- A03: **seluruh dokumentasi memakai bahasa Indonesia yang baik dan benar**; identitas teknis tetap aslinya.
- Pengembangan lokal secara langsung pada sistem operasi tanpa Docker; penerapan mendukung server pelanggan atau VPS.
- **Wayfinder dan Laravel Boost dilarang.**

## Isi rilis

130 kebutuhan bisnis, 28 kebutuhan nonfungsional, 27 CT, 28 ADR, 16 VS, 15 komponen UI, dan sembilan gerbang penerimaan. Paket ini adalah **rilis dokumentasi**, bukan izin menginstal dependensi atau menjalankan kode. Verifikasi kompatibilitas saat VS-001 disetujui.

![Diagram alur kerja Codex NusaCore](agent/workflow/nusacore-workflow-16x9.svg)
