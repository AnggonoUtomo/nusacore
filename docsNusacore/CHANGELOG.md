# Riwayat Perubahan

## TASK-004 — Identitas, 9 Desember 2026, selesai lokal

- Menambahkan masuk/keluar sesi, beranda terlindungi dan pengelolaan token sendiri, dengan UI Indonesia responsif, SSR dan Ziggy.
- Memutuskan jalur token sesuai jawaban pengguna: Web + API terautentikasi. Menambahkan empat operasi yang sudah diizinkan matriks, kemampuan DAN Policy, pembatasan masa berlaku dan pencabutan.
- Menambahkan fondasi log masuk tersamar dan audit kritis atomik; migrasi tambahan/rollback diuji tanpa reset basis data. Pengisi demo lokal terbatas memakai rahasia lingkungan privat.
- Mengamankan sesi, flash rahasia di luar riwayat peramban, kesalahan API, CSP nonce dan header keamanan. Sebanyak 39 pengujian PHP / 299 asersi serta 30 pemeriksaan browser lulus; TypeScript/build/Pint lulus.
- TASK-003 sudah dikirim melalui f491884 sebelum pelaksanaan; TASK-004 belum dikomit/dikirim. Tidak menambah dependensi atau mengubah ID/jalur operasi yang dibekukan.

## TASK-003 — Fondasi, 9 Desember 2026

- Menambahkan Inertia React TypeScript dengan SSR, hidrasi dan Ziggy; halaman awal responsif berbahasa Indonesia mendukung terang/gelap. Perenderan klien saat SSR berhenti dan pemulihan diuji.
- Menyelaraskan pengguna, peran/izin, pivot dan pemilik token dengan ULID; menyediakan modul UserManagement/AccessControl, PostgreSQL baru serta pengisi peran idempoten tanpa akun/kata sandi bawaan.
- Menambahkan nusacore:setup --check hanya-baca dan pemasangan interaktif dengan konfirmasi migrasi/admin, pengulangan aman, penolakan produksi/noninteraktif dan keluaran tanpa rahasia.
- Mengunci dependensi PHP/Node tanpa paket terlarang; 14 pengujian PHP, TypeScript/build serta audit lulus. Proses SSR lokal memakai porta khusus 13715; penjadwal rutin belum dipasang.
- TASK-002 sudah dikirim melalui a0f6a00 sebelum TASK-003 dimulai. TASK-003 kemudian dikomit/dikirim melalui f491884 sesuai instruksi pengguna sebelum TASK-004; tidak mengubah versi manifest atau kontrak dibekukan.

## Pemasangan awal dan pemusatan dokumentasi — 9 Desember 2026

- Memasang Laravel Framework 13.45.0 dengan PHP 8.4.16 untuk langkah awal VS-001, tanpa migrasi atau pemasangan Node. Menambahkan halaman awal berbahasa Indonesia dan pemeriksaan PHP.
- Memusatkan dokumentasi, alur kerja, templat, skrip validator, dan catatan implementasi di `docsNusacore` sesuai instruksi pengguna. Akar proyek menyimpan penunjuk singkat AGENTS/README; manifest mesin tetap di akar.
- Memperbarui rujukan dan catatan status tanpa mengubah kontrak, nomor ID, atau keputusan yang masih berupa usulan. VS-001 tetap belum selesai.

## Pemeliharaan v1.0.2 — 8 Desember 2026

- Memulihkan pengenal izin, struktur tabel/pengaturan, skema dan rincian CT, perilaku 15 komponen UI, pintasan aman, serta pilihan baris gagal dari versi sebelumnya.
- Memulihkan pemetaan penanggung jawab/CT/VS dan bukti NFR; syarat penghapusan log kritis tetap memerlukan persetujuan terpisah.
- Mengembalikan sasaran kinerja dan pertanyaan penerbitan token/cadangan sebagai usulan atau keputusan tertunda.
- Menyeragamkan bahasa narasi, templat, pesan skrip, deskripsi OpenAPI, serta diagram; pemeriksaan rencana pada diagram berada setelah persetujuan.
- Mempertahankan seluruh ID, 15 komponen, 11 aksen, dan 20 operasi API. Tidak memasang dependensi atau mengimplementasikan aplikasi.
- Menghapus dua folder dokumentasi lama setelah salinan pemulihan terverifikasi, sesuai persetujuan pengguna. Versi aktif menjadi acuan tunggal.
- Mencatat rencana, persetujuan, bukti, dan laporan pada `implementation/tasks/TASK-001/`.

## [1.0.2] — 28 November 2026
- Amendemen A03: penyelarasan bahasa Indonesia baku pada dokumentasi dan instruksi Codex.
- Tidak mengubah 130 BR, 28 NFR, 27 CT, 28 ADR, 16 VS, ataupun 15 komponen UI.

## [1.0.1] — 28 November 2026
- Amendemen A02: perintah pemasangan, diagnostik, fondasi media, penanda fitur, dan kebijakan peningkatan versi.
- BR-106–130, NFR-021–028, CT-023–027, ADR-024–028.

## [1.0.0] — 28 November 2026
- Rilis awal Master Blueprint mengikuti standar PIMS.
