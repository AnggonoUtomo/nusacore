import { useEffect, useState } from 'react';
import NusaCommandPalette from './NusaCommandPalette';
import NusaUserGuide from './NusaUserGuide';

export default function WorkspaceTools({ title }: { title: string }) {
    const [paletteOpen, setPaletteOpen] = useState(false);
    const [guideOpen, setGuideOpen] = useState(false);
    useEffect(() => {
        const handleKey = (event: KeyboardEvent) => {
            const target = event.target;
            if (event.defaultPrevented || event.isComposing || event.altKey || target instanceof HTMLElement && (target.isContentEditable || target.closest('input,textarea,select,[role="textbox"]'))) return;
            if (document.querySelector('[role="dialog"],[role="alertdialog"],[role="menu"],[data-radix-popper-content-wrapper]')) return;
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k' || !event.ctrlKey && !event.metaKey && event.key === '/') { event.preventDefault(); setPaletteOpen(true); }
            if (!event.ctrlKey && !event.metaKey && event.key === '?') { event.preventDefault(); setGuideOpen(true); }
        };
        document.addEventListener('keydown', handleKey);
        return () => document.removeEventListener('keydown', handleKey);
    }, []);
    return <><NusaCommandPalette open={paletteOpen} onOpenChange={setPaletteOpen} onGuide={() => setGuideOpen(true)} /><NusaUserGuide title={title} open={guideOpen} onOpenChange={setGuideOpen} /></>;
}
