import { allowsPermissions, type PermissionRule } from './Permissions';

type Step = PermissionRule & { title: string; body: string };
type Guide = { title: string; intro: string; image: string; alt: string; caption: string; steps: Step[]; example: string; note?: string };
const guides: Record<string, Guide> = {
    'Settings/Index': { title: 'Pengaturan Global', intro: 'Atur bawaan aplikasi sesuai kebutuhan organisasi.', image: 'pengaturan.png', alt: 'Kelompok pengaturan dan formulir bertipe pada halaman Pengaturan Global.', caption: 'Perubahan berlaku pada permintaan berikutnya; preferensi pribadi tetap diutamakan.', example: 'Pilih Tabel dan pencarian, tentukan minimum tiga karakter dan jeda 350 ms, lalu simpan.', steps: [
        { title: 'Pilih kelompok', body: 'Pilih kelompok di sebelah kiri, lalu tinjau keterangan setiap nilai. Statistik menunjukkan data nyata yang dikelola aplikasi.' },
        { title: 'Simpan perubahan', body: 'Ubah nilai lalu pilih Simpan perubahan atau Ctrl+S. Jika isian salah, periksa pesan dan fokus pada kolom yang ditandai. Perubahan belum disimpan dilindungi saat berpindah halaman atau kelompok.', permission: 'system.settings.update' },
        { title: 'Kelola fitur dengan hati-hati', body: 'Penanda fitur hanya membuka atau menutup fitur yang terdaftar. Fitur aktif tetap memerlukan hak akses. Pemeriksaan keamanan inti tidak dapat dimatikan.', permission: 'system.features.update' },
    ], note: 'Retensi log belum menjalankan pembersihan otomatis. Batas impersonasi dipakai setelah modul tersebut tersedia.' },
    'Access/Roles': { title: 'Role & permission', image: 'peran.png', alt: 'Contoh pratinjau akses, daftar peran dan matriks izin', intro: 'Kelola akses sesuai wewenang akun.', caption: 'Contoh pengendalian akses pada data demo.', example: 'Tinjau izin dan peran sebelum menyimpan perubahan.', steps: [
        { title: 'Kelompokkan tanggung jawab', body: 'Pilih peran pada daftar kiri untuk meninjau matriks izin di kanan. Saring dan tampilan menyediakan pencarian, paginasi dan tampilan pribadi. Peran sistem ditandai Dilindungi.' },
        { title: 'Buat dan tinjau matriks', body: 'Pilih Tambah peran (N), isi nama pada dialog ringkas lalu simpan. Pilih peran baru di daftar dan centang tindakan pada matriks, lalu Simpan izin. Anda hanya dapat mendelegasikan izin yang dimiliki.', permission: 'system.roles.create' },
        { title: 'Tinjau akses', body: 'Gunakan pratinjau di atas untuk memeriksa menu, tindakan dan catatan peran. Pratinjau pengguna tersedia bagi akun berizin; akun nonaktif tidak memiliki akses efektif. Pratinjau tidak mengubah sesi.' },
        { title: 'Atur peran pengguna', body: 'Buka detail pengguna lalu Atur peran. Tambah, cabut atau ganti daftar peran. Super-admin aktif terakhir dilindungi.', permission: 'system.roles.assign' },
    ] },
    'Access/Permissions': { title: 'Daftar izin', image: 'peran.png', alt: 'Contoh ruang kerja pengendalian akses', intro: 'Kelola akses sesuai wewenang akun.', caption: 'Contoh pengendalian akses pada data demo.', example: 'Tinjau izin dan peran sebelum menyimpan perubahan.', steps: [
        { title: 'Izin berasal dari kode', body: 'Cari kunci izin dan sumber dayanya. Izin tidak dapat dibuat sembarang melalui formulir.' },
        { title: 'Izin lama dipertahankan', body: 'Definisi yang tidak lagi terdaftar ditandai Izin lama. Sinkronisasi CLI tidak menghapusnya atau mengubah penugasan secara diam-diam.' },
    ] },
    'Access/Effective': { title: 'Pratinjau akses', image: 'peran.png', alt: 'Contoh pengendalian akses', intro: 'Kelola akses sesuai wewenang akun.', caption: 'Contoh pengendalian akses pada data demo.', example: 'Tinjau izin dan peran sebelum menyimpan perubahan.', steps: [
        { title: 'Lihat akses terkini', body: 'Akses saya menampilkan izin efektif Anda. Pratinjau bukan pemberian izin; tindakan tetap diperiksa server.' },
        { title: 'Tinjau pengguna lain', body: 'Dari detail pengguna, pilih Pratinjau akses. Alasan peran hanya tersedia bagi peminta yang berhak melihat izin.', permission: 'system.permissions.view' },
    ] },

    Dashboard: { title: 'Beranda', intro: 'Temukan halaman yang Anda perlukan dan ikuti aktivitas akun.', image: 'beranda.png', alt: 'Contoh dasbor dengan ringkasan akun dan panel aktivitas.', caption: 'Ringkasan dan aktivitas ditampilkan sesuai hak akun.',
        steps: [{ title: 'Kenali ringkasan', body: 'Kartu menampilkan status akun dan notifikasi belum dibaca. Ringkasan token hanya muncul bila Anda berhak melihatnya.' },
            { title: 'Buka ruang kerja', body: 'Gunakan bilah samping atau palet Ctrl+K untuk mencari halaman yang tersedia.' },
            { title: 'Tinjau aktivitas', body: 'Panel aktivitas menampilkan paling banyak sepuluh kejadian terbaru. Buka Lihat perubahan untuk rincian aman; tombol muat ulang mengambil keadaan terbaru.', permission: 'system.audit.view' },
            { title: 'Sesuaikan tampilan', body: 'Pilih tema terang/gelap atau aksen pada bilah atas. Perubahan langsung diterapkan dan tersimpan untuk akun Anda.' }],
        example: 'Buka palet, ketik “notifikasi”, lalu tekan Enter untuk membaca pembaruan akun.', note: 'Aktor asli adalah pengguna yang memulai tindakan. Aktor efektif adalah akun yang digunakan saat tindakan dilakukan; keduanya sama pada penggunaan biasa.' },
    'Account/Profile': { title: 'Profil saya', intro: 'Periksa dan perbarui identitas akun serta avatar Anda.', image: 'profil.png', alt: 'Contoh halaman profil dengan identitas dan informasi akun.', caption: 'Informasi profil dan peran ditampilkan untuk akun yang sedang masuk.',
        steps: [{ title: 'Periksa identitas', body: 'Nama, email, status akun dan inisial avatar membantu Anda memastikan akun yang digunakan.' },
            { title: 'Kenali informasi akses', body: 'Peran menjelaskan kelompok akses akun. Waktu bergabung dan masuk terakhir ditampilkan dalam WIB.' },
            { title: 'Ubah profil', body: 'Pilih Ubah profil atau tekan E. Popup menyediakan nama, email serta crop dan pratinjau avatar privat; gambar dikompres saat disimpan. Jika data berubah selama pengisian, muat ulang sebelum menyimpan kembali. Hak akses tetap dikelola administrator.' }],
        example: 'Buka Ubah profil, perbaiki nama dan simpan. Unggah avatar JPEG, PNG atau WebP maksimal 2 MiB bila diperlukan.' },
    'Account/Notifications': { title: 'Notifikasi', intro: 'Cari dan kelola pembaruan yang ditujukan untuk akun Anda.', image: 'notifikasi.png', alt: 'Contoh tabel notifikasi beserta pencarian, penyaring dan paginasi.', caption: 'Pencarian, penyaring dan kolom bekerja pada data milik akun.',
        steps: [{ title: 'Cari dan saring', body: 'Tekan / untuk memfokuskan pencarian. Ikuti ambang karakter di bawah kolom. Gunakan penyaring status/kategori dan ukuran halaman untuk mempersempit hasil.' },
            { title: 'Atur tampilan pribadi', body: 'Pilih kolom yang perlu terlihat, lalu Simpan tampilan. Nama dan pilihan bawaan hanya berlaku untuk akun Anda.' },
            { title: 'Tandai pesan dibaca', body: 'Gunakan tombol pada baris pesan, atau Tandai semua dibaca untuk pembaruan yang sudah Anda tinjau.' },
            { title: 'Proses pilihan', body: 'Centang baris yang diperlukan dan pilih Tandai dibaca. Jika sebagian gagal, pilihan gagal tetap tersedia untuk ditinjau.', permission: 'system.notifications.bulk_read' },
            { title: 'Unduh CSV', body: 'Pilih Ekspor lalu CSV untuk kolom yang terlihat. Ekspor besar disiapkan di latar belakang; tautan unduh muncul ketika siap.', permission: 'system.notifications.export' }],
        example: 'Cari “panduan”, saring status Belum dibaca, lalu baca pesan yang ditemukan. Hapus penyaring untuk kembali melihat semua pesan.' },
    'Users/Form': { title: 'Formulir pengguna', intro: 'Isi identitas akun lalu simpan. Anda dapat kembali ke daftar atau detail melalui tautan di atas.', image: 'pengguna-form.png', alt: 'Halaman formulir pengguna dengan isian nama, email, status dan avatar.', caption: 'Tambah dan edit pengguna memakai halaman biasa.', steps: [{ title: 'Isi informasi akun', body: 'Nama dan email wajib diisi. Kata sandi awal hanya diminta saat menambah pengguna.' }, { title: 'Periksa status dan avatar', body: 'Pilih status sesuai kebutuhan. Pada akun aktif, unggah dan atur potongan avatar sebelum menyimpan; gambar dikompres saat disimpan.' }, { title: 'Simpan atau kembali', body: 'Simpan membawa Anda ke detail pengguna. Batal atau Kembali meminta konfirmasi bila ada isian yang belum disimpan.' }], example: 'Buka Tambah pengguna, isi nama dan email, tentukan kata sandi awal, lalu simpan.' },
    'Users/Index': { title: 'Pengguna', intro: 'Kelola identitas dan status akun organisasi sesuai kewenangan Anda.', image: 'pengguna.png', alt: 'Contoh tabel pengguna dengan ringkasan, penyaring dan tindakan akun.', caption: 'Data contoh lokal; tindakan mengikuti izin akun.',
        steps: [{ title: 'Cari dan saring', body: 'Tekan / untuk mencari nama atau email. Pilih status aktif, nonaktif atau terhapus dan simpan tampilan pribadi bila diperlukan.' },
            { title: 'Buat pengguna', body: 'Pilih Tambah pengguna atau tekan N untuk membuka halaman formulir. Isi nama, email dan kata sandi awal. Setelah disimpan, Anda masuk ke halaman detail pengguna.', permission: 'system.users.create' },
            { title: 'Ubah identitas', body: 'Klik nama atau Lihat untuk membuka halaman detail. Pilih Edit pengguna atau tekan E untuk membuka halaman edit. Unggah gambar, atur crop dan pratinjau, lalu Simpan; gambar dikompres menjadi WebP. Avatar tersedia untuk akun aktif.', permission: 'system.users.update' },
            { title: 'Nonaktifkan pilihan', body: 'Centang baris lalu Nonaktifkan. Akun sendiri dan super-admin aktif terakhir dilindungi. Pilihan yang gagal tetap ditampilkan.', allOf: ['system.users.update', 'system.users.bulk_update'] },
            { title: 'Unduh CSV', body: 'Pilih Ekspor lalu CSV. Berkas privat memuat kolom yang terlihat dan hanya dapat diunduh oleh pemilik yang masih berizin.', permission: 'system.users.export' }],
        example: 'Saring Nonaktif, cari nama pengguna, lalu buka detail untuk memeriksa identitas sebelum mengaktifkan akun.' },
    'Users/Show': { title: 'Detail pengguna', intro: 'Tinjau akun sebelum mengubah identitas atau aksesnya.', image: 'pengguna-detail.png', alt: 'Contoh detail pengguna dengan identitas dan status akun.', caption: 'Tanggal ditampilkan dalam WIB dan avatar diakses secara privat.',
        steps: [{ title: 'Periksa identitas', body: 'Pastikan nama, email dan status akun sesuai dengan orang yang dimaksud.' },
            { title: 'Simpan perubahan', body: 'Pilih Edit pengguna atau tekan E untuk membuka halaman edit. Draf identitas dipertahankan; kata sandi dan unggahan tidak disimpan dalam riwayat.', permission: 'system.users.update' },
            { title: 'Hapus sementara', body: 'Periksa nama pada konfirmasi. Data tetap tersimpan dan email tetap dicadangkan; akun sendiri dan super-admin aktif terakhir dilindungi.', permission: 'system.users.delete' },
            { title: 'Pulihkan akun', body: 'Pada akun terhapus, pilih Pulihkan dan konfirmasi. Status aktif sebelumnya tetap berlaku; tinjau kembali akses yang diberikan.', permission: 'system.users.restore' }],
        example: 'Kembali ke daftar dengan G → U dan pilih status Terhapus untuk menemukan akun yang hendak dipulihkan.' },
    'Account/Tokens': { title: 'Token API', intro: 'Berikan akses seperlunya pada layanan yang terhubung dengan akun Anda.', image: 'token.png', alt: 'Contoh daftar token API tanpa menampilkan rahasia token.', caption: 'Daftar hanya memuat metadata. Rahasia token tidak pernah menjadi bagian ilustrasi.',
        steps: [{ title: 'Tinjau akses', body: 'Periksa kemampuan, masa berlaku dan waktu penggunaan token. Halaman ini hanya menampilkan token milik Anda.' },
            { title: 'Buat token', body: 'Pilih Buat token atau tekan N. Isi nama yang mudah dikenali, kemampuan minimum dan masa berlaku. Simpan rahasia saat pertama kali ditampilkan.', allOf: ['system.tokens.view', 'system.tokens.create'] },
            { title: 'Cabut akses', body: 'Pilih Cabut token pada integrasi yang tidak digunakan, periksa namanya, lalu konfirmasi. Integrasi tersebut tidak dapat memakai token lagi.', permission: 'system.tokens.revoke' }],
        example: 'Untuk layanan yang hanya membaca identitas, pilih kemampuan Membaca profil sendiri dan masa berlaku sesuai kebutuhan.', note: 'Rahasia hanya ditampilkan sekali. Jangan memasukkannya ke tangkapan layar, percakapan atau dokumen panduan.' },
};

export function workspaceGuide(component: string, permissions: readonly string[]): Guide | null {
    const guide = guides[component];
    if (!guide || component === 'Settings/Index' && !permissions.includes('system.settings.view') || component === 'Access/Roles' && !permissions.includes('system.roles.view') || component === 'Access/Permissions' && !permissions.includes('system.permissions.view') || component.startsWith('Users/') && !permissions.includes('system.users.view') || component === 'Account/Tokens' && !permissions.includes('system.tokens.view')) return null;
    return { ...guide, steps: guide.steps.filter(step => allowsPermissions(permissions, step)) };
}
