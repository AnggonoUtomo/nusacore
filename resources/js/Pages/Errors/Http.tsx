import { Head, Link } from '@inertiajs/react';

const messages: Record<number, [string, string]> = {
    403: ['Akses tidak diizinkan', 'Akun Anda belum memiliki izin untuk membuka halaman ini.'],
    404: ['Halaman tidak ditemukan', 'Periksa kembali alamat tujuan Anda.'],
    419: ['Sesi telah berakhir', 'Muat ulang halaman sebelum mengirim formulir kembali.'],
    429: ['Tunggu sebentar', 'Terlalu banyak permintaan. Coba kembali setelah satu menit.'],
    500: ['Permintaan belum dapat diproses', 'Silakan coba kembali atau hubungi administrator.'],
};

export default function HttpError({ status, homeUrl }: { status: number; homeUrl: string }) {
    const [title, description] = messages[status] ?? messages[500];
    return <div className="identity-shell"><Head title={title} /><header className="identity-header"><Link className="brand" href={homeUrl}><span className="brand-mark" aria-hidden="true">N</span>NusaCore</Link></header><main className="identity-main"><section className="page-heading"><p className="eyebrow">{status}</p><h1>{title}</h1><p className="intro">{description}</p></section><Link className="primary-button" href={homeUrl}>Kembali ke beranda</Link></main></div>;
}
