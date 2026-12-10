import { allowsPermissions, type PermissionRule } from './Permissions';

type Step = PermissionRule & { title: string; body: string };
type Guide = { title: string; intro: string; image: string; alt: string; caption: string; steps: Step[]; example: string; note?: string };
const guides: Record<string, Guide> = {
    Dashboard: { title: 'Beranda', intro: 'Temukan halaman yang Anda perlukan dan ikuti aktivitas akun.', image: 'beranda.png', alt: 'Contoh dasbor dengan ringkasan akun dan panel aktivitas.', caption: 'Ringkasan dan aktivitas ditampilkan sesuai hak akun.',
        steps: [{ title: 'Kenali ringkasan', body: 'Kartu menampilkan status akun dan notifikasi belum dibaca. Ringkasan token hanya muncul bila Anda berhak melihatnya.' },
            { title: 'Buka ruang kerja', body: 'Gunakan bilah samping atau palet Ctrl+K untuk mencari halaman yang tersedia.' },
            { title: 'Tinjau aktivitas', body: 'Panel aktivitas menampilkan paling banyak sepuluh kejadian terbaru. Buka Lihat perubahan untuk rincian aman; tombol muat ulang mengambil keadaan terbaru.', permission: 'system.audit.view' },
            { title: 'Sesuaikan tampilan', body: 'Pilih tema terang/gelap atau aksen pada bilah atas. Perubahan langsung diterapkan dan tersimpan untuk akun Anda.' }],
        example: 'Buka palet, ketik “notifikasi”, lalu tekan Enter untuk membaca pembaruan akun.', note: 'Aktor asli adalah pengguna yang memulai tindakan. Aktor efektif adalah akun yang digunakan saat tindakan dilakukan; keduanya sama pada penggunaan biasa.' },
    'Account/Profile': { title: 'Profil saya', intro: 'Periksa identitas dan informasi akses akun tanpa mengubah data.', image: 'profil.png', alt: 'Contoh halaman profil dengan identitas dan informasi akun.', caption: 'Informasi profil dan peran ditampilkan untuk akun yang sedang masuk.',
        steps: [{ title: 'Periksa identitas', body: 'Nama, surel, status akun dan inisial avatar membantu Anda memastikan akun yang digunakan.' },
            { title: 'Kenali informasi akses', body: 'Peran menjelaskan kelompok akses akun. Waktu bergabung dan masuk terakhir ditampilkan dalam WIB.' },
            { title: 'Ajukan perubahan', body: 'Hubungi administrator bila identitas atau hak akses perlu diperbarui. Halaman ini saat ini hanya untuk membaca informasi.' }],
        example: 'Jika nama akun tidak sesuai, catat bagian yang perlu diperbarui dan hubungi administrator organisasi.' },
    'Account/Notifications': { title: 'Notifikasi', intro: 'Cari dan kelola pembaruan yang ditujukan untuk akun Anda.', image: 'notifikasi.png', alt: 'Contoh tabel notifikasi beserta pencarian, penyaring dan paginasi.', caption: 'Pencarian, penyaring dan kolom bekerja pada data milik akun.',
        steps: [{ title: 'Cari dan saring', body: 'Tekan / untuk memfokuskan pencarian. Ikuti ambang karakter di bawah kolom. Gunakan penyaring status/kategori dan ukuran halaman untuk mempersempit hasil.' },
            { title: 'Atur tampilan pribadi', body: 'Pilih kolom yang perlu terlihat, lalu Simpan tampilan. Nama dan pilihan bawaan hanya berlaku untuk akun Anda.' },
            { title: 'Tandai pesan dibaca', body: 'Gunakan tombol pada baris pesan, atau Tandai semua dibaca untuk pembaruan yang sudah Anda tinjau.' },
            { title: 'Proses pilihan', body: 'Centang baris yang diperlukan dan pilih Tandai dibaca. Jika sebagian gagal, pilihan gagal tetap tersedia untuk ditinjau.', permission: 'system.notifications.bulk_read' },
            { title: 'Unduh CSV', body: 'Pilih Ekspor lalu CSV untuk kolom yang terlihat. Ekspor besar disiapkan di latar belakang; tautan unduh muncul ketika siap.', permission: 'system.notifications.export' }],
        example: 'Cari “panduan”, saring status Belum dibaca, lalu baca pesan yang ditemukan. Hapus penyaring untuk kembali melihat semua pesan.' },
    'Account/Tokens': { title: 'Token API', intro: 'Berikan akses seperlunya pada layanan yang terhubung dengan akun Anda.', image: 'token.png', alt: 'Contoh daftar token API tanpa menampilkan rahasia token.', caption: 'Daftar hanya memuat metadata. Rahasia token tidak pernah menjadi bagian ilustrasi.',
        steps: [{ title: 'Tinjau akses', body: 'Periksa kemampuan, masa berlaku dan waktu penggunaan token. Halaman ini hanya menampilkan token milik Anda.' },
            { title: 'Buat token', body: 'Pilih Buat token atau tekan N. Isi nama yang mudah dikenali, kemampuan minimum dan masa berlaku. Simpan rahasia saat pertama kali ditampilkan.', allOf: ['system.tokens.view', 'system.tokens.create'] },
            { title: 'Cabut akses', body: 'Pilih Cabut token pada integrasi yang tidak digunakan, periksa namanya, lalu konfirmasi. Integrasi tersebut tidak dapat memakai token lagi.', permission: 'system.tokens.revoke' }],
        example: 'Untuk layanan yang hanya membaca identitas, pilih kemampuan Membaca profil sendiri dan masa berlaku sesuai kebutuhan.', note: 'Rahasia hanya ditampilkan sekali. Jangan memasukkannya ke tangkapan layar, percakapan atau dokumen panduan.' },
};

export function workspaceGuide(component: string, permissions: readonly string[]): Guide | null {
    const guide = guides[component];
    if (!guide || component === 'Account/Tokens' && !permissions.includes('system.tokens.view')) return null;
    return { ...guide, steps: guide.steps.filter(step => allowsPermissions(permissions, step)) };
}
