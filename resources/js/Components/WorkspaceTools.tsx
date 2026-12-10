import NusaCommandPalette from './NusaCommandPalette';
import NusaUserGuide from './NusaUserGuide';
import { useWorkspaceCommands } from './WorkspaceCommandsProvider';

export default function WorkspaceTools({ title }: { title: string }) {
    const state = useWorkspaceCommands();
    if (!state) return null;
    const { commands, paletteOpen, setPaletteOpen, guideOpen, setGuideOpen } = state;
    return <><NusaCommandPalette commands={commands} open={paletteOpen} onOpenChange={setPaletteOpen} /><NusaUserGuide title={title} open={guideOpen} onOpenChange={setGuideOpen} /></>;
}
