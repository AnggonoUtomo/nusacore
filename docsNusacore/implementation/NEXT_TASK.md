# NEXT_TASK — TASK-028 kesiapan penggunaan ulang templat

13 Desember 2026 (Asia/Jakarta). Fondasi VS-001–016 tetap COMPLETE; TASK-027 dikirim 68f4c67. Pengguna menetapkan TASK-028 untuk kesiapan penggunaan ulang templat dan meminta pemisahan referensi agen.

## Hasil instruksi terakhir

- TASK-028 sudah mempunyai [PLAN](tasks/TASK-028/PLAN.md) dan [APPROVAL](tasks/TASK-028/APPROVAL.md).
- AGENTS.md pada akar dan docsNusacore diganti menjadi AGENTS_NusaCore.md. Akar adalah penunjuk; [panduan lengkap](../AGENTS_NusaCore.md) menjadi dukungan referensi.
- AGENTS.md dibiarkan untuk instruksi proyek turunan yang disiapkan pengguna. Referensi dan pemeriksa dokumentasi sudah mengikuti nama baru.
- [Baseline Laragon](TEMPLATE_BASELINE.md) tetap menjadi lingkungan referensi; tidak meminta satu server/OS/domain produksi.

## Sisa tujuan TASK-028

1. Panduan rinci membuat aplikasi turunan dengan paket terkunci dan konfigurasi yang terpisah: identitas/URL/domain, DB/kunci/kredensial, sesi/cache, penyimpanan, port SSR dan pekerja.
2. Pembuktian pemasangan baru serta fungsi dasar pada target lokal terisolasi sesuai baseline dan lingkup yang diizinkan, tanpa memakai/mereset data NusaCore.

Status keseluruhan TASK-028 masih PARTIAL karena dua hasil di atas belum dikerjakan. Penetapan arah dan perubahan nama yang diminta saat ini selesai. [Kemajuan](tasks/TASK-028/REPORT.md), [checkpoint](tasks/TASK-028/CHECKPOINT.md). Pengiriman perubahan arah dan referensi disetujui pengguna 13 Desember 2026 dan disertakan dalam commit ini; hasil push diverifikasi melalui Git sesudah commit.

Gunakan kembali bukti lulus yang tetap sesuai. Jangan mengulang suite/build/browser/pemulihan sebagai ritual, membuat fitur bisnis/2FA/passkeys tanpa lingkup, menyalin rahasia/data runtime, mereset/merotasi/seed penuh/menerapkan retensi atau menyentuh port 13714. Produksi mengikuti kebutuhan masing-masing aplikasi turunan.
