import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, Pencil } from 'lucide-react';
import { useRoute } from 'ziggy-js';
import NusaAvatar from '../../../Components/NusaAvatar';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import NusaPermissionGuard, { usePermission } from '../../../Components/NusaPermissionGuard';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../../Types';
import type { RoleAssignment } from '../../../Types/access';
import { userDate, type ManagedUser, type UserPageLinks } from '../../../Types/users';
import UserRolesEditor from '../Access/UserRolesEditor';
import UserActions from './UserActions';

export default function Show() {
    const { user, roleAssignment, links, ziggy } = usePage<FoundationPageProps & { user: ManagedUser; roleAssignment: RoleAssignment | null; links: UserPageLinks }>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const update = usePermission({ permission: 'system.users.update' }) && user.can.update;
    const assign = usePermission({ permission: 'system.roles.assign' }) && user.can.assign_roles;
    const preview = usePermission({ permission: 'system.permissions.view' }) && !user.deleted_at;
    return <ApplicationLayout title="Detail pengguna" commands={[{ id: 'users.edit', label: 'Edit pengguna', group: 'Halaman ini', icon: 'users', shortcut: 'e', permission: 'system.users.update', available: update, run: () => links.edit && router.visit(links.edit) }]}><Head title={`Detail ${user.name}`} /><NusaPermissionGuard permission="system.users.view">
        <NusaPageHeader icon="users" title="Detail pengguna" description="Tinjau identitas, status akun dan akses pengguna." eyebrow="SISTEM / PENGGUNA" breadcrumbs={[{ label: 'Pengguna', href: links.index }, { label: user.name }]} actions={<><Link className="secondary-button" href={links.index}><ArrowLeft size={16} />Kembali ke pengguna</Link>{update && <Link className="primary-button" href={links.edit!}><Pencil size={16} />Edit pengguna</Link>}</>} />
        <div className="user-detail-grid"><section className="shell-card user-detail-card"><div className="user-page-identity"><NusaAvatar name={user.name} src={user.avatar_url} size="large" /><div><h2>{user.name}</h2><NusaStatusBadge tone={user.deleted_at ? 'warning' : user.is_active ? 'success' : 'neutral'}>{user.deleted_at ? 'Terhapus' : user.is_active ? 'Aktif' : 'Nonaktif'}</NusaStatusBadge></div></div>
            <dl className="user-page-details"><div><dt>Nama lengkap</dt><dd>{user.name}</dd></div><div><dt>Email</dt><dd>{user.email}</dd></div><div><dt>Dibuat</dt><dd>{userDate(user.created_at)}</dd></div><div><dt>Terakhir diperbarui</dt><dd>{userDate(user.updated_at)}</dd></div>{user.deleted_at && <div><dt>Dihapus sementara</dt><dd>{userDate(user.deleted_at)}</dd></div>}</dl><p className="field-description">Waktu ditampilkan dalam WIB.</p>
        </section><section className="shell-card user-detail-card"><h2>Akses dan pengelolaan akun</h2><p className="field-description">{user.deleted_at ? 'Akun ini dihapus sementara. Pulihkan untuk mengelolanya kembali.' : user.is_active ? 'Akun aktif. Tindakan yang tersedia mengikuti izin Anda.' : 'Akun nonaktif tidak dapat masuk ke aplikasi. Pilih Edit pengguna untuk mengubah statusnya.'}</p>
            {roleAssignment && <div className="user-assigned-roles"><h3>Peran yang ditetapkan</h3>{roleAssignment.role_ids.length ? <ul>{roleAssignment.options.filter(role => roleAssignment.role_ids.includes(role.id)).map(role => <li key={role.id}>{role.name}</li>)}</ul> : <p>Belum ada peran yang ditetapkan.</p>}</div>}
            <div className="user-page-actions">{assign && roleAssignment && <UserRolesEditor key={roleAssignment.version} assignment={roleAssignment} />}{preview && <Link className="secondary-button" href={route('access.preview', user.id)}>Pratinjau akses</Link>}<UserActions key={user.version} user={user} hideEdit /></div>
        </section></div>
    </NusaPermissionGuard></ApplicationLayout>;
}
