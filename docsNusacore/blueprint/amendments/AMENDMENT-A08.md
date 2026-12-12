# Amendemen A08 — Pelaksanaan lima cakupan API baca

Status: DISETUJUI melalui instruksi pengguna 12 Desember 2026: “ok bro, kerjakan lima cakupan API yang ditunda”. Base Web ditutup pada 5ee42a1. Penahanan pengembangan API A07 berakhir untuk lima cakupan yang disebut pengguna; batas lain A07 dan seluruh kontrak Web tetap berlaku. Implementasi berurutan TASK-022–026, VS-010/011/012/013/015.

Matriks eksposur tetap:11 operasi GET yang sudah dirancang melengkapi9 operasi yang tersedia, menjadi 20. Tidak ada API tulis, ekspor, retensi, media, impersonasi atau diagnosis terperinci baru. Perincian ada pada [API-SYSTEM-001](../contracts/API-SYSTEM-001.md).

Tambahkan kemampuan opsional pada registri token: roles:read→system.roles.view, permissions:read→system.permissions.view, settings:read→system.settings.view, login-logs:read→system.login_logs.view, audit-logs:read→system.audit.view, modules:read→system.modules.view, health:read→system.health.view. Maksimum larik kemampuan berubah 8→15, unik/berurutan/tanpa wildcard. Delapan kemampuan lama tetap bermakna sama. Token lama tidak dimigrasi dan tidak memperoleh kemampuan baru. Penerbitan memerlukan izin terkini; token turunan tetap subset kemampuan dan masa berlaku token asal. Kemampuan dan Policy/modul aktif diperiksa setiap permintaan. Log Masuk sensitif tetap memerlukan izin tambahan dan hanya menampilkan IP/peramban tersamar.

Daftar token Web memperoleh label tujuh kemampuan baru dalam formulir yang sudah ada; pilihan bawaan tetap profile:read. Tidak menambah/mengubah izin pengguna runtime. OpenAPI diperbarui aditif menjadi 1.2.0, jalur tetap/api/v1. Tidak ada izin commit/push atau produksi otomatis.
