import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowUpRight, ShieldCheck, Sparkles } from 'lucide-react';
import { useRoute } from 'ziggy-js';
import ApplicationLayout from '../../Layouts/ApplicationLayout';
import WorkspaceIcon from '../../Components/WorkspaceIcon';
import NusaPageHeader from '../../Components/NusaPageHeader';
import NusaStatCard from '../../Components/NusaStatCard';
import { useState } from 'react';
import NusaActivityTimeline from '../../Components/NusaActivityTimeline';
import { usePermission } from '../../Components/NusaPermissionGuard';
import type { ActivityPayload } from '../../Types/activity';
import type { FoundationPageProps } from '../../Types';

export default function Dashboard() {
    const { auth, ziggy, ui, summary, activity, impersonation } = usePage<FoundationPageProps & { summary: { active_tokens: number | null }; activity: ActivityPayload }>().props;
    const canViewActivity = usePermission({ permission: 'system.audit.view' });
    const [activityLoading, setActivityLoading] = useState(false);
    const [activityError, setActivityError] = useState('');
    const reloadActivity = () => router.reload({ only: ['activity'], showProgress: false, onStart: () => { setActivityLoading(true); setActivityError(''); }, onFinish: () => setActivityLoading(false), onHttpException: () => { setActivityError('Aktivitas belum dapat dimuat. Coba lagi.'); return false; }, onNetworkError: () => { setActivityError('Koneksi terputus. Aktivitas terakhir tetap ditampilkan.'); return false; } });
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    return <ApplicationLayout title="Beranda"><Head title="Beranda" />
        <NusaPageHeader icon="home" title="Dasbor" description={`Selamat datang, ${auth.user?.name}. Berikut ringkasan akun dan ruang kerja Anda.`} eyebrow="NUSACORE / RUANG KERJA" />
        <div className="shell-stat-grid"><NusaStatCard title="Status akun" value="Aktif" description="Akses sesuai hak akun Anda" icon={<WorkspaceIcon kind="shield" />} />{summary.active_tokens !== null && <NusaStatCard title="Token aktif" value={summary.active_tokens} description="Integrasi yang dapat mengakses akun" icon={<WorkspaceIcon kind="key" />} />}<NusaStatCard title="Notifikasi baru" value={ui.notifications.unread_count} description="Pembaruan yang belum Anda baca" icon={<WorkspaceIcon kind="bell" />} /></div>
        <div className="dashboard-content-grid"><section className="shell-card quick-access"><div className="shell-card-heading"><h2>Mulai dari sini</h2><p>Kelola akun dan akses yang Anda gunakan.</p></div><Link className="quick-access-link" href={route('profile.show')}><WorkspaceIcon kind="user" /><div><strong>Profil saya</strong><p>Lihat identitas dan informasi akun Anda.</p></div><ArrowUpRight size={18} /></Link>{auth.canManageTokens && <Link className="quick-access-link" href={route('tokens.index')}><WorkspaceIcon kind="key" /><div><strong>Token API</strong><p>Atur kemampuan dan masa berlaku integrasi.</p></div><ArrowUpRight size={18} /></Link>}<Link className="quick-access-link" href={route('notifications.index')}><WorkspaceIcon kind="bell" /><div><strong>Notifikasi</strong><p>Baca pembaruan yang ditujukan untuk Anda.</p></div><ArrowUpRight size={18} /></Link></section>
        <section className="shell-card workspace-introduction"><span className="introduction-icon"><Sparkles size={23} /></span><h2>Ruang kerja yang terasa milik Anda.</h2><p>Sesuaikan tema dan warna aksen melalui tombol tampilan di bilah atas. {impersonation ? 'Selama impersonasi, perubahan tampilan hanya berlaku lokal.' : 'Pilihan Anda akan tetap tersimpan saat kembali.'}</p><div className="workspace-safety-note"><ShieldCheck size={18} /><span>Identitas, akses, dan informasi yang terhubung dengan aman.</span></div></section></div>
        <NusaActivityTimeline activity={canViewActivity ? activity : { state: 'forbidden', data: [], has_more: false }} loading={activityLoading} error={activityError} onRetry={reloadActivity} />
    </ApplicationLayout>;
}
