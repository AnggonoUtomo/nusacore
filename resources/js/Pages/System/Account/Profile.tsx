import { useState } from 'react';
import UserEditor from '../Users/UserEditor';
import PasswordPanel from './PasswordPanel';
import EmailVerificationPanel from './EmailVerificationPanel';
import type { ManagedUser } from '../../../Types/users';
import { Head, usePage } from '@inertiajs/react';
import { CalendarDays, Mail, ShieldCheck, UserRound } from 'lucide-react';
import NusaAvatar from '../../../Components/NusaAvatar';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../../Types';

interface ProfileProps extends FoundationPageProps { profile: ManagedUser & { roles: string[]; last_login_at: string | null; created_at: string | null; email_verified_at: string | null } }
const date = (value: string | null) => value ? new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Asia/Jakarta' }).format(new Date(value)) : 'Belum tersedia';

export default function Profile() {
    const { auth, profile, impersonation } = usePage<ProfileProps>().props;
    const [edit, setEdit] = useState(false);
    return <ApplicationLayout title="Profil saya" commands={[{ id: 'profile.edit', label: 'Ubah profil saya', group: 'Halaman ini', icon: 'user', shortcut: 'e', available: !impersonation, run: () => setEdit(true) } ]}><Head title="Profil saya" /><NusaPageHeader icon="user" title="Profil saya" description="Identitas dan informasi akses akun Anda." eyebrow="AKUN" actions={!impersonation && <UserEditor key={profile.version} user={profile} profile open={edit} onOpenChange={setEdit} trigger={<button className="primary-button">Ubah profil</button>} />} />
        <div className="profile-grid"><section className="shell-card profile-identity"><NusaAvatar name={auth.user?.name ?? 'Pengguna'} src={profile.avatar_url ?? undefined} size="large" /><h2>{auth.user?.name}</h2><p>{auth.user?.email}</p><NusaStatusBadge tone="success">Akun aktif</NusaStatusBadge><div className="profile-help"><ShieldCheck size={19} /><p>Ubah identitas dan avatar melalui Ubah profil. Hubungi administrator untuk perubahan hak akses.</p></div></section>
            <section className="shell-card profile-details"><div className="shell-card-heading"><h2>Informasi akun</h2><p>Data yang terhubung dengan ruang kerja Anda.</p></div><dl>
                <div><dt><UserRound size={17} />Nama</dt><dd>{auth.user?.name}</dd></div><div><dt><Mail size={17} />Email</dt><dd>{auth.user?.email}</dd></div><div><dt><ShieldCheck size={17} />Peran akun</dt><dd>{profile.roles.length ? profile.roles.join(', ') : 'Belum ditetapkan'}</dd></div><div><dt><CalendarDays size={17} />Bergabung</dt><dd>{date(profile.created_at)}</dd></div><div><dt><CalendarDays size={17} />Terakhir masuk</dt><dd>{date(profile.last_login_at)}</dd></div>
            </dl><p className="profile-timezone">Tanggal ditampilkan dalam Waktu Indonesia Barat (WIB).</p></section></div>
        <PasswordPanel />
        <EmailVerificationPanel verified={!!profile.email_verified_at} />
    </ApplicationLayout>;
}
