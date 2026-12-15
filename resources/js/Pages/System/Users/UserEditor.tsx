import { useForm, usePage, useRemember } from '@inertiajs/react';
import { useEffect, useRef, useState, type ReactElement, type RefObject } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import ImageUploadField from '../../../Components/ImageUploadField';
import { DEFAULT_CROP, prepareImageCrop, type ImageCrop } from '../../../Support/ImageUpload';
import NusaFormField from '../../../Components/NusaFormField';
import UserFormContainer from './UserFormContainer';
import { usePermission } from '../../../Components/NusaPermissionGuard';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';
import type { ManagedUser } from '../../../Types/users';

type Props = { user?: ManagedUser; profile?: boolean; open: boolean; onOpenChange: (value: boolean) => void; trigger?: ReactElement; fallbackFocusRef?: RefObject<HTMLElement | null>; page?: boolean; backUrl?: string; submitUrl?: string };
export default function UserEditor({ user, profile = false, open, onOpenChange, trigger, fallbackFocusRef, page = false, backUrl, submitUrl }: Props) {
    const { auth, ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const canUpload = usePermission({ permission: 'system.users.update' }) || profile;
    const initial = { name: user?.name ?? '', email: user?.email ?? '', is_active: user?.is_active ?? true, version: user?.version ?? '' };
    const [draft, setDraft] = useRemember(initial, `UserDraft:${auth.user?.id}:${profile ? 'profile' : user?.id ?? 'new'}:${user?.version ?? 'new'}`);
    // Kata sandi dan berkas hanya berada dalam memori komponen, bukan riwayat/draf.
    const form = useForm({ ...draft, password: '', avatar: null as File | null, remove_avatar: false });
    const [error, setError] = useState('');
    const [fileKey, setFileKey] = useState(0);
    const [crop, setCrop] = useState<ImageCrop>(DEFAULT_CROP);
    const [imageReady, setImageReady] = useState(true);
    const [preparing, setPreparing] = useState(false);
    const preparation = useRef<AbortController | null>(null);
    useEffect(() => () => preparation.current?.abort(), []);
    const submitOwn = useUnsavedChanges(open && form.isDirty, form.processing || preparing);
    useEffect(() => { setDraft({ name: form.data.name, email: form.data.email, is_active: form.data.is_active, version: form.data.version }); }, [form.data.name, form.data.email, form.data.is_active, form.data.version, setDraft]);
    useEffect(() => {
        if (!open && user) { form.setDefaults({ name: user.name, email: user.email, is_active: user.is_active, version: user.version }); }
    }, [open, user?.version]);
    useEffect(() => {
        const clear = () => { preparation.current?.abort(); form.setData('password', ''); form.setData('avatar', null); setFileKey(value => value + 1); };
        document.addEventListener('nusacore:session-ended', clear);
        return () => document.removeEventListener('nusacore:session-ended', clear);
    }, []);
    const discard = () => { form.setData({ ...initial, password: '', avatar: null, remove_avatar: false }); form.clearErrors(); setDraft(initial); setError(''); setFileKey(value => value + 1); setCrop(DEFAULT_CROP); setImageReady(true); };
    const save = async () => {
        if (!imageReady || preparing || form.processing) return;
        setError('');
        const controller = new AbortController(); preparation.current = controller;
        let avatar = form.data.avatar;
        if (avatar) {
            setPreparing(true);
            try { avatar = await prepareImageCrop(avatar, crop, controller.signal); }
            catch (error) { if (!controller.signal.aborted) setError(error instanceof Error ? error.message : 'Gambar belum dapat disiapkan. Coba lagi.'); return; }
            finally { if (!controller.signal.aborted) setPreparing(false); }
        }
        if (controller.signal.aborted) return;
        form.transform(data => ({ name: data.name, email: data.email, ...(profile ? {} : { is_active: data.is_active }), ...(user ? { version: data.version, _method: 'patch' } : { password: data.password }), ...(avatar ? { avatar } : {}), ...(data.remove_avatar ? { remove_avatar: true } : {}) }));
        const failed = () => { setError('Perubahan belum tersimpan. Periksa isian atau coba kembali.'); return false as const; };
        submitOwn(() => form.post(submitUrl ?? route(profile ? 'profile.update' : user ? 'users.update' : 'users.store', user && !profile ? user.id : undefined), { forceFormData: true, preserveScroll: !page,
            onSuccess: () => { discard(); onOpenChange(false); toast.success(profile ? 'Profil berhasil diperbarui.' : user ? 'Perubahan pengguna disimpan.' : 'Pengguna berhasil dibuat.'); },
            onError: errors => { setError(errors.version ?? 'Periksa isian yang ditandai.'); }, onNetworkError: failed,
        }));
    };
    const avatarEnabled = canUpload && (profile || form.data.is_active) && !user?.deleted_at;
    return <UserFormContainer page={page} backUrl={backUrl} submitUrl={submitUrl} presentation="dialog" submitDisabled={!imageReady} open={open} onOpenChange={value => { if (!value) { preparation.current?.abort(); setPreparing(false); form.setData('password', ''); form.setData('avatar', null); setFileKey(value => value + 1); } setError(''); onOpenChange(value); }} mode={user ? 'edit' : 'create'} title={profile ? 'Ubah profil saya' : user ? 'Ubah pengguna' : 'Buat pengguna'} description={profile ? 'Perbarui identitas dan avatar akun Anda.' : 'Kelola identitas dan status akses. Penetapan peran dilakukan secara terpisah.'} trigger={trigger} fallbackFocusRef={fallbackFocusRef} dirty={form.isDirty} pending={form.processing || preparing} pendingLabel={preparing ? 'Menyiapkan gambar…' : 'Menyimpan…'} errors={form.errors} error={error || form.errors.version} onSubmit={save} onDiscard={discard} submitLabel={user ? 'Simpan perubahan' : 'Buat pengguna'}>
        <NusaFormField id="user-name" label="Nama lengkap" required error={form.errors.name}>{control => <input {...control} name="name" maxLength={255} autoComplete="name" value={form.data.name} onChange={event => form.setData('name', event.target.value)} />}</NusaFormField>
        <NusaFormField id="user-email" label="Email" required description="Gunakan alamat unik, termasuk terhadap akun yang terhapus." error={form.errors.email}>{control => <input {...control} type="email" name="email" maxLength={255} autoComplete="email" value={form.data.email} onChange={event => form.setData('email', event.target.value)} />}</NusaFormField>
        {!user && <NusaFormField id="user-password" label="Kata sandi awal" required description="12–72 karakter, dengan huruf besar, huruf kecil, angka dan simbol. Tidak disimpan dalam draf." error={form.errors.password}>{control => <input {...control} type="password" name="password" autoComplete="new-password" maxLength={72} value={form.data.password} onChange={event => form.setData('password', event.target.value)} />}</NusaFormField>}
        {!profile && <NusaFormField id="user-active" label="Status akun" error={form.errors.is_active}>{control => <select {...control} value={form.data.is_active ? '1' : '0'} onChange={event => { const active = event.target.value === '1'; form.setData('is_active', active); if (!active) { form.setData('avatar', null); form.setData('remove_avatar', false); setFileKey(value => value + 1); } }}><option value="1">Aktif</option><option value="0">Nonaktif</option></select>}</NusaFormField>}
        {canUpload && <NusaFormField id="user-avatar" label="Avatar" description={avatarEnabled ? 'JPEG, PNG atau WebP; maksimal 2 MiB dan 4096 piksel. Atur potongan dan tinjau hasil sebelum menyimpan.' : 'Aktifkan akun untuk mengelola avatar.'} error={form.errors.avatar}>{control => <><ImageUploadField key={fileKey} id={control.id} value={form.data.avatar} crop={crop} onCropChange={setCrop} onReadyChange={setImageReady} onChange={file => { form.setData('avatar', file); if (file) form.setData('remove_avatar', false); }} disabled={!avatarEnabled || preparing || form.processing} describedBy={control['aria-describedby']} invalid={control['aria-invalid']} existingUrl={form.data.remove_avatar ? null : user?.avatar_url} />{user?.avatar_url && avatarEnabled && <label className="check-label"><input type="checkbox" checked={form.data.remove_avatar} onChange={event => { form.setData('remove_avatar', event.target.checked); form.setData('avatar', null); setFileKey(value => value + 1); }} /><span>Hapus avatar saat disimpan</span></label>}</>}</NusaFormField>}
    </UserFormContainer>;
}
