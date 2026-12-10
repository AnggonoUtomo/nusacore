import { Activity, RefreshCw } from 'lucide-react';
import NusaEmptyState from './NusaEmptyState';
import NusaStatusBadge from './NusaStatusBadge';
import type { ActivityPayload } from '../Types/activity';

const dateLabel = (value: string) => new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Jakarta' }).format(new Date(value));

export default function NusaActivityTimeline({ activity, loading = false, error = '', onRetry }: { activity: ActivityPayload; loading?: boolean; error?: string; onRetry?: () => void }) {
    return <section className="shell-card activity-timeline" aria-label="Aktivitas akun" aria-busy={loading}>
        <header className="activity-heading"><div><h2><Activity size={19} aria-hidden="true" />Aktivitas akun</h2><p>Kejadian terbaru yang melibatkan akun Anda. Waktu dalam WIB.</p></div>{activity.state !== 'forbidden' && onRetry && <button type="button" data-activity-reload className="icon-button" aria-label="Muat ulang aktivitas" disabled={loading} onClick={onRetry}><RefreshCw size={17} /></button>}</header>
        {activity.state === 'forbidden' ? <NusaEmptyState variant="forbidden" description="Riwayat aktivitas memerlukan izin melihat audit. Hubungi administrator bila memerlukan akses." /> : <>
            <div role="status" className="activity-load-status">{loading ? 'Memuat aktivitas…' : ''}</div>
            {error && <div className="activity-error" role="alert"><p>{error}</p>{onRetry && <button type="button" className="text-button" disabled={loading} onClick={onRetry}>Coba lagi</button>}</div>}
            {activity.data.length === 0 ? !loading && !error && <NusaEmptyState title="Belum ada aktivitas" description="Kejadian yang tersedia akan muncul setelah Anda memakai fitur akun. Tidak ada aktivitas contoh yang ditambahkan." /> : <ol className="activity-list">{activity.data.map(entry => <li key={entry.id}>
                <span className="activity-dot" aria-hidden="true" /><article><div className="activity-event-heading"><h3>{entry.title}</h3><NusaStatusBadge tone="neutral">{entry.source}</NusaStatusBadge></div>
                    <time dateTime={entry.occurred_at}>{dateLabel(entry.occurred_at)}</time>
                    <dl className="activity-actors"><div><dt>Aktor asli</dt><dd>{entry.original_actor.name}{entry.original_actor.self && <span> (Anda)</span>}</dd></div><div><dt>Aktor efektif</dt><dd>{entry.effective_actor.name}{entry.effective_actor.self && <span> (Anda)</span>}</dd></div></dl>
                    {entry.impersonation && <p className="activity-context"><NusaStatusBadge tone="warning">Impersonasi tercatat</NusaStatusBadge><span>Kejadian ini memiliki konteks sesi impersonasi.</span></p>}
                    {entry.actors_differ && !entry.impersonation && <p className="activity-context">Dua aktor berbeda tercatat pada kejadian ini.</p>}
                    {entry.changes.length > 0 && <details className="activity-changes"><summary>Lihat perubahan ({entry.changes.length})</summary><dl>{entry.changes.map(change => <div key={change.label}><dt>{change.label}</dt><dd>{change.before && <><span>{change.before}</span><span aria-label="menjadi"> → </span></>}<strong>{change.after}</strong></dd></div>)}</dl></details>}
                </article></li>)}</ol>}
            {activity.has_more && <p className="activity-footnote">Menampilkan 10 kejadian terbaru. Riwayat audit lengkap mengikuti hak akses dan ruang kerja audit yang tersedia.</p>}
        </>}
    </section>;
}
