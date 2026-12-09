# Komponen Dasar NusaCore

Kontrak beku tetap [COMPONENT_CONTRACT](../blueprint/ui-ux/COMPONENT_CONTRACT.md). Catatan ini menjelaskan komponen VS-004 yang tersedia dan telah dipakai, bukan menambah komponen ke-16 atau menyelesaikan seluruh tahap UI.

| Komponen | Pemakaian dan keadaan |
|---|---|
| NusaPageHeader — NC-UI-004 | Judul/deskripsi/eyebrow/aksi, `breadcrumbs` opsional dan daftar `shortcuts` sesuai konteks. Daftar kosong menyembunyikan pintasan. Bilah atas tetap menyediakan jejak navigasi kerangka. |
| NusaStatCard — NC-UI-005 | `title`, `description`, `value`, `icon`, `state`, `trend`, `onRetry`. Nilai nol sah ditampilkan sebagai nol. Memuat, kosong/tidak tersedia dan gagal tidak menampilkan angka lama atau angka palsu. Tren memuat label dan arah tanpa mengasumsikan naik selalu baik. Dipakai pada dasbor akun. |
| NusaStatusBadge — NC-UI-011 | Nada success/warning/danger/neutral/info; teks selalu menyebut status. Status utama mempertahankan warna semantik pada semua aksen. Dipakai pada profil dan token. |
| NusaEmptyState — NC-UI-012 | Variasi empty/search/forbidden/error, judul/deskripsi dan action opsional. Tidak membuat tombol yang tidak diizinkan secara otomatis. Dipakai pada daftar token/notifikasi. |
| NusaConfirmDialog — NC-UI-003 | Buka/tutup terkendali, trigger, judul/deskripsi, label konfirmasi, tingkat keparahan, pending/disabled/error serta `fallbackFocusRef`. Dipakai untuk pencabutan token melalui Web. |
| NusaAvatar — NC-UI-015 | Nama, sumber foto dari jalur pemilik berizin, ukuran small/medium/large. Cadangan inisial tetap dan pemulihan gambar gagal; tanpa pembacaan penyimpanan peramban saat SSR. Foto pengguna yang diunggah tetap integrasi VS-009. |

NusaConfirmDialog memakai Radix AlertDialog yang telah terpasang. Fokus awal ada pada Batal; Tab tertahan di dialog. Escape/Batal membatalkan ketika tidak sedang memproses. Saat menunggu, fokus berada pada isi dialog dan kedua tombol dinonaktifkan agar tindakan tidak dikirim dua kali. Saat gagal, pesan setempat muncul dan fokus kembali ke konfirmasi untuk mencoba lagi. Setelah ditutup fokus kembali ke pemicu; jika pemicu hilang karena item dihapus, fokus menuju rujukan cadangan milik halaman.

Token desain dasar berada di `resources/css/tokens.css`; tata letak kerangka di `shell.css` dan komponen dasar di `components.css`. Gunakan variabel permukaan/teks/aksen/status/jarak/sudut/fokus/lapisan bersama. Lapisan dialog 140 harus berada di atas latar 130. Perubahan aksen tetap melalui UiPreferencesProvider; jangan mengembalikan penguncian kontrol atau menunggu server sebelum mengubah tampilan.

Dasbor tetap menampilkan data akun sendiri; statistik organisasi dan linimasa masa depan belum tersedia. Komponen tabel/formulir penuh/penjaga izin mengikuti VS-005/006/007; panduan/linimasa menyeluruh mengikuti VS-008. Bukti SSR keadaan komponen, dialog browser dan lebar 320–1440 piksel ada pada [TASK-006](tasks/TASK-006/REPORT.md).
