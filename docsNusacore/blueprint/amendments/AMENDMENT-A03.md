# Amendemen A03 — Standar Bahasa Indonesia

**Status:** Disetujui pengguna · **Berlaku pada:** Master Blueprint NusaCore v1.0.2 dan seluruh dokumentasi turunan.

## Keputusan

1. Penjelasan, ketentuan, panduan, kriteria penerimaan, dan instruksi Codex wajib menggunakan **bahasa Indonesia yang baik dan benar**.
2. Gunakan kalimat yang ringkas, tegas, baku, tidak ambigu, dan mudah dibaca pengembang Indonesia.
3. Nama teknis seperti `NusaDataTable`, `CreateUserAction`, `AGENTS.md`, `POST /api/v1/users`, `Command Contract (CT)`, serta nama pustaka tidak diterjemahkan.
4. Pada penyebutan pertama, istilah asing yang belum umum diberi penjelasan singkat dalam bahasa Indonesia.
5. Hindari campuran bahasa dalam satu kalimat apabila tersedia padanan Indonesia yang jelas: *authorization* → otorisasi, *requirement* → kebutuhan, *acceptance criteria* → kriteria penerimaan, *deployment* → penerapan, *read-only* → hanya-baca/tanpa perubahan data, *fallback* → mekanisme cadangan.
6. Berkas kode/format mesin (`openapi.yaml`, `nusacore.json`, skrip Bash) tetap menggunakan sintaks formalnya; komentar dan pesan yang ditujukan kepada manusia menggunakan bahasa Indonesia.
7. A03 merupakan **revisi editorial**, tidak mengubah identitas atau makna 130 BR, 28 NFR, 27 CT, 28 ADR, 16 VS, 15 komponen UI, maupun Matriks Eksposur API.

## Pemeriksaan editor

- Setiap dokumen `.md` memakai judul, paragraf, tabel, dan instruksi berbahasa Indonesia.
- Penamaan ID/tautan lintas dokumen tetap utuh dan tidak dipertukarkan.
- Istilah yang maknanya berpotensi berbeda dijelaskan, bukan diterjemahkan secara harfiah.
- Pesan untuk Codex tetap menyatakan batas pekerjaan, persetujuan manusia, larangan Wayfinder/Boost, dan kewajiban pengujian.
- Tidak mengklaim bahwa kode Laravel sudah dibuat atau diuji.

## Pemeliharaan editorial 8 Desember 2026

Pengguna menyetujui pemulihan rincian, pelestarian status usulan, penyeragaman bahasa, penghapusan dua folder versi lama setelah pemeriksaan, serta commit/push. Bukti kini tersimpan pada `docsNusacore/implementation/tasks/TASK-001/APPROVAL.md`, relatif terhadap akar proyek. Kegiatan ini tidak menambah ID, mengubah arsitektur, atau mengesahkan implementasi VS aplikasi.

Narasi, label diagram, pesan skrip, dan deskripsi OpenAPI memakai bahasa Indonesia. Nama kolom mesin `Task ID`, `Vertical Slice`, `Decision`, `Status`, serta nilai `APPROVED`, `PENDING`, `DRAFT`, dan `COMPLETE` tetap agar validator kompatibel; artinya dijelaskan dalam [Daftar Istilah](../GLOSSARY.md). Label laporan `Gerbang penerimaan G01–G09` memakai bahasa Indonesia dan diselaraskan dengan skrip pemeriksa.

## Pengecualian nama aksen — 9 Desember 2026

Pengguna secara tegas meminta nama pada menu warna aksen berbahasa Inggris dalam penyelesaian TASK-005: Default, Clean Default, Grey, Stone, Forest, Ruby, Quartz, Aurora, Cooper, Safron, Plum. Pengecualian ini hanya berlaku pada nama aksen; kunci teknis beku, jumlah komponen/VS, kontrak bisnis, narasi, tombol dan panduan Indonesia tetap berlaku. Instruksi nyata tercatat pada [persetujuan TASK-005](../../implementation/tasks/TASK-005/APPROVAL.md).

Pemulihan mencakup kunci izin, struktur tabel/pengaturan, skema CT, perilaku komponen/pintasan, hasil tindakan massal, dan catatan keputusan tertunda. Sasaran p95, pilihan jalur penerbitan token, dan penetapan operasional cadangan tidak berubah menjadi keputusan disetujui karena revisi ini.

## Istilah antarmuka sesuai evaluasi pengguna — 10 Desember 2026

Pengguna meminta “peran dan izin ganti aja namanya jadi Role & permission” dan “kata surel ganti jadi email”. Nama menu/judul/palet/panduan AccessControl memakai **Role & permission** persis; label dan pesan alamat akun memakai **Email/email**, termasuk login/profil/tabel/validasi/CLI. Ini pengecualian editorial yang disetujui langsung, tanpa menerjemahkan ulang kunci izin atau mengubah perilaku/kontrak API. Penjelasan umum tentang peran/izin tetap bahasa Indonesia. Bukti [TASK-015](../../implementation/tasks/TASK-015/APPROVAL.md).
