# Bukti Pemeliharaan Dokumentasi TASK-001

Tanggal: 8 Desember 2026 (Asia/Jakarta). Lingkungan pemeriksaan: Windows, PowerShell, Python 3.10, Git Bash, ripgrep, dan Chrome melalui DevTools. Tidak memasang dependensi atau menjalankan aplikasi Laravel.

## Pelestarian makna

| Temuan evaluasi | Pemulihan yang diperiksa | Acuan aktif |
|---|---|---|
| Kunci izin hilang | Semua kunci matriks terdahulu kembali, termasuk `system.permissions.view`, `system.audit.view`, `system.login_logs.view`, `system.health.view`, dan `system.roles.create/update/delete` | AUTHORIZATION_MATRIX.md |
| BR-075 kehilangan persetujuan | Penghapusan log kritis memerlukan prosedur administrasi yang disetujui secara terpisah | REQUIREMENT_REGISTER.md dan DATABASE_CONTRACT.md |
| Rincian skema hilang | Nama tabel/kolom, kunci asing, indeks, keunikan, pengecualian tabel internal, dan delapan nilai pengaturan awal dipulihkan | DATABASE_CONTRACT.md dan MASTER_BLUEPRINT.md |
| Kontrak UI memendek | Tetap 15 komponen; `permission`/`anyOf`/`allOf`, keadaan formulir, label/deskripsi/wajib, pintasan aman, hitung mundur impersonasi | COMPONENT_CONTRACT.md dan WORKSPACE_SPEC.md |
| Perilaku CT hilang | Skema formal CT, normalisasi surel, konfirmasi hapus, pembatasan log, pemberitahuan perubahan skema, pilihan baris gagal/hasil tiap unsur, format ekspor, pengamanan A02 | COMMAND_CONTRACTS.md dan kontrak A02 terkait |
| Pemetaan/bukti berkurang | Penanggung jawab dan pemetaan CT/VS setiap BR dari v1.0.1; bukti yang direncanakan untuk 28 NFR dipulihkan | REQUIREMENT_REGISTER.md |
| Usulan ikut hilang | p95 ≤800 ms/10.000 data, pilihan jalur token, serta penetapan operasional cadangan tetap belum diputuskan | Bagian 15 MASTER_BLUEPRINT.md |
| Bahasa bercampur | Narasi/label memakai bahasa Indonesia; nama pustaka, pengenal, jalur, dan nilai mesin dikecualikan sesuai A03 | GLOSSARY.md, A03, templat, skrip, OpenAPI, SVG |
| Urutan diagram salah | Persetujuan mendahului `check-plan`; tahap pengujian memuat `check-report` | SVG dan WORKFLOW.md |

## Pemeriksaan struktur dan pelestarian

Perintah dari akar proyek:

```text
python implementation/tasks/TASK-001/verify_documentation.py --baseline LOKASI_SALINAN_ZIP --expect-clean
```

Ganti `LOKASI_SALINAN_ZIP` dengan nilai `salinan_pemulihan` dalam [catatan pemulihan](RECOVERY.json). Hasil aktual disimpan dalam [hasil pemeriksaan dokumentasi](VERIFICATION_RESULTS.json). Tanpa opsi `--baseline`, pemeriksa menjalankan pemeriksaan mandiri; pembandingan dengan versi lama membutuhkan salinan lokal tersebut.

Pemeriksa memastikan ID berurutan/unik, delapan pengaturan awal, tautan lokal, UTF-8, XML/label/urutan SVG, metode/jalur/skema/pengenal operasi API, manifest versi, tabel/kolom lama, kunci izin, komponen, serta ketiadaan folder lama. Pemeriksaan struktur tidak membuktikan semantik dengan sendirinya; pemulihan makna ditelaah pada tabel di atas.

## Pemeriksaan validator

[Hasil tujuh kasus](VALIDATOR_RESULTS.json): rencana dengan persetujuan nyata diterima; status persetujuan menunggu dan pemberi persetujuan kosong ditolak; label laporan Indonesia diterima; label lama dan laporan draf ditolak; penggantian metode API pada salinan sementara terdeteksi. Kasus laporan sintetis hanya menguji struktur, tidak menyatakan tugas atau aplikasi telah selesai.

Berkas uji memakai LF sesuai `.gitattributes`. Kegagalan awal akibat CRLF pada berkas uji sementara telah ditelusuri dan diperbaiki pada berkas uji. Skrip tidak dilonggarkan untuk melewati kegagalan tersebut.

## Pemeriksaan diagram

Chrome membuka SVG lokal pada konteks terisolasi. Gambar ditinjau secara visual; seluruh teks berada dalam kanvas 1600×900, label tahap tidak melampaui kotak, dan konsol tidak memuat kesalahan/peringatan. Tangkapan layar disimpan bersama salinan pemulihan lokal sebagai `diagram-setelah-revisi.png`.

## Penghapusan dan pemulihan

Salinan ZIP memuat 111 berkas sebelum revisi, termasuk 30 berkas v1.0 dan 39 berkas v1.0.1. Semua 69 berkas folder lama cocok byte demi byte sebelum penghapusan. Identitas SHA-256 serta lokasi ZIP dicatat pada RECOVERY.json. Kedua jalur folder telah diperiksa sebagai direktori biasa di dalam proyek tanpa tautan sistem berkas; penghapusan menggunakan jalur tetap tanpa opsi paksa dan berhasil.

Untuk pemulihan, ekstrak ZIP ke direktori terpisah terlebih dahulu dan pilih berkas yang diperlukan; jangan menimpa hasil revisi tanpa peninjauan. Salinan ini tidak dipublikasikan ke GitHub.

## Batas bukti

OpenAPI masih kerangka yang harus dilengkapi per VS. Tidak ada pengujian aplikasi, otorisasi waktu eksekusi, migrasi, SSR/hidrasi, atau pemulihan PostgreSQL yang diklaim lulus. Semua VS aplikasi tetap belum selesai. Persetujuan pemeliharaan tidak mengesahkan usulan yang masih terbuka.

## Hasil penutupan

- `check-plan implementation/tasks/TASK-001`: kode keluar 0 sebelum revisi dan setelah penelusuran akhir baris.
- `verify_documentation.py --baseline LOKASI_SALINAN_ZIP --expect-clean`: kode keluar 0; 21 pemeriksaan lulus setelah penghapusan dua folder lama.
- `check-report implementation/tasks/TASK-001`: kode keluar 0 setelah laporan dan dokumen serah terima tersedia.
- Tujuh kasus validator/pelestarian kontrak: seluruh hasil sesuai yang diharapkan.
- Telaah makna, bahasa, cakupan, dan pemulihan selesai; tidak ada implementasi aplikasi yang diklaim.

## Lokasi pemeriksa setelah pemindahan 9 Desember 2026

Perintah di atas merupakan bukti historis TASK-001 sebelum pemusatan. Untuk pemeriksaan sekarang, dari akar proyek jalankan `python docsNusacore/implementation/tasks/TASK-001/verify_documentation.py --baseline LOKASI_SALINAN_ZIP --expect-clean`. Skrip menelusuri direktori dokumentasi baru; jalur berkas di dalam ZIP tetap mengikuti sumber historisnya.
