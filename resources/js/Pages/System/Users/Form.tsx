import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../../Types';
import type { ManagedUser, UserPageLinks } from '../../../Types/users';
import UserEditor from './UserEditor';

export default function Form() {
    const { user, links } = usePage<FoundationPageProps & { user: ManagedUser | null; links: UserPageLinks }>().props;
    const title = user ? 'Edit pengguna' : 'Tambah pengguna';
    return <ApplicationLayout title={title}><Head title={title} /><NusaPermissionGuard allOf={['system.users.view', user ? 'system.users.update' : 'system.users.create']}>
        <NusaPageHeader icon="users" title={title} description={user ? `Perbarui informasi akun ${user.name}.` : 'Buat akun baru untuk anggota organisasi Anda.'} eyebrow="SISTEM / PENGGUNA" breadcrumbs={[{ label: 'Pengguna', href: links.index }, ...(user && links.show ? [{ label: user.name, href: links.show }] : []), { label: title }]} actions={<Link className="secondary-button" href={user ? links.show! : links.index}><ArrowLeft size={16} />{user ? 'Kembali ke detail' : 'Kembali ke pengguna'}</Link>} />
        <UserEditor key={user?.version ?? 'new'} user={user ?? undefined} page open onOpenChange={() => {}} backUrl={user ? links.show! : links.index} submitUrl={links.submit} />
    </NusaPermissionGuard></ApplicationLayout>;
}
