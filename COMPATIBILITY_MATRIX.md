# Matriks Kompatibilitas

| Teknologi | Ketentuan | Status pemeriksaan |
|---|---|---|
| Laravel | Versi 13 | Persyaratan PHP diperiksa saat VS-001 |
| PHP | Sesuai persyaratan Laravel terpilih | Belum diuji pada aplikasi nyata |
| PostgreSQL | Wajib | Versi dikunci dan diuji saat VS-001 |
| Node.js | Wajib untuk SSR | Versi diuji saat VS-001 |
| Inertia/React/TypeScript | Wajib | Kompatibilitas diuji saat VS-001 |
| Spatie Permission | Wajib | Pivot ULID diuji saat VS-010 |
| Spatie Activitylog | Wajib | Integrasi audit diuji saat VS-013 |
| Spatie Media Library | Wajib | Relasi/media diuji saat VS-004/009 |
| Sanctum | Wajib untuk REST API | Token dan ULID diuji saat VS-002 |
| Wayfinder/Boost | **Dilarang** | Tidak boleh terpasang |
| Docker | **Tidak wajib** | Pengembangan langsung pada sistem operasi |

Jangan menyatakan suatu kombinasi teknologi kompatibel tanpa bukti instalasi dan pengujian.
