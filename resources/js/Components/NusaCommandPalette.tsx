import { router, usePage } from '@inertiajs/react';
import { ArrowUpRight, Bell, BookOpen, Home, KeyRound, Search, UserRound, X } from 'lucide-react';
import { Dialog } from 'radix-ui';
import { useState } from 'react';
import { useRoute } from 'ziggy-js';
import type { FoundationPageProps } from '../Types';

const icons = { home: Home, user: UserRound, bell: Bell, key: KeyRound };

export default function NusaCommandPalette({ open, onOpenChange, onGuide }: { open: boolean; onOpenChange: (open: boolean) => void; onGuide: () => void }) {
    const { ui, ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [query, setQuery] = useState('');
    const [selected, setSelected] = useState(0);
    const commands = [
        ...ui.navigation.map(item => ({ id: item.route, label: item.label, group: item.group, Icon: icons[item.icon as keyof typeof icons] ?? Home, run: () => router.visit(route(item.route)) })),
        { id: 'guide', label: 'Panduan halaman ini', group: 'Bantuan', Icon: BookOpen, run: onGuide },
    ].filter(item => `${item.label} ${item.group}`.toLocaleLowerCase('id').includes(query.trim().toLocaleLowerCase('id')));
    const activeIndex = Math.min(selected, commands.length - 1);
    const execute = (index: number) => { const command = commands[index]; if (command) { onOpenChange(false); command.run(); } };

    return <Dialog.Root open={open} onOpenChange={value => { onOpenChange(value); if (value) { setQuery(''); setSelected(0); } }}>
        <Dialog.Trigger asChild><button className="command-trigger" aria-label="Buka palet perintah"><Search size={17} /><span>Cari halaman atau perintah…</span><kbd>Ctrl K</kbd></button></Dialog.Trigger>
        <Dialog.Portal><Dialog.Overlay className="workspace-dialog-overlay" /><Dialog.Content className="command-dialog" onCloseAutoFocus={() => { setQuery(''); setSelected(0); }}>
            <Dialog.Title className="sr-only">Palet perintah</Dialog.Title><Dialog.Description className="sr-only">Cari halaman yang tersedia untuk akun Anda atau buka panduan.</Dialog.Description>
            <div className="command-search"><Search size={20} aria-hidden="true" /><input aria-label="Cari perintah" placeholder="Ke mana Anda ingin pergi?" role="combobox" aria-autocomplete="list" aria-expanded="true" aria-controls="workspace-commands" aria-activedescendant={commands[activeIndex] ? `command-${commands[activeIndex].id}` : undefined} value={query} onChange={event => { setQuery(event.target.value); setSelected(0); }} onKeyDown={event => {
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') { event.preventDefault(); setSelected(commands.length ? (activeIndex + (event.key === 'ArrowDown' ? 1 : -1) + commands.length) % commands.length : 0); }
                if (event.key === 'Enter') { event.preventDefault(); execute(activeIndex); }
            }} /><Dialog.Close asChild><button className="icon-button" aria-label="Tutup palet"><X size={18} /></button></Dialog.Close></div>
            <div className="command-results" id="workspace-commands" role="listbox" aria-label="Perintah yang tersedia">
                {commands.map(({ id, label, group, Icon }, index) => <div key={id} id={`command-${id}`} role="option" aria-selected={index === activeIndex} className="command-option" data-command={id} data-active={index === activeIndex} onMouseMove={() => setSelected(index)} onClick={() => execute(index)}><span className="command-icon" data-kind={id}><Icon size={19} /></span><div><strong>{label}</strong><span>{group}</span></div><ArrowUpRight size={16} aria-hidden="true" /></div>)}
            </div>
            {commands.length === 0 && <p className="command-empty" role="status">Tidak ada perintah yang cocok. Coba nama halaman lain.</p>}
            <footer className="command-footer"><span><kbd>↑</kbd><kbd>↓</kbd> Pilih</span><span><kbd>Enter</kbd> Buka</span><span><kbd>Esc</kbd> Tutup</span></footer>
        </Dialog.Content></Dialog.Portal>
    </Dialog.Root>;
}
