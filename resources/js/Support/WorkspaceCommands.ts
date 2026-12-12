import { allowsPermissions, type PermissionRule } from './Permissions';

export type Shortcut = '/' | '?' | 'n' | 'e' | 'g d' | 'g u' | 'g r' | 'g i' | 'ctrl+s' | 'alt+r';
export type WorkspaceCommand = PermissionRule & {
    id: string; label: string; group: string; icon: string; run: () => void;
    shortcut?: Shortcut; contexts?: readonly string[]; available?: boolean;
};
export const shortcutLabel = (shortcut: Shortcut) => shortcut === 'alt+r' ? 'Alt R' : shortcut === 'ctrl+s' ? 'Ctrl S' : shortcut.startsWith('g ') ? shortcut.toUpperCase().replace(' ', ' → ') : shortcut.toUpperCase();

export function availableCommands(commands: readonly WorkspaceCommand[], actor: { authenticated: boolean; permissions: readonly string[]; context: string }): WorkspaceCommand[] {
    const identifiers = new Set<string>();
    const shortcuts = new Set<string>();
    return commands.filter(command => actor.authenticated && command.available !== false
        && (!command.contexts || command.contexts.includes(actor.context)) && allowsPermissions(actor.permissions, command))
        .map(command => {
            if (identifiers.has(command.id)) throw new Error('Pengenal perintah ruang kerja harus unik.');
            identifiers.add(command.id);
            // Perintah tetap tersedia bila pintasannya dipakai perintah yang didaftarkan lebih dahulu.
            const shortcut = command.shortcut && !shortcuts.has(command.shortcut) ? command.shortcut : undefined;
            if (shortcut) shortcuts.add(shortcut);
            return { ...command, shortcut };
        });
}

export type ShortcutEvent = { key: string; ctrlKey?: boolean; metaKey?: boolean; altKey?: boolean; shiftKey?: boolean; repeat?: boolean; isComposing?: boolean; defaultPrevented?: boolean };
export class WorkspaceShortcutSequence {
    private startedAt: number | null = null;
    reset() { this.startedAt = null; }
    resolve(event: ShortcutEvent, commands: readonly WorkspaceCommand[], blocked: boolean, now: number): string | null {
        if (blocked || event.defaultPrevented || event.isComposing || event.repeat) { this.reset(); return null; }
        const key = event.key.toLowerCase();
        if (event.altKey) { this.reset(); return key === 'r' && !event.ctrlKey && !event.metaKey && !event.shiftKey ? commands.find(command => command.shortcut === 'alt+r')?.id ?? null : null; }
        if (event.ctrlKey || event.metaKey) { this.reset(); return !event.shiftKey ? key === 'k' ? 'palette' : key === 's' ? commands.find(command => command.shortcut === 'ctrl+s')?.id ?? null : null : null; }
        if (event.shiftKey && event.key !== '?') { this.reset(); return null; }
        const continuation = this.startedAt !== null && now - this.startedAt <= 900;
        this.reset();
        const sequence = continuation ? `g ${key}` : key;
        const command = commands.find(command => command.shortcut === sequence);
        if (command) return command.id;
        if (key === 'g' && commands.some(command => command.shortcut?.startsWith('g '))) this.startedAt = now;
        return null;
    }
}
