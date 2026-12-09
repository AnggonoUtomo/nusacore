import { CircleAlert, FileSearch, Inbox, ShieldX } from 'lucide-react';
import { useId, type ReactNode } from 'react';

const variants = {
    empty: { icon: Inbox, title: 'Belum ada data', description: 'Data yang tersedia akan ditampilkan di sini.' },
    search: { icon: FileSearch, title: 'Tidak ada hasil', description: 'Coba kata kunci atau penyaring lain.' },
    forbidden: { icon: ShieldX, title: 'Akses belum tersedia', description: 'Hubungi administrator bila Anda memerlukan akses.' },
    error: { icon: CircleAlert, title: 'Data belum dapat dimuat', description: 'Coba kembali beberapa saat lagi.' },
};

export default function NusaEmptyState({ variant = 'empty', title, description, action }: { variant?: keyof typeof variants; title?: string; description?: string; action?: ReactNode }) {
    const preset = variants[variant], Icon = preset.icon, headingId = useId();
    return <section className="nusa-empty-state" data-variant={variant} aria-labelledby={headingId}>
        <span className="empty-state-symbol" aria-hidden="true"><Icon size={25} /></span>
        <h3 id={headingId}>{title ?? preset.title}</h3><p>{description ?? preset.description}</p>{action && <div className="empty-state-action">{action}</div>}
    </section>;
}
