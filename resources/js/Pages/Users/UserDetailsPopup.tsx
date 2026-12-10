import { Link, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import type { FoundationPageProps } from '../../Types';
import type { RoleAssignment } from '../../Types/access';
import UserRolesEditor from '../Access/UserRolesEditor';
import { Pencil } from 'lucide-react';
import { useState, type RefObject } from 'react';
import NusaAvatar from '../../Components/NusaAvatar';
import NusaFormSheet from '../../Components/NusaFormSheet';
import NusaStatusBadge from '../../Components/NusaStatusBadge';
import { usePermission } from '../../Components/NusaPermissionGuard';
import { userDate, type ManagedUser } from '../../Types/users';
import UserActions from './UserActions';
import UserEditor from './UserEditor';

export default function UserDetailsPopup({ user, open, onClose, fallbackFocusRef }: { user: ManagedUser; open: boolean; onClose: () => void; fallbackFocusRef?: RefObject<HTMLElement | null> }) {
    const { roleAssignment, ziggy } = usePage<FoundationPageProps & { roleAssignment: RoleAssignment | null }>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const canAssign = usePermission({ permission: 'system.roles.assign' });
    const canPreview = usePermission({ permission: 'system.permissions.view' });
    const [edit, setEdit] = useState(false);
    const allowed = usePermission({ permission: 'system.users.update' }) && user.can.update;
    return <NusaFormSheet fallbackFocusRef={fallbackFocusRef} presentation="dialog" mode="view" onEdit={allowed ? () => setEdit(true) : undefined} open={open} onOpenChange={value => { if (!value) onClose(); }} title="Detail pengguna" description="Tinjau identitas dan status akun organisasi." onSubmit={() => {}} onDiscard={() => {}}>
        <div className="user-popup-identity"><NusaAvatar name={user.name} src={user.avatar_url} size="large" /><div><h3>{user.name}</h3><NusaStatusBadge tone={user.deleted_at ? 'warning' : user.is_active ? 'success' : 'neutral'}>{user.deleted_at ? 'Terhapus' : user.is_active ? 'Aktif' : 'Nonaktif'}</NusaStatusBadge></div></div>
        <dl className="user-popup-details"><div><dt>Nama</dt><dd>{user.name}</dd></div><div><dt>Surel</dt><dd>{user.email}</dd></div><div><dt>Dibuat</dt><dd>{userDate(user.created_at)}</dd></div><div><dt>Terakhir diperbarui</dt><dd>{userDate(user.updated_at)}</dd></div>{user.deleted_at && <div><dt>Dihapus sementara</dt><dd>{userDate(user.deleted_at)}</dd></div>}</dl>
        <div className="user-actions">{allowed && <UserEditor key={user.version} user={user} open={edit} onOpenChange={setEdit} trigger={<button type="button" className="primary-button"><Pencil size={17} />Ubah pengguna <kbd>E</kbd></button>} />}{canAssign && user.can.assign_roles && roleAssignment && <UserRolesEditor key={roleAssignment.version} assignment={roleAssignment} />}{canPreview && !user.deleted_at && <Link className="secondary-button" href={route('access.preview', user.id)}>Pratinjau akses</Link>}<UserActions key={`actions:${user.version}`} user={user} hideEdit /></div><p className="field-description">Waktu ditampilkan dalam WIB. Hak akses mengikuti peran yang ditetapkan administrator.</p>
    </NusaFormSheet>;
}
