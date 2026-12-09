import { Head, usePage } from '@inertiajs/react';
import { CalendarDays, Mail, ShieldCheck, UserRound } from 'lucide-react';
import NusaAvatar from '../../Components/NusaAvatar';
import NusaPageHeader from '../../Components/NusaPageHeader';
import NusaStatusBadge from '../../Components/NusaStatusBadge';
import ApplicationLayout from '../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../Types';

interface ProfileProps extends FoundationPageProps { profile: { roles: string[]; last_login_at: string | null; created_at: string | null } }
const date = (value: string | null) => value ? new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Asia/Jakarta' }).format(new Date(value)) : 'Belum tersedia';

export default function Profile() {
    const { auth, profile } = usePage<ProfileProps>().props;
    return <ApplicationLayout title="Profil saya"><Head title="Profil saya" /><NusaPageHeader icon="user" title="Profil saya" description="Identitas dan informasi akses akun Anda." eyebrow="AKUN" />
        <div className="profile-grid"><section className="shell-card profile-identity"><NusaAvatar name={auth.user?.name ?? 'Pengguna'} size="large" /><h2>{auth.user?.name}</h2><p>{auth.user?.email}</p><NusaStatusBadge tone="success">Akun aktif</NusaStatusBadge><div className="profile-help"><ShieldCheck size={19} /><p>Hubungi administrator organisasi untuk perubahan data atau hak akses.</p></div></section>
            <section className="shell-card profile-details"><div className="shell-card-heading"><h2>Informasi akun</h2><p>Data yang terhubung dengan ruang kerja Anda.</p></div><dl>
                <div><dt><UserRound size={17} />Nama</dt><dd>{auth.user?.name}</dd></div><div><dt><Mail size={17} />Surel</dt><dd>{auth.user?.email}</dd></div><div><dt><ShieldCheck size={17} />Peran akun</dt><dd>{profile.roles.length ? profile.roles.join(', ') : 'Belum ditetapkan'}</dd></div><div><dt><CalendarDays size={17} />Bergabung</dt><dd>{date(profile.created_at)}</dd></div><div><dt><CalendarDays size={17} />Terakhir masuk</dt><dd>{date(profile.last_login_at)}</dd></div>
            </dl><p className="profile-timezone">Tanggal ditampilkan dalam Waktu Indonesia Barat (WIB).</p></section></div>
    </ApplicationLayout>;
}
