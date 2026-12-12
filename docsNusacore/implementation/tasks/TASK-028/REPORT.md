# Kemajuan TASK-028 — Kesiapan penggunaan ulang templat

Task ID: TASK-028
Vertical Slice: VS-016
Status: PARTIAL
Requested Scope Status: COMPLETE
Tanggal: 13 Desember 2026 (Asia/Jakarta).

Instruksi saat ini selesai: TASK-028 resmi ditetapkan untuk kesiapan penggunaan ulang templat; AGENTS.md pada akar dan docsNusacore sudah diganti menjadi AGENTS_NusaCore.md. Pengguna akan menyediakan AGENTS.md proyek. Panduan NusaCore menjadi dukungan referensi, seluruh isi panduan lengkap sebelumnya dipertahankan setelah pengantar peran dokumen. [PLAN](PLAN.md), [APPROVAL](APPROVAL.md), [peta rename](REFERENCE_RENAME.json).

Pemetaan: BR-001/005/105/106/107/108/109/110/126/127/129/130, NFR-017/018/019/021/022/027/028 dan CT-023/027. Penerimaan fondasi VS-001–016 tetap COMPLETE pada 68f4c67; PARTIAL di sini menandai tujuan kesiapan templat yang tahap panduan/pembuktian pemasangan barunya masih direncanakan.

Berkas: kedua referensi baru, indeks/README/UPGRADE/MASTER_BLUEPRINT/WORKFLOW, STATUS/NEXT_TASK/SESSION_HANDOFF/TASK_INDEX, pemeriksa dokumentasi lama yang masih dipakai, baseline Laragon dan artefak tugas ini. Rujukan tautan aktif diperbarui; nama lama pada narasi historis/manifest sidik tetap menjadi bukti waktu sebelumnya. Tidak membuat AGENTS.md pengganti, aplikasi turunan atau instalasi baru.

Perintah pengujian dan hasil aktual: check-plan melalui Git Bash lulus; python docsNusacore/implementation/tasks/TASK-001/verify_documentation.py --expect-clean lulus 13 pemeriksaan termasuk 990 tautan lokal, ID BR 130/NFR 28/CT 27/ADR 28/VS 16/UI 15, 20 operasi API, nilai awal beku, UTF-8 dan diagram. Git diff --check lulus. Peta rename membuktikan dua tujuan baru, dua nama lama tidak ada, serta isi panduan lengkap sebelumnya tetap utuh. Pemeriksaan tautan tambahan pada catatan akhir disimpan terpisah. Tidak mengulang tes aplikasi/build/browser karena tidak ada perubahan perilaku produk.

Gerbang penerimaan G01–G09: G01 arsitektur/larangan paket tetap; G02 tidak ada perubahan skema/data; G03 otorisasi tidak berubah; G04 rename/rujukan dan pemeriksa dokumentasi lulus; G05/G06 UI/SSR tetap memakai bukti sebelumnya; G07 audit/data tidak disentuh; G08 persetujuan, rencana dan kemajuan tersedia, check-report masih menolak status PARTIAL secara benar; G09 kontrak 20 operasi tetap. Belum menyatakan pembuktian instalasi templat atau seluruh tujuan TASK-028 selesai.

Sisa tujuan TASK-028: panduan penggunaan templat terperinci beserta konfigurasi terpisah per aplikasi, lalu pembuktian pemasangan baru/fungsi dasar pada target lokal terisolasi sesuai baseline dan cakupan yang diizinkan. Tidak perlu menetapkan satu server/OS/domain produksi untuk merencanakan tahap tersebut. Rincian server tujuan menjadi milik setiap aplikasi turunan.

Pemulihan: kembalikan nama/rujukan selektif dari REFERENCE_RENAME.json bila perlu; jangan menimpa AGENTS.md baru yang mungkin dibuat pengguna. Tidak ada migrasi/paket/.env/layanan/data runtime yang diubah. Tidak reset, menghapus atau menyalin data/kredensial.

Status Git: pengguna mengizinkan commit/push perubahan arah dan rename melalui instruksi 13 Desember 2026. Hasil yang telah diperiksa disertakan dalam commit ini; keberhasilan push diperiksa melalui Git sesudah commit. Pengiriman ini tidak mengubah status PARTIAL tujuan penggunaan ulang templat.
