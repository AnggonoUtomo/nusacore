# API-SYSTEM-001 — Lima cakupan API baca sistem

Status: DISETUJUI sebagai rincian instruksi pengguna/A08; TASK-022–026. Semua jalur diawali/api/v1, Bearer Sanctum sah, akun aktif/tidak terhapus, modul/dependensi aktif, kemampuan DAN izin/Policy wajib. Cookies Web tidak menggantikan Bearer. Batas bersama 60/menit/pengguna dan private/no-store berlaku; token lama tidak mendapat hak baru.

| GET | Kemampuan | Izin/Policy | Representasi |
|---|---|---|---|
| /roles | roles:read | RolePolicy.viewAny | data/meta/links peran guard web |
| /roles/{role} | roles:read | RolePolicy.view | peran dan metadata izin terdaftar/aktif |
| /permissions | permissions:read | system.permissions.view | metadata izin guard web yang terdaftar/aktif |
| /permissions/effective | permissions:read | system.permissions.view dan access.preview; target lain juga UserPolicy.view | pratinjau melalui EffectivePermissions, tanpa email/kredensial |
| /settings | settings:read | SettingsPolicy.viewAny | peta key→value hanya definitions.public dari kode |
| /login-logs | login-logs:read | LoginLogPolicy.viewAny | data/meta/links dengan LoginLogData |
| /login-logs/{log} | login-logs:read | LoginLogPolicy.viewAny | detail aman yang sama dengan Web |
| /audit-logs | audit-logs:read | AuditLogPolicy.viewAny | data/meta/links dengan AuditLogData |
| /audit-logs/{log} | audit-logs:read | AuditLogPolicy.viewAny | detail perubahan tersaring, tanpa JSON mentah |
| /modules | modules:read | ModulePolicy.viewAny | data/meta/links; key/name/version, hanya modul aktif yang memiliki izin terkait pada aktor atau tanpa izin khusus |
| /health | health:read | HealthPolicy.viewAny | status,checked_at,summary,checks hanya key/status; bukan versi/path/values/advice/error internal |

ID peran/log pada jalur harus ULID; cacat/tidak ditemukan404. Parameter user pada pratinjau harus ULID; format cacat422, target tidak ditemukan404. Detail peran guard asing404. Role id/name/guard_name/created_at/permissions_count; detail menambah permissions yang tersaring registri. Metadata izin id/name/label/group/module/registered; izin lama di luar registri tidak dipublikasikan. Pratinjau menerima user opsional (bawaan diri sendiri), module opsional sesuai registri; target lain memerlukan izin melihat pengguna. Tidak mengganti sesi atau melakukan impersonasi.

Daftar roles/permissions/modules menerima page1–100000, per_page10/25/50/100 (bawaan10), search kosong atau3–160 karakter setelah trim, sort dan direction asc/desc. Sort peran/izin name/created_at (bawaan name), modul name/key (bawaan name). Bawaan arah asc. Pencarian literal dan pengurut ID/kunci stabil. Daftar log menerima parameter yang sama, bawaan arah desc; sort LoginLog occurred_at/outcome/source, AuditLog hanya created_at. Semua daftar mengembalikan data kosong untuk page di luar hasil dan meta current_page/per_page/total/last_page; links first/last/prev/next hanya mempertahankan parameter sah. Preferensi/tampilan Web tidak digunakan.

Penyaring log berbentuk filters. LoginLog: period all/today/7/90/180/365 (all=30 hari terakhir), outcome all/success/logout/failure/blocked, user all/ULID, source all/web. AuditLog: period sama, module all/kunci AuditLogData.MODULES, event all/kunci AuditLogData.events, subject all/kunci SUBJECTS, actor all/ULID. Periode mengikuti batas Web dan waktu respons UTC. Pencarian/rincian sensitif mengikuti izin dan presentasi Web yang sudah disaring; data pribadi/raw context/JSON bebas tidak ditambahkan.

GET settings/health/detail tidak menerima parameter. Settings tidak mengikuti is_public dari DB bila berbeda dengan registri kode. Health memakai snapshot diagnostik yang sudah ada, tanpa parameter bypass/URL/refresh/perintah. Status minimum200 juga saat warning/critical; tidak melakukan perbaikan sistem.

Semua parameter/penyaring/kolom asing ditolak422 dengan errors; ukuran/tipe/arah/sort tidak sah ditolak. Kesalahan mengikuti kontrak lama:401 unauthenticated,403 forbidden,404 not_found,405 method_not_allowed,422 validation_failed,429 too_many_requests/Retry-After,500 server_error tersaring. Seluruh operasi hanya baca dan tidak membuat audit mutasi, ekspor, token, pengaturan, peran atau log baru. Sanctum tetap dapat memperbarui last_used_at token yang dipakai.

Sumber teknis: [Sanctum](https://laravel.com/php/docs/13.x/sanctum), [Policy/Gate](https://laravel.com/php/docs/13.x/authorization), [paginasi](https://laravel.com/php/docs/13.x/pagination). Kontrak lama token/profil/pengguna tetap berlaku kecuali perluasan kemampuan aditif A08.


## Penggunaan integrasi

Buka Akun → Token API pada Web, lalu pilih kemampuan baca sesuai operasi dan masa berlaku. Salin rahasia satu kali ke penyimpanan integrasi yang sesuai. Akun tetap harus mempunyai izin terkait; kemampuan token tidak menambahkan izin pada akun. Token lama dapat tetap digunakan untuk kemampuan asalnya.

Contoh berikut memakai penanda pengganti, bukan token yang diterbitkan:

```bash
curl -H "Accept: application/json" -H "Authorization: Bearer <TOKEN_ANDA>" "http://nusacore.test/api/v1/roles?per_page=10&sort=name&direction=asc"
curl -H "Accept: application/json" -H "Authorization: Bearer <TOKEN_ANDA>" "http://nusacore.test/api/v1/health"
```

Contoh bentuk daftar kosong:

```json
{"data":[],"meta":{"current_page":1,"per_page":10,"total":0,"last_page":1},"links":{"first":"http://nusacore.test/api/v1/roles?page=1","last":"http://nusacore.test/api/v1/roles?page=1","prev":null,"next":null}}
```

Tautan aktual juga mempertahankan parameter yang lolos validasi. Ikuti links.next sampai null; jangan memakai pilihan ukuran atau tampilan tersimpan dari Web sebagai kontrak API. Skema data lengkap dan parameter tiap operasi tersedia pada [OpenAPI](../api/openapi.yaml).

A10: daftar/detail peran hanya mengungkap super-system dan super-admin kepada pemilik super-system. Penyaringan dilakukan sebelum pagination/total; detail tersembunyi 404. Pratinjau efektif menyaring nama peran/alasan menurut aktor. Akun developer tetap memerlukan kemampuan token masing-masing operasi. Lihat [A10](../amendments/AMENDMENT-A10.md).
