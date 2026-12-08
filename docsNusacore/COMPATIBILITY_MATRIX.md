# Matriks Kompatibilitas

Bukti lokal TASK-003/004 diperiksa pada 9 Desember 2026. Versi di bawah merupakan hasil lock/paket terpasang, bukan jaminan seluruh integrasi modul masa depan atau penerapan produksi. TASK-004 tidak mengubah dependensi/lock.

| Teknologi | Versi/ketentuan | Bukti aktual |
|---|---|---|
| Laravel / PHP / Composer | 13.45.0 / 8.4.16 / 2.9.7 | Manifest/platform TASK-003 lulus; TASK-004 lulus 39 pengujian PHP / 299 asersi |
| PostgreSQL | 14.5 | Koneksi dan migrasi lokal; migrasi/rollback/migrasi ulang pada target pengujian baru lulus |
| Inertia Laravel / React | 3.8.0 / 3.11.0 | Protokol halaman, HTML SSR, hidrasi, interaksi dan cadangan perenderan klien lulus |
| React / React DOM | 19.3.1 | Build klien/server serta Chrome desktop/seluler/gelap lulus |
| TypeScript / Vite | 7.0.2 / 8.4.2 | typecheck dan build lulus |
| Node.js / npm | 24.12.0 / 11.6.4 | Pemasangan Node, bundel SSR dan layanan lokal lulus |
| Tailwind / laravel-vite-plugin | 4.3.5 / 3.2.1 | Build lulus, CSS terang/gelap diperiksa |
| Ziggy | 2.7.0 | Rute Web home/identitas dipakai melalui useRoute pada SSR dan klien |
| Spatie Permission | 8.6.0 | Model/pivot ULID, izin langsung/peran dan penolakan akun nonaktif/terhapus lulus; UI VS-010 belum dibuat |
| Sanctum | 4.5.0 | Siklus token Web/API VS-002, kemampuan DAN izin, masa berlaku, hash/pemilik ULID dan pencabutan diuji |
| Spatie Activitylog | Belum dipasang | Integrasi audit tetap VS-013 |
| Spatie Media Library | Belum dipasang | Media/relasi pemilik tetap VS-004/009 |
| Wayfinder/Boost | Dilarang | Tidak ada pada paket PHP/Node; konflik Composer tetap aktif |
| Docker | Tidak wajib | Pengembangan langsung pada Windows/Laragon |

Audit Composer/npm TASK-003 tidak menemukan advisori/kerentanan saat pemeriksaan tersebut; tidak diulang pada TASK-004 karena lock/dependensi tidak berubah. Lihat [laporan fondasi](implementation/tasks/TASK-003/REPORT.md) dan [laporan identitas](implementation/tasks/TASK-004/REPORT.md). Proses SSR/penjadwal sistem operasi dan pemulihan cadangan produksi belum dinyatakan siap.
