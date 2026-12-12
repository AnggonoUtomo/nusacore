import { ArrowUpRight, Search, X } from 'lucide-react';
import { Dialog } from 'radix-ui';
import { useEffect, useId, useRef, useState } from 'react';
import WorkspaceIcon from './WorkspaceIcon';
import { shortcutLabel, type WorkspaceCommand } from '../Support/WorkspaceCommands';


export default function NusaCommandPalette({ open, onOpenChange, commands: registered }: { open: boolean; onOpenChange: (open: boolean) => void; commands: WorkspaceCommand[] }) {
    const [query, setQuery] = useState('');
    const [selected, setSelected] = useState(0);
    const listId = useId();
    const results = useRef<HTMLDivElement>(null);
    const pendingCommand = useRef<string | null>(null);
    useEffect(() => { if (open) { setQuery(''); setSelected(0); pendingCommand.current = null; } }, [open]);
    const commands = registered.filter(item => `${item.label} ${item.group}`.toLocaleLowerCase('id').includes(query.trim().toLocaleLowerCase('id')));
    const activeIndex = Math.min(selected, commands.length - 1);
    useEffect(() => { if (open) results.current?.querySelector('[aria-selected="true"]')?.scrollIntoView({ block: 'nearest' }); }, [open, activeIndex, query]);
    const execute = (index: number) => { const command = commands[index]; if (command) { pendingCommand.current = command.id; onOpenChange(false); } };

    return <Dialog.Root open={open} onOpenChange={value => { onOpenChange(value); if (value) { setQuery(''); setSelected(0); } }}>
        <Dialog.Trigger asChild><button className="command-trigger" aria-label="Buka palet perintah"><Search size={17} /><span>Cari halaman atau perintah…</span><kbd>Ctrl K</kbd></button></Dialog.Trigger>
        <Dialog.Portal><Dialog.Overlay className="workspace-dialog-overlay" /><Dialog.Content className="command-dialog" onCloseAutoFocus={event => {
            const id = pendingCommand.current;
            pendingCommand.current = null;
            if (id) {
                event.preventDefault();
                // Jalankan setelah jebakan fokus palet dilepas; izin diperiksa dari registri terbaru.
                registered.find(command => command.id === id)?.run();
            }
            setQuery(''); setSelected(0);
        }}>
            <Dialog.Title className="sr-only">Palet perintah</Dialog.Title><Dialog.Description className="sr-only">Cari halaman yang tersedia untuk akun Anda atau buka panduan.</Dialog.Description>
            <div className="command-search"><Search size={20} aria-hidden="true" /><input name="command_search" aria-label="Cari perintah" placeholder="Ke mana Anda ingin pergi?" role="combobox" aria-autocomplete="list" aria-expanded="true" aria-controls={listId} aria-activedescendant={commands[activeIndex] ? `${listId}-${commands[activeIndex].id}` : undefined} value={query} onChange={event => { setQuery(event.target.value); setSelected(0); }} onKeyDown={event => {
                if (event.nativeEvent.isComposing) return;
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') { event.preventDefault(); setSelected(commands.length ? (activeIndex + (event.key === 'ArrowDown' ? 1 : -1) + commands.length) % commands.length : 0); }
                if (event.key === 'Enter') { event.preventDefault(); execute(activeIndex); }
            }} /><Dialog.Close asChild><button className="icon-button" aria-label="Tutup palet"><X size={18} /></button></Dialog.Close></div>
            <div ref={results} className="command-results" id={listId} role="listbox" aria-label="Perintah yang tersedia">
                {commands.map(({ id, label, group, icon, shortcut }, index) => <div key={id} id={`${listId}-${id}`} role="option" aria-selected={index === activeIndex} className="command-option" data-command={id} data-active={index === activeIndex} onMouseMove={() => setSelected(index)} onClick={() => execute(index)}><WorkspaceIcon kind={icon} /><div><strong>{label}</strong><span>{group}</span></div>{shortcut ? <kbd>{shortcutLabel(shortcut)}</kbd> : <ArrowUpRight size={16} aria-hidden="true" />}</div>)}
            </div>
            {commands.length === 0 && <p className="command-empty" role="status">Tidak ada perintah yang cocok. Coba nama halaman lain.</p>}
            <footer className="command-footer"><span><kbd>↑</kbd><kbd>↓</kbd> Pilih</span><span><kbd>Enter</kbd> Buka</span><span><kbd>Esc</kbd> Tutup</span></footer>
        </Dialog.Content></Dialog.Portal>
    </Dialog.Root>;
}
