import type { ReactNode } from 'react';

export default function NusaStatusBadge({ children, tone = 'neutral' }: { children: ReactNode; tone?: 'success' | 'warning' | 'danger' | 'neutral' | 'info' }) {
    return <span className="nusa-status-badge" data-tone={tone}><span aria-hidden="true" />{children}</span>;
}
