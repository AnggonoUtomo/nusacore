# Matriks Eksposur REST API v1 — Dibekukan

Semua jalur berikut diawali `/api/v1`. Penyebutan sebagai API berarti **boleh disediakan dengan otorisasi**, bukan akses publik. Web Inertia tetap menggunakan rute Web Laravel.

| Sumber daya | Operasi API yang diizinkan | Operasi yang tidak diekspos |
|---|---|---|
| `/auth/tokens` | Buat, lihat metadata, cabut token oleh aktor berizin | Penerbitan token anonim |
| `/me` | Lihat/ubah profil sendiri | Mengubah peran/izin sendiri |
| `/users` | Daftar/buat, detail/ubah dengan izin admin | Hapus/pulihkan/tindakan massal |
| `/roles` | Daftar/detail | Buat/ubah/hapus |
| `/permissions` | Daftar dan pratinjau izin efektif | Mengubah definisi izin |
| `/settings` | Baca pengaturan yang masuk daftar izin | Ubah pengaturan |
| `/audit-logs` | Daftar/detail hanya-baca dengan izin khusus | Ekspor/edit/hapus melalui API umum |
| `/login-logs` | Daftar/detail hanya-baca dengan izin khusus | Ekspor/edit/hapus |
| `/modules` | Metadata modul yang diizinkan | Mengubah konfigurasi modul |
| `/health` | Diagnostik minimum yang terlindungi | Informasi internal sensitif |
| `/impersonation` | **Tidak ada** | Seluruh operasi |

**A02:** pemasangan awal, diagnostik terperinci, pengelolaan media generik, nilai pengganti fitur, dan peningkatan versi tidak menambah titik akhir REST v1. Unggah avatar melalui profil hanya berlaku jika kontrak profil menyatakan dukungannya. Kemampuan Sanctum **dan** Policy/Gate sisi server sama-sama wajib mengizinkan akses.
