import type { Config } from 'ziggy-js';

export type UiPreferences = { theme: 'light' | 'dark'; accent: string; sidebar_collapsed: boolean };
export type WorkspaceNotification = { id: string; title: string; message: string; category: 'info' | 'success' | 'warning'; created_at: string; read_at: string | null };
export interface ShellUiState {
    preferences: UiPreferences;
    accents: Record<string, string>;
    navigation: { route: string; label: string; icon: string; group: string; permission?: string }[];
    notifications: { unread_count: number; recent: WorkspaceNotification[] };
}

export interface FoundationPageProps {
    impersonation?: { id: string; original_name: string; target_name: string; expires_at: string; server_now: string; mode: 'read_only' | 'controlled_write' } | null;
    appName: string;
    auth: { user: { id: string; name: string; email: string; avatar_url?: string | null } | null; canManageTokens: boolean; permissions: string[] };
    ziggy: Config & { location: string };
    ui: ShellUiState;
    [key: string]: unknown;
}
