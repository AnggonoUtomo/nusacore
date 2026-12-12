import { useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useRoute } from 'ziggy-js';
import { toast } from 'sonner';
import NusaFormField from '../../../Components/NusaFormField';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';
import type { RoleAssignment } from '../../../Types/access';

export default function UserRolesEditor({ assignment }: { assignment: RoleAssignment }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [open, setOpen] = useState(false), [error, setError] = useState('');
    const initial = { mode: 'replace', role_ids: assignment.role_ids, version: assignment.version };
    const form = useForm(initial);
    const ownSubmit = useUnsavedChanges(open && form.isDirty, form.processing);
    const discard = () => { form.setData(initial); form.clearErrors(); setError(''); };
    const save = () => { if (form.processing) return; ownSubmit(() => form.patch(route('users.roles.update', assignment.user_id), { preserveScroll: true,
        onSuccess: () => { discard(); setOpen(false); toast.success('Penugasan peran diperbarui.'); }, onError: errors => setError(errors.version ?? errors.role_ids ?? Object.values(errors)[0] ?? 'Periksa pilihan peran.'),
        onNetworkError: () => { setError('Penugasan belum tersimpan. Coba kembali.'); return false; },
    })); };
    return <NusaFormSheet presentation="dialog" mode="edit" open={open} onOpenChange={setOpen} title={`Peran ${assignment.name}`} description="Pilih cara mengubah peran. Akses pengguna berubah pada permintaan berikutnya." trigger={<button type="button" className="secondary-button">Atur peran</button>} dirty={form.isDirty} pending={form.processing} errors={form.errors} error={error} onSubmit={save} onDiscard={discard}>
        <NusaFormField id="assignment-mode" label="Cara penugasan">{control => <select {...control} value={form.data.mode} onChange={event => { form.setData('mode', event.target.value); form.setData('role_ids', event.target.value === 'replace' ? assignment.role_ids : []); }}><option value="replace">Ganti daftar peran</option><option value="add">Tambahkan peran</option><option value="remove">Cabut peran</option></select>}</NusaFormField>
        <NusaFormField id="assignment-roles" label="Pilihan peran" group>{control => <div className="assignment-options">{assignment.options.map((role, index) => <label className="permission-choice" key={role.id}><input id={index === 0 ? control.id : `${control.id}-${index}`} type="checkbox" checked={form.data.role_ids.includes(role.id)} disabled={!role.grantable} onChange={event => form.setData('role_ids', event.target.checked ? [...form.data.role_ids, role.id] : form.data.role_ids.filter(id => id !== role.id))} /><span><strong>{role.name}</strong><small>{role.protected ? 'Peran sistem dilindungi' : !role.grantable ? 'Di luar wewenang Anda' : 'Dapat didelegasikan'}</small></span></label>)}</div>}</NusaFormField>
    </NusaFormSheet>;
}
