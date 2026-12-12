import { useForm, usePage } from '@inertiajs/react';
import { useState, type ReactElement, type RefObject } from 'react';
import { useRoute } from 'ziggy-js';
import { toast } from 'sonner';
import NusaFormField from '../../../Components/NusaFormField';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';

export default function RoleEditor({ open, onOpenChange, trigger, fallbackFocusRef }: { open: boolean; onOpenChange: (value: boolean) => void; trigger?: ReactElement; fallbackFocusRef?: RefObject<HTMLElement | null> }) {
    const { auth, ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const initial = { name: '', permission_ids: [] as string[] };
    const form = useForm(`RoleDraft:${auth.user?.id}:new`, initial);
    const [error, setError] = useState('');
    const ownSubmit = useUnsavedChanges(open && form.isDirty, form.processing);
    const discard = () => { form.setData(initial); form.clearErrors(); setError(''); };
    const save = () => {
        if (form.processing) return;
        setError('');
        form.transform(data => ({ name: data.name, permission_ids: [] }));
        ownSubmit(() => form.post(route('roles.store'), {
            preserveScroll: true, onSuccess: () => { discard(); onOpenChange(false); toast.success('Peran berhasil dibuat. Pilih peran untuk mengatur izinnya.'); },
            onError: errors => setError(errors.version ?? errors.permission_ids ?? 'Periksa isian yang ditandai.'),
            onNetworkError: () => { setError('Perubahan belum tersimpan. Coba kembali.'); return false; },
        }));
    };
    return <NusaFormSheet presentation="dialog" mode="create" open={open} onOpenChange={onOpenChange} title="Buat peran baru" description="Isi nama peran. Atur izin melalui matriks setelah peran dibuat." trigger={trigger} fallbackFocusRef={fallbackFocusRef} dirty={form.isDirty} pending={form.processing} errors={form.errors} error={error} onSubmit={save} onDiscard={discard}>
        <NusaFormField id="role-name" label="Nama peran" required error={form.errors.name}>{control => <input {...control} name="name" autoComplete="off" maxLength={80} value={form.data.name} onChange={event => form.setData('name', event.target.value)} />}</NusaFormField>
        <p className="field-description">Peran baru belum memiliki izin. Nama peran sistem dicadangkan.</p>
    </NusaFormSheet>;
}
