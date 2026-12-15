# TASK-031 — Sidebar, scrollbar dan kebersihan deklarasi paket

15 Desember 2026. Instruksi pengguna mengizinkan scrollbar tipis untuk seluruh area gulir, scrollbar sidebar yang terlihat dan kategori Sistem yang dapat dibuka/ditutup. Instruksi lain mengizinkan penghapusan deklarasi khusus dua paket yang tidak digunakan, selama aplikasi stabil. Instruksi AGENTS.md sebelumnya dicabut pengguna; tidak meminta ulang persetujuan.

Terapkan perubahan di layout/CSS bersama sehingga desktop, sidebar ikon dan drawer seluler konsisten. Sistem awalnya terbuka, otomatis terbuka saat berpindah ke menu Sistem; pada sidebar ikon semua tautan tetap dapat diakses. Pemilihan menu tetap berdasarkan izin server.

Hapus conflict root Composer dan opsi stabilitas redundan; minimum stability bawaan Composer tetap stable. Hapus pemeriksa larangan khusus dan fixture uji terkait. Metadata conflict milik Inertia pada composer.lock/vendor merupakan metadata pihak ketiga, bukan pemasangan; pertahankan agar lock dan paket tidak dipalsukan. Versi/daftar paket tetap. Regenerasi hanya hash/kebijakan root lock melalui kelas Composer resmi, lalu validasi/install simulasi.

Verifikasi terarah: kompatibilitas, build/tipe dan browser untuk interaksi Sistem, scroll, desktop ikon serta seluler. Gunakan kembali bukti peran TASK-030 yang tetap. Tidak reset DB atau mengubah kata sandi. Pengiriman TASK-030/031 disetujui pengguna 15 Desember 2026 melalui instruksi "commit/push dulu bro". Hasil disertakan dalam rangkaian commit ini; keberhasilan push diperiksa melalui Git setelahnya. Commit sebelumnya402c6a8.
