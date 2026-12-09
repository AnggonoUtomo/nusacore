import { BookOpen, Keyboard, X } from 'lucide-react';
import { Dialog } from 'radix-ui';
import { useEffect, useState } from 'react';
import { createPortal } from 'react-dom';

const guides: Record<string, { intro: string; steps: string[]; example: string }> = {
    Beranda: { intro: 'Kenali ringkasan akun dan buka halaman yang Anda perlukan.', steps: ['Kartu ringkasan menampilkan status akun, token yang diizinkan, dan notifikasi belum dibaca.', 'Pilih halaman melalui bilah samping atau cari melalui palet perintah.', 'Gunakan tombol tema atau menu warna aksen di bilah atas. Pilihan tersimpan pada akun Anda.'], example: 'Untuk membaca pembaruan, pilih Notifikasi pada bilah samping atau ketik “notifikasi” di palet perintah.' },
    'Profil saya': { intro: 'Periksa identitas dan informasi akun Anda.', steps: ['Periksa nama, alamat surel, status, dan peran akun.', 'Avatar menampilkan inisial nama ketika belum tersedia foto.', 'Jika identitas perlu diperbarui, hubungi administrator organisasi. Halaman ini hanya menampilkan informasi.'], example: 'Nama Raka Pratama ditampilkan dengan inisial RP. Peran menjelaskan akses yang diberikan pada akun.' },
    Notifikasi: { intro: 'Baca pembaruan yang ditujukan kepada akun Anda.', steps: ['Tanda pada ikon lonceng menunjukkan adanya notifikasi belum dibaca.', 'Pilih Tandai dibaca pada pesan atau tandai semua ketika selesai membaca.', 'Gunakan navigasi halaman untuk melihat pesan lain. Pesan milik akun lain tidak ditampilkan.'], example: 'Sesudah pemberitahuan dibaca, jumlah notifikasi baru pada bilah atas dan beranda ikut diperbarui.' },
    'Token API': { intro: 'Kelola akses aplikasi eksternal yang menggunakan akun Anda.', steps: ['Isi nama yang menjelaskan penggunaan token, pilih kemampuan dan masa berlaku yang dibutuhkan.', 'Salin rahasia token saat pertama kali ditampilkan dan simpan di tempat aman; rahasia tidak ditampilkan kembali.', 'Cabut token yang tidak digunakan. Periksa nama token sebelum menyetujui pencabutan.'], example: 'Gunakan nama “Laporan bulanan” untuk integrasi pembacaan identitas. Pilih kemampuan minimum dan masa berlaku sesuai kebutuhan.' },
};

export default function NusaUserGuide({ title, open, onOpenChange }: { title: string; open: boolean; onOpenChange: (open: boolean) => void }) {
    const guide = guides[title] ?? guides.Beranda;
    const [mounted, setMounted] = useState(false);
    useEffect(() => setMounted(true), []);
    return <Dialog.Root open={open} onOpenChange={onOpenChange}>{mounted && createPortal(<Dialog.Trigger asChild><button className="user-guide-trigger" aria-label={`Buka panduan ${title}`}><span aria-hidden="true">?</span></button></Dialog.Trigger>, document.body)}
        <Dialog.Portal><Dialog.Overlay className="workspace-dialog-overlay" /><Dialog.Content className="user-guide-panel">
            <header className="guide-heading"><span className="guide-symbol"><BookOpen size={22} /></span><div><p>PANDUAN RUANG KERJA</p><Dialog.Title>{title}</Dialog.Title></div><Dialog.Close asChild><button className="icon-button" aria-label="Tutup panduan"><X size={20} /></button></Dialog.Close></header>
            <div className="guide-body"><Dialog.Description>{guide.intro}</Dialog.Description><figure><img src="/guides/tampilan.png" alt="Sebelas pilihan aksen pada menu tampilan NusaCore." width="260" height="644" loading="lazy" /><figcaption>Pilih warna aksen melalui menu tampilan di bilah atas.</figcaption></figure>
                <h3>Langkah penggunaan</h3><ol>{guide.steps.map(step => <li key={step}>{step}</li>)}</ol><aside className="guide-example"><strong>Contoh penggunaan</strong><p>{guide.example}</p></aside>
                <h3><Keyboard size={17} />Pintasan papan ketik</h3><dl className="guide-shortcuts"><div><dt><kbd>Ctrl K</kbd></dt><dd>Buka palet perintah</dd></div><div><dt><kbd>/</kbd></dt><dd>Cari halaman atau perintah</dd></div><div><dt><kbd>?</kbd></dt><dd>Buka panduan halaman ini</dd></div><div><dt><kbd>Esc</kbd></dt><dd>Tutup panel atau menu</dd></div></dl><p className="guide-footnote">Pintasan pencarian dan panduan tidak dijalankan saat Anda sedang mengetik pada kolom masukan.</p>
            </div>
        </Dialog.Content></Dialog.Portal>
    </Dialog.Root>;
}
