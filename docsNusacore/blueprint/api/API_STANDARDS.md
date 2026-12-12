# Standar REST API v1

NusaCore mempunyai dua antarmuka. Web Inertia React memakai SSR, sesi Laravel dan perlindungan CSRF, rute Web, respons Inertia atau pengalihan; React mengirim formulir langsung ke rute Web. Web tidak menggunakan REST API sendiri untuk CRUD. REST `/api/v1` ditujukan untuk aplikasi seluler/integrasi eksternal memakai JSON dan token Sanctum Bearer. Kedua jalur menggunakan aksi/kueri lapisan aplikasi yang sama dengan `FormRequest`/`Resource` sesuai jalur dan Policy/Gate server.

- **Format:** OpenAPI 3.x, permintaan/respons JSON, ULID berupa teks, waktu ISO 8601 UTC.
- **Respons:** sumber daya tunggal dalam `data`; daftar dalam `data`, `meta` (`current_page`, `per_page`, `total`, `last_page`), serta `links`. Pembuatan berhasil memakai 201; pencabutan tanpa isi memakai 204.
- **Kesalahan:** 401 belum terautentikasi, 403 tidak diizinkan, 404 tidak ditemukan, 409 konflik, 422 validasi dengan `{message, errors}`, 429 pembatasan permintaan, 500 pesan aman. Kesalahan selain validasi memakai `code` stabil dan `message` tersaring bila relevan; jangan membuka jejak kesalahan atau rahasia.
- **Paginasi:** batas maksimum server dan daftar izin atribut pengurutan/penyaring berdiri sendiri dari pilihan ukuran tabel Web. Tolak ukuran berlebihan atau di luar rentang.
- **Token:** bernama, kemampuan dan masa berlaku terbatas, rahasia hanya ditampilkan sekali dan disimpan sebagai hash, dapat dicabut; status akun serta izin pengguna diperiksa ulang pada setiap permintaan. Kemampuan token dan Policy/Gate harus sama-sama mengizinkan.
- **Keamanan:** jangan tampilkan kata sandi/hash/token rahasia/pengaturan privat dalam JSON/log. Audit mutasi menyimpan sumber `api`. Tidak ada impersonasi API; mutasi hanya bila matriks mengizinkan.
- **Pembatasan:** penerbitan token, autentikasi, API terautentikasi, dan ekspor berat dibatasi permintaannya. Ekspor/latar belakang menjalankan ulang cakupan otorisasi terbaru.
- **Versi:** perubahan yang memutus kompatibilitas memerlukan versi API baru. Penambahan kompatibel memperbarui OpenAPI dan pengujian kontrak.

Setiap operasi wajib menetapkan metode, jalur, `operationId` yang terhubung ke CT, kemampuan token, izin, skema masukan, respons/kesalahan, contoh, paginasi/penyaring, dan pengujian fungsi. Uji kontrak membandingkan jalur yang dideklarasikan, status, serta bentuk respons. Titik akhir di luar Matriks Eksposur tidak boleh dibuat tanpa amendemen yang disetujui. Klien API tidak memperoleh sesi impersonasi Web.

`openapi.yaml` dirinci per VS. TASK-004 melengkapi empat operasi identitas sesuai [API-AUTH-001](../contracts/API-AUTH-001.md); TASK-013 melengkapi lima operasi pengguna/profil melalui [A04](../amendments/AMENDMENT-A04.md) dan [API-USERS-001](../contracts/API-USERS-001.md), sembilan operasi pada tahap itu. TASK-022–026/A08 melengkapi sebelas GET baca sistem melalui [API-SYSTEM-001](../contracts/API-SYSTEM-001.md), menjadi 20 operasi dan 15 kemampuan opsional. Token lama tidak mendapat kemampuan tambahan. Detail perintah dan hasil aktual terdapat pada laporan implementasi terkait.
