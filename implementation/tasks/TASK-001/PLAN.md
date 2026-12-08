# PLAN — Pemulihan dokumentasi v1.0.2

Status: DISETUJUI_PENGGUNA
Task ID: TASK-001
Vertical Slice: VS-016
Versi rencana: 1, 8 Desember 2026 (Asia/Jakarta)
ID kebutuhan: BR-001–130, NFR-001–028; khususnya BR-075, BR-129, NFR-019, NFR-028.
Kontrak perintah: CT-001–027; pemulihan acuan, bukan implementasi aplikasi.
ADR dan kontrak UI: ADR-001–028, NC-UI-001–015, A01, A02, A03.
Tujuan dan batas pekerjaan: memulihkan rincian yang hilang dari v1.0/v1.0.1 ke paket aktif v1.0.2; mempertahankan usulan yang belum diputuskan; menyeragamkan bahasa Indonesia; menghapus dua folder versi lama setelah verifikasi; melakukan commit dan push ke origin/main.
Modul/berkas yang direncanakan: AGENTS.md, README.md, CHANGELOG.md, COMPATIBILITY_MATRIX.md, RELEASE_POLICY.md, UPGRADE.md, docs/blueprint/**, agent/templates/**, agent/scripts/check-plan, agent/scripts/check-report, agent/workflow/**, implementation/**; penghapusan NusaCore_Blueprint_v1.0 dan NusaCore_Blueprint_v1.0.1. Berkas .gitignore dan .gitattributes hanya untuk mengecualikan rahasia/hasil lokal dan memastikan akhir baris skrip konsisten.
Jalur Web/API yang diizinkan: tidak membuat titik akhir; 20 pasangan metode/jalur OpenAPI dan matriks eksposur tetap.
Migrasi dan prosedur pemulihan: tidak ada migrasi basis data; simpan salinan pemulihan ZIP di luar proyek, periksa kesesuaian isinya sebelum menghapus folder lama, lalu gunakan riwayat Git setelah commit.
Otorisasi dan perlindungan data: catat persetujuan nyata pengguna di APPROVAL.md; tidak menyetujui rencana sendiri; pulihkan kunci izin dan syarat persetujuan penghapusan log kritis; jangan memasukkan rahasia ke Git.
Dependensi dan pemeriksaan paket terlarang: tidak memasang dependensi; Wayfinder dan Laravel Boost tetap dilarang; tidak menambah kewajiban Docker.
Pemeriksaan UI/UX dan SSR: periksa teks, urutan persetujuan, dan tampilan diagram SVG; kontrak 15 komponen dipulihkan. Pengujian aplikasi/SSR tidak berlaku karena aplikasi belum dibuat.
Pengujian dan bukti penerimaan terukur: jalankan check-plan sebelum revisi; bandingkan ID, pengenal teknis, skema dan 20 operasi API terhadap versi lama; periksa tautan lokal, bahasa, dan XML SVG; uji validator dengan isian berbahasa Indonesia serta kasus penolakan; jalankan check-report; periksa isi commit dan kecocokan HEAD lokal/jarak jauh setelah push.
Risiko, hambatan, dan asumsi: terjemahan dapat mengubah makna atau sintaks validator; pemulihan rincian tidak mengesahkan usulan; penghapusan arsip dilakukan hanya pada dua folder yang disetujui setelah salinan terverifikasi.
Hal yang secara tegas di luar cakupan: instalasi Laravel, implementasi satu pun fitur aplikasi, migrasi, perubahan arsitektur/ID/API, persetujuan sasaran kinerja atau pilihan penerbitan token yang masih terbuka.
Pengecualian urutan VS: pengguna secara khusus mengizinkan pemeliharaan dokumentasi ini sebelum VS-001. Ini hanya bagian dokumentasi VS-016; VS-001–016 tidak dinyatakan telah diimplementasikan atau selesai.
Referensi persetujuan manusia: pesan pengguna pada 8 Desember 2026 yang menyetujui rekomendasi evaluasi dan secara tegas memerintahkan penghapusan dokumentasi versi lama, commit, serta push; lihat APPROVAL.md.
