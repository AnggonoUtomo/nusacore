# Matriks Kompatibilitas

Bukti lokal TASK-003 diperiksa pada 9 Desember 2026. Versi di bawah merupakan hasil lock/paket terpasang, bukan jaminan seluruh integrasi modul masa depan atau penerapan produksi.

| Teknologi | Versi/ketentuan | Bukti aktual |
|---|---|---|
| Laravel / PHP / Composer | 13.45.0 / 8.4.16 / 2.9.7 | Manifest/platform lulus, 14 pengujian PHP / 62 asersi lulus |
| PostgreSQL | 14.5 | Koneksi dan migrasi lokal; migrasi/rollback/migrasi ulang pada target pengujian baru lulus |
| Inertia Laravel / React | 3.8.0 / 3.11.0 | Protokol halaman, HTML SSR, hidrasi, interaksi dan cadangan perenderan klien lulus |
| React / React DOM | 19.3.1 | Build klien/server serta Chrome desktop/seluler/gelap lulus |
| TypeScript / Vite | 7.0.2 / 8.4.2 | typecheck dan build lulus |
| Node.js / npm | 24.12.0 / 11.6.4 | Pemasangan Node, bundel SSR dan layanan lokal lulus |
| Tailwind / laravel-vite-plugin | 4.3.5 / 3.2.1 | Build lulus, CSS terang/gelap diperiksa |
| Ziggy | 2.7.0 | Rute home dipakai melalui useRoute pada SSR dan klien |
| Spatie Permission | 8.6.0 | Model/pivot ULID, izin langsung/peran dan penolakan akun nonaktif/terhapus lulus; UI VS-010 belum dibuat |
| Sanctum | 4.5.0 | Token hash dan pemilik ULID/polimorfis diuji; alur HTTP token tetap VS-002 |
| Spatie Activitylog | Belum dipasang | Integrasi audit tetap VS-013 |
| Spatie Media Library | Belum dipasang | Media/relasi pemilik tetap VS-004/009 |
| Wayfinder/Boost | Dilarang | Tidak ada pada paket PHP/Node; konflik Composer tetap aktif |
| Docker | Tidak wajib | Pengembangan langsung pada Windows/Laragon |

Audit Composer/npm tidak menemukan advisori/kerentanan pada pemeriksaan ini. Lihat [laporan](implementation/tasks/TASK-003/REPORT.md) untuk perintah, sumber, artefak dan batas pembuktian. Proses SSR/penjadwal sistem operasi dan pemulihan cadangan produksi belum dinyatakan siap.
