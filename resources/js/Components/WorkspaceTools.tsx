import NusaCommandPalette from './NusaCommandPalette';
import NusaUserGuide from './NusaUserGuide';
import { useWorkspaceCommands } from './WorkspaceCommandsProvider';
import { usePage } from '@inertiajs/react';
import type { FoundationPageProps } from '../Types';

export default function WorkspaceTools({ title }: { title: string }) {
    const state = useWorkspaceCommands();
    const page = usePage<FoundationPageProps>();
    if (!state) return null;
    const { commands, paletteOpen, setPaletteOpen, guideOpen, setGuideOpen } = state;
    return <><NusaCommandPalette commands={commands} open={paletteOpen} onOpenChange={setPaletteOpen} /><NusaUserGuide title={title} component={page.component} permissions={page.props.auth.permissions} commands={commands} open={guideOpen} onOpenChange={setGuideOpen} /></>;
}
