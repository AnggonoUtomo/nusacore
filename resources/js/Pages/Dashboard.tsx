import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowUpRight, Bell, KeyRound, ShieldCheck, Sparkles, UserRound } from 'lucide-react';
import { useRoute } from 'ziggy-js';
import ApplicationLayout from '../Layouts/ApplicationLayout';
import NusaPageHeader from '../Components/NusaPageHeader';
import type { FoundationPageProps } from '../Types';

export default function Dashboard() {
    const { auth, ziggy, ui, summary } = usePage<FoundationPageProps & { summary: { active_tokens: number | null } }>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    return <ApplicationLayout title="Beranda"><Head title="Beranda" />
        <NusaPageHeader title="Dasbor" description={`Selamat datang, ${auth.user?.name}. Berikut ringkasan akun dan ruang kerja Anda.`} eyebrow="NUSACORE / RUANG KERJA" />
        <div className="shell-stat-grid"><section className="shell-stat"><div><span>Status akun</span><ShieldCheck size={19} /></div><strong className="stat-word">Aktif</strong><p>Akses sesuai hak akun Anda</p></section>{summary.active_tokens !== null && <section className="shell-stat"><div><span>Token aktif</span><KeyRound size={19} /></div><strong>{summary.active_tokens}</strong><p>Integrasi yang dapat mengakses akun</p></section>}<section className="shell-stat"><div><span>Notifikasi baru</span><Bell size={19} /></div><strong>{ui.notifications.unread_count}</strong><p>Pembaruan yang belum Anda baca</p></section></div>
        <div className="dashboard-content-grid"><section className="shell-card quick-access"><div className="shell-card-heading"><h2>Mulai dari sini</h2><p>Kelola akun dan akses yang Anda gunakan.</p></div><Link className="quick-access-link" href={route('profile.show')}><span className="quick-icon"><UserRound size={20} /></span><div><strong>Profil saya</strong><p>Lihat identitas dan informasi akun Anda.</p></div><ArrowUpRight size={18} /></Link>{auth.canManageTokens && <Link className="quick-access-link" href={route('tokens.index')}><span className="quick-icon"><KeyRound size={20} /></span><div><strong>Token API</strong><p>Atur kemampuan dan masa berlaku integrasi.</p></div><ArrowUpRight size={18} /></Link>}<Link className="quick-access-link" href={route('notifications.index')}><span className="quick-icon"><Bell size={20} /></span><div><strong>Notifikasi</strong><p>Baca pembaruan yang ditujukan untuk Anda.</p></div><ArrowUpRight size={18} /></Link></section>
        <section className="shell-card workspace-introduction"><span className="introduction-icon"><Sparkles size={23} /></span><h2>Ruang kerja yang terasa milik Anda.</h2><p>Sesuaikan tema dan warna aksen melalui tombol tampilan di bilah atas. Pilihan Anda akan tetap tersimpan saat kembali.</p><div className="workspace-safety-note"><ShieldCheck size={18} /><span>Identitas, akses, dan informasi yang terhubung dengan aman.</span></div></section></div>
    </ApplicationLayout>;
}
