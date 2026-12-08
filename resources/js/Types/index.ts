import type { Config } from 'ziggy-js';

export interface FoundationPageProps {
    appName: string;
    auth: { user: { id: string; name: string; email: string } | null; canManageTokens: boolean };
    ziggy: Config & { location: string };
    [key: string]: unknown;
}
