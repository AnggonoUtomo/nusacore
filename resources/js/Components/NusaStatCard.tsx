import type { ReactNode } from 'react';

type Props = { title: string; value?: string | number; description: string; icon?: ReactNode; state?: 'ready' | 'loading' | 'empty' | 'error'; trend?: { label: string; direction: 'up' | 'down' | 'neutral' }; onRetry?: () => void };

export default function NusaStatCard({ title, value, description, icon, state = 'ready', trend, onRetry }: Props) {
    const unavailable = state === 'empty' || state === 'ready' && value === undefined;
    return <section className="shell-stat nusa-stat-card" aria-label={title} aria-busy={state === 'loading'}>
        <div><span>{title}</span><span className="stat-icon" aria-hidden="true">{icon}</span></div>
        {state === 'loading' ? <p className="stat-placeholder" role="status">Memuat…</p> : state === 'error' ? <><p className="stat-unavailable" role="status">Belum dapat dimuat</p>{onRetry && <button className="text-button" onClick={onRetry}>Coba lagi</button>}</> : unavailable ? <p className="stat-unavailable">Belum tersedia</p> : <strong className={typeof value === 'string' ? 'stat-word' : undefined}>{value}</strong>}
        <p>{description}</p>{state === 'ready' && !unavailable && trend && <p className="stat-trend" data-direction={trend.direction}>{trend.direction === 'up' ? '↑' : trend.direction === 'down' ? '↓' : '→'} {trend.label}</p>}
    </section>;
}
