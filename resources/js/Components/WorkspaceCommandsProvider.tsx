import { router, usePage } from '@inertiajs/react';
import { createContext, useCallback, useContext, useEffect, useRef, useState, type ReactNode } from 'react';
import { useRoute } from 'ziggy-js';
import { availableCommands, WorkspaceShortcutSequence, type WorkspaceCommand } from '../Support/WorkspaceCommands';
import type { FoundationPageProps } from '../Types';

type State = { commands: WorkspaceCommand[]; paletteOpen: boolean; guideOpen: boolean; setPaletteOpen: (open: boolean) => void; setGuideOpen: (open: boolean) => void };
const WorkspaceContext = createContext<State | null>(null);
export const useWorkspaceCommands = () => useContext(WorkspaceContext);

export default function WorkspaceCommandsProvider({ children, commands: contextual = [] }: { children: ReactNode; commands?: WorkspaceCommand[] }) {
    const page = usePage<FoundationPageProps>();
    const { auth, ui, ziggy } = page.props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [paletteOpen, setPaletteOpen] = useState(false);
    const [guideOpen, setGuideOpen] = useState(false);
    const openGuide = useCallback(() => setGuideOpen(true), []);
    const commands = availableCommands([
        ...ui.navigation.map(item => ({ id: item.route, label: item.label, group: item.group, icon: item.icon, permission: item.permission,
            shortcut: item.route === 'dashboard' ? 'g d' as const : item.route === 'roles.index' ? 'g r' as const : item.route === 'permissions.index' ? 'g i' as const : item.route === 'users.index' ? 'g u' as const : undefined, run: () => router.visit(route(item.route)) })),
        ...contextual,
        { id: 'workspace.guide', label: 'Panduan halaman ini', group: 'Bantuan', icon: 'guide', shortcut: '?' as const, run: openGuide },
    ], { authenticated: !!auth.user, permissions: auth.permissions, context: page.component });
    const current = useRef(commands);
    current.current = commands;
    const sequence = useRef(new WorkspaceShortcutSequence());
    useEffect(() => { sequence.current.reset(); }, [page.component, auth.permissions]);
    useEffect(() => {
        const reset = () => sequence.current.reset();
        const handleKey = (event: KeyboardEvent) => {
            const target = event.target;
            const editing = target instanceof HTMLElement && !!target.closest('input,textarea,select,[role="textbox"],[role="combobox"],[contenteditable]:not([contenteditable="false"])');
            const overlay = !!document.querySelector('[role="dialog"],[role="alertdialog"],[role="menu"],[data-radix-popper-content-wrapper]');
            const id = sequence.current.resolve(event, current.current, (editing && !((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's')) || overlay, Date.now());
            if (id === 'palette') { event.preventDefault(); setPaletteOpen(true); }
            else if (id) { event.preventDefault(); current.current.find(command => command.id === id)?.run(); }
            else if (!editing && !overlay && !event.defaultPrevented && !event.ctrlKey && !event.metaKey && !event.altKey && !event.isComposing && !event.repeat && event.key === '/') {
                event.preventDefault(); setPaletteOpen(true);
            }
        };
        document.addEventListener('keydown', handleKey);
        document.addEventListener('focusin', reset);
        window.addEventListener('blur', reset);
        return () => { document.removeEventListener('keydown', handleKey); document.removeEventListener('focusin', reset); window.removeEventListener('blur', reset); };
    }, []);
    return <WorkspaceContext.Provider value={{ commands, paletteOpen, guideOpen, setPaletteOpen, setGuideOpen }}>{children}</WorkspaceContext.Provider>;
}
