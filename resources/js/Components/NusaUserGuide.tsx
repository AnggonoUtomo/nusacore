import { BookOpen, ImageOff, Keyboard, X } from 'lucide-react';
import { Dialog } from 'radix-ui';
import { useEffect, useState } from 'react';
import { createPortal } from 'react-dom';
import { workspaceGuide } from '../Support/WorkspaceGuides';
import { shortcutLabel, type WorkspaceCommand } from '../Support/WorkspaceCommands';
import NusaEmptyState from './NusaEmptyState';

function GuideImage({ image, alt, caption }: { image: string; alt: string; caption: string }) {
    const [failed, setFailed] = useState(false);
    return <figure className="guide-screenshot">{failed ? <div className="guide-image-error" role="status"><ImageOff size={24} aria-hidden="true" /><p>Ilustrasi belum dapat dimuat. Langkah penggunaan tetap tersedia.</p><button type="button" className="text-button" onClick={() => setFailed(false)}>Coba muat gambar</button></div> : <img src={`/guides/${image}`} alt={alt} width="1100" height="520" loading="lazy" onError={() => setFailed(true)} />}<figcaption>{caption} Ilustrasi memakai akun demo; tampilan Anda menyesuaikan hak akses.</figcaption></figure>;
}

export default function NusaUserGuide({ title, component, permissions, commands, open, onOpenChange }: {
    title: string; component: string; permissions: readonly string[]; commands: WorkspaceCommand[]; open: boolean; onOpenChange: (open: boolean) => void;
}) {
    const guide = workspaceGuide(component, permissions);
    const [mounted, setMounted] = useState(false);
    useEffect(() => setMounted(true), []);
    const shortcuts = [{ keys: 'Ctrl K', label: 'Buka palet perintah' }, ...commands.filter(command => command.shortcut).map(command => ({ keys: shortcutLabel(command.shortcut!), label: command.label })),
        ...(!commands.some(command => command.shortcut === '/') ? [{ keys: '/', label: 'Cari halaman atau perintah' }] : []), { keys: 'Esc', label: 'Tutup panel atau menu' }];
    return <Dialog.Root open={open} onOpenChange={onOpenChange}>{mounted && createPortal(<Dialog.Trigger asChild><button className="user-guide-trigger" aria-label={`Buka panduan ${title}`}><span aria-hidden="true">?</span></button></Dialog.Trigger>, document.body)}
        <Dialog.Portal><Dialog.Overlay className="workspace-dialog-overlay" /><Dialog.Content className="user-guide-panel">
            <header className="guide-heading"><span className="guide-symbol"><BookOpen size={22} /></span><div><p>PANDUAN RUANG KERJA</p><Dialog.Title>{guide?.title ?? title}</Dialog.Title></div><Dialog.Close asChild><button className="icon-button" aria-label="Tutup panduan"><X size={20} /></button></Dialog.Close></header>
            <div className="guide-body"><Dialog.Description>{guide?.intro ?? 'Panduan untuk halaman ini belum tersedia bagi akun Anda.'}</Dialog.Description>
                {guide ? <><GuideImage key={guide.image} image={guide.image} alt={guide.alt} caption={guide.caption} />
                    <h3>Langkah penggunaan</h3><ol className="guide-steps">{guide.steps.map(step => <li key={step.title}><strong>{step.title}</strong><p>{step.body}</p></li>)}</ol>
                    <aside className="guide-example"><strong>Contoh penggunaan</strong><p>{guide.example}</p></aside>{guide.note && <p className="guide-note">{guide.note}</p>}
                </> : <NusaEmptyState variant="forbidden" title="Panduan belum tersedia" description="Buka halaman yang dapat Anda akses melalui bilah samping atau palet perintah." />}
                <h3><Keyboard size={17} aria-hidden="true" />Pintasan papan ketik</h3><dl className="guide-shortcuts">{shortcuts.map(shortcut => <div key={shortcut.keys}><dt><kbd>{shortcut.keys}</kbd></dt><dd>{shortcut.label}</dd></div>)}</dl>
                <p className="guide-footnote">Pintasan huruf dijalankan di luar kolom masukan/editor dan dialog/menu. Ctrl+S dapat dipakai saat mengisi formulir bila perintah simpan tersedia. G → D ditekan berurutan dalam 900 ms. Ctrl+N dan Ctrl+E tetap milik peramban.</p>
            </div>
        </Dialog.Content></Dialog.Portal>
    </Dialog.Root>;
}
