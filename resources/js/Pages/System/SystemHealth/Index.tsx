import { Head, router, usePage } from '@inertiajs/react';
import { Activity, CircleAlert, CircleCheck, RefreshCw, ShieldAlert } from 'lucide-react';
import { useState } from 'react';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaStatCard from '../../../Components/NusaStatCard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import type { FoundationPageProps } from '../../../Types';

type Check = { key: string; name: string; status: 'healthy' | 'warning' | 'critical'; message: string; advice: string; values: Record<string, string> };
const labels = { healthy: 'Sehat', warning: 'Peringatan', critical: 'Kritis' };
const tones = { healthy: 'success', warning: 'warning', critical: 'danger' } as const;

export default function Index() {
    const { diagnostics } = usePage<FoundationPageProps & { diagnostics: { checked_at: string; cache_seconds: number; checks: Check[]; summary: Record<Check['status'], number> } }>().props;
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const refresh = () => { if (busy) return; router.reload({ only: ['diagnostics'], showProgress: false, onStart: () => { setBusy(true); setError(''); }, onFinish: () => setBusy(false), onNetworkError: () => { setError('Koneksi terputus. Hasil terakhir tetap ditampilkan.'); return false; }, onHttpException: () => { setError('Diagnostik belum dapat dimuat. Coba lagi.'); return false; } }); };
    const checkedAt = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'medium', timeZone: 'Asia/Jakarta' }).format(new Date(diagnostics.checked_at));
    return <ApplicationLayout title="Kesehatan Sistem" commands={[{ id: 'health.refresh', label: 'Segarkan diagnostik', group: 'Halaman ini', icon: 'health', shortcut: 'alt+r', run: refresh }]}><Head title="Kesehatan Sistem" />
        <NusaPageHeader icon="health" title="Kesehatan Sistem" description="Diagnostik status layanan inti berdasarkan bukti yang tersedia." eyebrow="NUSACORE / SISTEM" actions={<button type="button" className="primary-button" disabled={busy} onClick={refresh}><RefreshCw size={17} />{busy ? 'Memeriksa…' : 'Segarkan diagnostik'}</button>} />
        <div className="access-stat-grid"><NusaStatCard title="Pemeriksaan sehat" value={diagnostics.summary.healthy} description={'Dari ' + diagnostics.checks.length + ' pemeriksaan'} icon={<CircleCheck size={18} />} /><NusaStatCard title="Perlu perhatian" value={diagnostics.summary.warning} description="Bukti belum tersedia atau perlu ditinjau" icon={<CircleAlert size={18} />} /><NusaStatCard title="Kegagalan" value={diagnostics.summary.critical} description="Pemeriksaan kritis yang gagal" icon={<ShieldAlert size={18} />} /></div>
        <p className="field-description" role="status">Diperiksa <time dateTime={diagnostics.checked_at}>{checkedAt} WIB</time> · Hasil dapat digunakan kembali selama {diagnostics.cache_seconds} detik.</p>
        {error && <div className="table-error" role="alert"><p>{error}</p><button type="button" className="text-button" onClick={refresh}>Coba lagi</button></div>}
        <div className="health-check-grid" aria-busy={busy}>{diagnostics.checks.map(check => <section key={check.key} className="shell-card health-check" aria-label={check.name}><div className="health-check-heading"><Activity size={21} aria-hidden="true" /><h2>{check.name}</h2><NusaStatusBadge tone={tones[check.status]}>{labels[check.status]}</NusaStatusBadge></div><p>{check.message}</p>{Object.entries(check.values).length > 0 && <dl>{Object.entries(check.values).map(([label, value]) => <div key={label}><dt>{label}</dt><dd>{value}</dd></div>)}</dl>}<p className="field-description">{check.advice}</p></section>)}</div>
        <p className="field-description">Pemeriksaan hanya baca. Tidak ada layanan dimulai ulang, data dihapus, atau cadangan dibuat dari halaman ini. Bukti cadangan berasal dari uji pemulihan operator, bukan jadwal pekerjaan.</p>
    </ApplicationLayout>;
}
