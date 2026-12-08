import type { Config } from 'ziggy-js';

export interface FoundationPageProps {
    appName: string;
    ziggy: Config & { location: string };
    [key: string]: unknown;
}
