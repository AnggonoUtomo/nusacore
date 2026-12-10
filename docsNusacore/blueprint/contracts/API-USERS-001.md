# API-USERS-001 — Profil dan Manajemen Pengguna

Status: DISETUJUI melalui A04 dan PLAN revisi 3 TASK-013. VS-009; CT-003/004/022, BR-028–040. Antarmuka JSON `/api/v1`; Web tetap Inertia langsung dan memakai aksi/kueri/Policy yang sama.

| Operasi | Kemampuan | Izin/Policy | Hasil |
|---|---|---|---|
| GET /me (aditif) | profile:read | identity.viewSelf | 200 data id/name/email/is_active/version |
| PATCH /me | profile:write | updateProfile, hanya pemilik | 200 profil aman |
| GET /users | users:read | system.users.view/viewAny | 200 data/meta/links |
| POST /users | users:create | system.users.create/create | 201 data pengguna |
| GET /users/{user} | users:read | system.users.view/view | 200 data pengguna, termasuk terhapus |
| PATCH /users/{user} | users:update | system.users.update/update, target belum terhapus | 200 data pengguna |

Masukan mutasi wajib JSON. Buat menerima name/email/password wajib, is_active opsional (bawaan true); kata sandi 12–72 karakter/maksimal 72 bita, huruf besar/kecil/angka/simbol. Ubah pengguna menerima version wajib (64 karakter; gunakan nilai heksadesimal dari respons) dan name/email/is_active opsional. Ubah profil menerima version dan name/email saja. Atribut asing termasuk avatar/remove_avatar/password edit/roles/permissions ditolak 422, tidak diabaikan. Nama dipangkas, surel dipangkas/huruf kecil/unik termasuk akun terhapus; perubahan surel membatalkan verifikasinya. Perlindungan diri/admin aktif terakhir dan audit/kunci transaksi sama dengan Web.

Daftar: page bilangan bulat 1–100000, per_page 10/25/50/100 bawaan 10. search opsional kosong atau 3–160 karakter sesudah pemangkasan, literal nama/surel; sort name/email/is_active/created_at (bawaan created_at), direction asc/desc (bawaan desc), id desc sebagai pengurut stabil. filters[status] all/active/inactive/deleted (bawaan all, tanpa akun terhapus); deleted hanya terhapus. Tolak parameter/penyaring asing. Pengaturan/tampilan pribadi Web tidak memengaruhi batas API. Halaman di luar hasil memberi data kosong dengan metadata permintaan; links prev/next mempertahankan hanya parameter yang sah.

Representasi pengguna: id ULID, name/email/is_active, created_at/updated_at/deleted_at UTC atau null, version. Tidak ada password/hash/remember_token/peran/izin/jalur media/URL Web. Respons profil hanya empat atribut identitas lama ditambah version. Pemeriksaan versi terjadi pada baris terkunci; versi tertinggal menghasilkan 409 code conflict dan errors.version, tanpa mutasi/audit. Web tetap kesalahan formulir.

Kesalahan: 401 unauthenticated; 403 forbidden; 404 not_found (ID ULID cacat/tidak ditemukan); 409 conflict; 415 unsupported_media_type untuk mutasi bukan JSON; 422 validation_failed dengan errors; 429 too_many_requests/Retry-After; 500 server_error tersaring. Seluruh respons privat/no-store; batas API bersama 60/menit/pengguna. Akun nonaktif/terhapus atau token dicabut/kedaluwarsa segera ditolak.

Tidak ada API hapus/pulih/massal/media/peran/impersonasi/reset kata sandi. Audit mutasi source api, dua aktor sama, tanpa kata sandi atau token. Sumber teknis: [Sanctum Laravel 13](https://laravel.com/docs/13.x/sanctum) untuk kemampuan bersama Policy dan [paginasi Laravel 13](https://laravel.com/docs/13.x/pagination) untuk paginasi serta tautan terikat parameter sah.
