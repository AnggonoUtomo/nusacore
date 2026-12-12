# Kebijakan Rilis

Fondasi NusaCore menggunakan penomoran versi semantik `MAJOR.MINOR.PATCH`. Versi aplikasi dan versi cetak biru dapat berbeda. Perubahan yang memutus kompatibilitas memerlukan versi mayor; penambahan yang kompatibel menggunakan versi minor; koreksi dan penyempurnaan dokumentasi menggunakan versi patch.

Setiap rilis harus menyertakan riwayat perubahan, informasi kompatibilitas, ADR/CT/VS terdampak, prosedur migrasi dan pemulihan, serta bukti pengujian yang relevan. Aplikasi turunan menggabungkan pembaruan secara manual setelah ditinjau. **Jangan menimpa kode khusus pelanggan secara otomatis.**

## Gerbang rilis setelah konsolidasi

TASK-021 tidak membuat tag atau menyatakan rilis produksi. Fondasi/cetak biru/skema saat ini 1.0.0/1.0.2/13. Temuan audit, lima cakupan API dan penerimaan terpadu sudah ditutup melalui TASK-021–027; VS-001–016 COMPLETE untuk fondasi lokal sesuai [gerbang akhir](implementation/tasks/TASK-027/GATES.md). Hasil ini tidak membuat tag atau menyetujui rilis produksi. Pisahkan kelengkapan base Web dari kesiapan penerapan produksi.

Rilis memerlukan manifest/baseline/migrasi yang cocok, lockfile ditinjau, matriks 130 BR/28 NFR, status G01–G09 yang jujur, bukti pemulihan DB/media, prosedur upgrade/pemulihan manual serta kondisi server sasaran. Tetapkan operator/jadwal/retensi/enkripsi cadangan dan target pemulihan per penerapan; belum ada nilai yang disetujui secara universal. Jangan menjadikan nol temuan pada audit lama sebagai jaminan keamanan saat ini.
