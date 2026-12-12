# AGENTS_NusaCore.md — Referensi kerja fondasi NusaCore

Dokumen ini menjadi dukungan referensi dokumentasi NusaCore untuk banyak aplikasi turunan. AGENTS.md pada akar proyek, bila disediakan pengguna, memuat instruksi khusus proyek tersebut. Baca referensi NusaCore sesuai bagian fondasi yang dikerjakan bersama instruksi pengguna dan proyek yang berlaku.

Nama khusus AGENTS_NusaCore.md memisahkan referensi fondasi dari berkas AGENTS.md yang digunakan alat agen untuk instruksi proyek. Perubahan nama tidak menghapus ketentuan fondasi yang dicatat di bawah.

**Dilarang mengubah kode, memasang dependensi, menjalankan migrasi, melakukan commit/push, atau mengerjakan beberapa VS tanpa persetujuan pengguna.**

## Urutan membaca

1. `docsNusacore/INDEX.md`, `docsNusacore/blueprint/INDEX.md`, dan `docsNusacore/blueprint/MASTER_BLUEPRINT.md`.
2. BR/NFR, CT, ADR, kontrak UI/API, serta VS terkait.
3. `docsNusacore/blueprint/amendments/AMENDMENT-A02.md` dan `AMENDMENT-A03.md` di direktori yang sama.
4. `docsNusacore/implementation/STATUS.md`, `NEXT_TASK.md`, `SESSION_HANDOFF.md`, dan `TASK_INDEX.md` di direktori yang sama.
5. Kode sumber yang sudah ada serta instruksi tambahan pada direktori terdampak.

## Larangan mutlak

- **Jangan pernah** memasang, memanggil, mengimpor, atau menggunakan `laravel/wayfinder` maupun `laravel/boost`.
- Gunakan rute bernama Laravel dan Ziggy. Jangan mewajibkan Docker.
- Jangan menggunakan REST API aplikasi sendiri sebagai jalur CRUD Inertia.
- Jangan mengekspos titik akhir yang tidak tercantum dalam matriks API.
- Jangan mengubah kontrak yang dibekukan tanpa amendemen dan persetujuan.
- Penanda fitur bukan hak akses: sisi server memeriksa modul aktif, fitur aktif, dan Policy/Gate.
- Jangan membuat API media generik, peningkatan versi otomatis, atau diagnostik yang mengubah sistem tanpa izin.
- Jangan mencatat rahasia, menghapus data produksi, atau memperluas cakupan tugas secara diam-diam.

## Prosedur wajib

1. Pilih tepat satu VS dan tulis `docsNusacore/implementation/tasks/TASK-NNN/PLAN.md`: pemetaan kebutuhan, berkas terdampak, migrasi, risiko, pengecualian, dan bukti pengujian yang direncanakan.
2. Minta persetujuan nyata melalui `APPROVAL.md`. Agen **tidak boleh menyetujui rencananya sendiri**.
3. Dari akar proyek, jalankan `bash docsNusacore/agent/scripts/check-plan TASK_DIR` dan hentikan pekerjaan apabila gagal.
4. Selesaikan sisi server, UI/UX, pengisi data awal, API yang diizinkan, serta pengujian fungsi, otorisasi, dan SSR.
5. Catat hasil aktual dalam `REPORT.md`; jalankan `check-report`; perbarui STATUS, NEXT_TASK, SESSION_HANDOFF, dan TASK_INDEX.
6. Commit/push hanya setelah izin sesuai prosedur.

Semua dokumentasi, rencana, laporan, templat, dan bukti proyek disimpan di `docsNusacore`. Jalankan `check-report` melalui `bash docsNusacore/agent/scripts/check-report TASK_DIR` dari akar proyek. Rekaman historis yang memuat jalur lama tidak menjadi acuan lokasi baru.

## Kelanjutan pekerjaan dan interupsi Codex

Ikuti [panduan kelanjutan Codex](agent/workflow/CODEX_CONTINUITY.md), disetujui pengguna 12 Desember 2026. Nyatakan sasaran, lingkungan, dan izin tugas secara konkret; baca konteks lanjutan seperlunya sesudah aturan wajib. Simpan hasil aktual serta langkah berikutnya, dan gunakan kembali bukti lulus yang masih cocok. Jika konten diblokir, periksa keadaan pekerjaan sebelum mengulang tindakan dan jelaskan batas kepastian. Jangan menjanjikan pemblokiran tidak terulang, melemahkan pemeriksaan keamanan, atau memperluas izin atas nama pemulihan sesi.

## Prinsip teknis dan mutu

Pengendali tetap tipis; aksi/kueri lapisan aplikasi dan aturan domain berbagi aturan antara Web/API. Relasi ULID harus konsisten termasuk pivot Spatie. Otorisasi sisi server menjadi sumber kebenaran. Registrasi akun hanya oleh admin. Impersonasi web maksimal 15 menit. Audit kritis tidak dibersihkan otomatis.

Gerbang: G01 Arsitektur; G02 Basis data; G03 Otorisasi; G04 Fungsional; G05 UI/UX; G06 SSR; G07 Audit; G08 Tata kelola; G09 API. Kegagalan satu gerbang menghalangi penyelesaian VS.

## Standar bahasa A03

Gunakan **bahasa Indonesia baku, jelas, konsisten, dan mudah dipahami** untuk seluruh perencanaan, laporan, pesan pengguna, dan dokumentasi. Nama berkas, kelas, metode, pengenal, titik akhir, serta nama resmi pustaka dipertahankan. Istilah asing yang belum umum dijelaskan pada pemakaian pertama. Hindari campuran bahasa yang tidak perlu.

## Rujukan tampilan wajib

Sebelum mengerjakan antarmuka, periksa menu terkait pada https://nusacore-ui-review-ino-20261127.affectionatecrest3.chatgpt.site/ melalui browser yang terhubung. Ikuti susunan dan interaksi aktualnya; jangan menambahkan popup bila rujukan tidak memakainya. Tombol Tambah Role pada rujukan memakai dialog nama ringkas, sedangkan melihat/mengubah izin langsung di matriks halaman. Instruksi pengguna terbaru mengesampingkan rancangan popup detail/edit peran sebelumnya. Narasi tetap mengikuti A03 dan data/otorisasi mengikuti server, bukan data simulasi mockup.

Instruksi evaluasi terbaru pada TASK-015: menu bernama **Role & permission**, istilah alamat akun **Email/email**, dan tambah/lihat/edit pada /system/users memakai **halaman biasa**, mengesampingkan popup pengguna sebelumnya serta variasi rujukan untuk tiga alur ini. Edit profil dan pengolahan avatar tetap. Baca pembaruan A03/A05 dan USER_MANAGEMENT.md sebelum mengubah alur tersebut.

## Urutan Web dahulu — A07

A07 menahan pengembangan API sampai base Web selesai. Base Web telah ditutup/dikirim 5ee42a1. Instruksi pengguna “ok bro, kerjakan lima cakupan API yang ditunda” mengizinkan TASK-022–026 secara berurutan, dirinci pada [A08](blueprint/amendments/AMENDMENT-A08.md) dan [API-SYSTEM-001](blueprint/contracts/API-SYSTEM-001.md). Lima cakupan tersebut selesai lokal; jangan meminta ulang izin implementasinya. Token lama tidak diperluas. API TASK-022–026 sudah dikirim 5d94c8a. Instruksi pengguna 13 Desember 2026 juga mengizinkan penerimaan terpadu VS-016 yang kini COMPLETE lokal melalui TASK-027. Jangan mengulang pekerjaan yang sudah diterima atau memperluasnya ke produksi/pengiriman berikutnya tanpa izin cakupannya.


## Arah templat untuk banyak aplikasi

Penegasan pengguna 13 Desember 2026: NusaCore adalah basecore/templat yang dipakai ulang untuk banyak aplikasi turunan. Gunakan [baseline Laragon](implementation/TEMPLATE_BASELINE.md) dan persyaratan kompatibilitas proyek sebagai acuan. Server/OS/domain spesifik ditentukan per aplikasi turunan; jangan menjadikannya prasyarat atau mengarahkan tugas fondasi berikutnya menjadi deployment satu server. Setiap turunan mempunyai konfigurasi/identitas/data/layanan terpisah. Inventaris Redis tersedia tidak sama dengan bukti penggunaan backend Redis. Bukti lingkungan lain tetap mengikuti verifikasi lingkupnya.
