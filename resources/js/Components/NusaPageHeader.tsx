import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

const defaultShortcuts = [{ keys: 'Ctrl K', label: 'Palet perintah' }, { keys: '/', label: 'Cari' }, { keys: '?', label: 'Panduan' }];
type Props = { title: string; description: string; eyebrow?: string; actions?: ReactNode; breadcrumbs?: { label: string; href?: string }[]; shortcuts?: { keys: string; label: string }[] };

export default function NusaPageHeader({ title, description, eyebrow, actions, breadcrumbs, shortcuts = defaultShortcuts }: Props) {
    return <>{breadcrumbs && <nav className="page-breadcrumbs" aria-label="Jejak halaman"><ol>{breadcrumbs.map((item, index) => <li key={index}>{item.href ? <Link href={item.href}>{item.label}</Link> : <span aria-current={index === breadcrumbs.length - 1 ? 'page' : undefined}>{item.label}</span>}</li>)}</ol></nav>}
        <div className="nusa-page-header"><div>{eyebrow && <p className="page-eyebrow">{eyebrow}</p>}<h1>{title}</h1><p>{description}</p></div>{actions && <div className="page-actions">{actions}</div>}</div>{shortcuts.length > 0 && <div className="workspace-shortcuts" aria-label="Pintasan ruang kerja"><span>Pintasan</span>{shortcuts.map(shortcut => <span key={shortcut.keys}><kbd>{shortcut.keys}</kbd> {shortcut.label}</span>)}</div>}</>;
}
