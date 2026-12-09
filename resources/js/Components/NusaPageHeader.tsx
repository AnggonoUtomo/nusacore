import type { ReactNode } from 'react';

export default function NusaPageHeader({ title, description, eyebrow, actions }: { title: string; description: string; eyebrow?: string; actions?: ReactNode }) {
    return <><div className="nusa-page-header"><div>{eyebrow && <p className="page-eyebrow">{eyebrow}</p>}<h1>{title}</h1><p>{description}</p></div>{actions && <div className="page-actions">{actions}</div>}</div><div className="workspace-shortcuts" aria-label="Pintasan ruang kerja"><span>Pintasan</span><span><kbd>Ctrl K</kbd> Palet perintah</span><span><kbd>/</kbd> Cari</span><span><kbd>?</kbd> Panduan</span></div></>;
}
