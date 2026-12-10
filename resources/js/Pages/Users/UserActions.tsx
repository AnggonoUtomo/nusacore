import { router, usePage } from '@inertiajs/react';
import { Pencil, RotateCcw, Trash2 } from 'lucide-react';
import { useRef, useState } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import NusaConfirmDialog from '../../Components/NusaConfirmDialog';
import { usePermission } from '../../Components/NusaPermissionGuard';
import type { FoundationPageProps } from '../../Types';
import type { ManagedUser } from '../../Types/users';
import UserEditor from './UserEditor';

export default function UserActions({ user, hideEdit = false }: { user: ManagedUser; hideEdit?: boolean }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [edit, setEdit] = useState(false);
    const [confirm, setConfirm] = useState(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const fallback = useRef<HTMLButtonElement>(null);
    const update = usePermission({ permission: 'system.users.update' });
    const remove = usePermission({ permission: 'system.users.delete' });
    const restore = usePermission({ permission: 'system.users.restore' });
    const canMutate = user.deleted_at ? user.can.restore && restore : user.can.delete && remove;
    const execute = () => {
        const failed = () => { setError('Tindakan belum tersimpan. Coba kembali.'); return false as const; };
        setError(''); setBusy(true);
        const options = { preserveScroll: true, onFinish: () => setBusy(false), onSuccess: () => { setConfirm(false); toast.success(user.deleted_at ? 'Pengguna dipulihkan.' : 'Pengguna dihapus sementara.'); }, onError: (errors: Record<string, string>) => setError(Object.values(errors)[0] ?? 'Tindakan belum tersimpan.'), onNetworkError: failed };
        const data = { version: user.version, confirmation: true };
        if (user.deleted_at) router.post(route('users.restore', user.id), data, options);
        else router.delete(route('users.destroy', user.id), { ...options, data });
    };
    return <div className="user-actions">{!hideEdit && user.can.update && update && <UserEditor user={user} open={edit} onOpenChange={setEdit} trigger={<button className="icon-button" aria-label={`Ubah ${user.name}`}><Pencil size={17} /></button>} />}
        {canMutate && <NusaConfirmDialog open={confirm} onOpenChange={value => { setError(''); setConfirm(value); }} title={user.deleted_at ? `Pulihkan ${user.name}?` : `Hapus sementara ${user.name}?`} description={user.deleted_at ? 'Pengguna kembali ke status sebelumnya. Periksa kembali akses sebelum mengaktifkan akun.' : 'Akses pengguna dihentikan. Datanya dipertahankan dan dapat dipulihkan. Surel tetap dicadangkan.'} confirmLabel={user.deleted_at ? 'Ya, pulihkan pengguna' : 'Ya, hapus sementara'} severity={user.deleted_at ? 'info' : 'danger'} pending={busy} error={error} fallbackFocusRef={fallback} onConfirm={execute} trigger={<button ref={fallback} className={`icon-button ${user.deleted_at ? '' : 'danger-text'}`} aria-label={`${user.deleted_at ? 'Pulihkan' : 'Hapus sementara'} ${user.name}`}>{user.deleted_at ? <RotateCcw size={17} /> : <Trash2 size={17} />}</button>} />}
    </div>;
}
