import { useForm, usePage } from '@inertiajs/react';
import { KeyRound, Save } from 'lucide-react';
import { useEffect } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import NusaFormField from '../../../Components/NusaFormField';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';

export default function PasswordPanel() {
    const { ziggy, impersonation } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    // Password stays in component memory; never use a remembered form or browser storage.
    const form = useForm({ current_password: '', password: '', password_confirmation: '' });
    const ownSubmit = useUnsavedChanges(form.isDirty, form.processing);
    useEffect(() => () => form.reset(), []);
    if (impersonation) return null;
    return <section className="shell-card account-security-panel" aria-labelledby="password-heading">
        <div className="shell-card-heading"><h2 id="password-heading"><KeyRound size={18} /> Ubah password</h2><p>Gunakan password unik. Sesi perangkat lain dan seluruh token API akan dicabut; Anda tetap masuk di perangkat ini.</p></div>
        <form onSubmit={event => { event.preventDefault(); ownSubmit(() => form.patch(route('profile.password.update'), {
            preserveScroll: true,
            onSuccess: () => { form.resetAndClearErrors(); toast.success('Password berhasil diubah.'); },
            onFinish: () => form.reset(),
            onNetworkError: () => { toast.error('Koneksi terputus. Muat ulang untuk memastikan hasil perubahan.'); return false; },
        })); }}>
            <fieldset disabled={form.processing} className="account-security-fields">
                <NusaFormField id="current-password" label="Password saat ini" required error={form.errors.current_password}>{control => <input {...control} type="password" autoComplete="current-password" value={form.data.current_password} onChange={e => form.setData('current_password', e.target.value)} />}</NusaFormField>
                <NusaFormField id="new-password" label="Password baru" required description="12–72 karakter, maksimal 72 bita; gunakan huruf besar, huruf kecil, angka dan simbol." error={form.errors.password}>{control => <input {...control} type="password" autoComplete="new-password" maxLength={72} value={form.data.password} onChange={e => form.setData('password', e.target.value)} />}</NusaFormField>
                <NusaFormField id="confirm-password" label="Konfirmasi password baru" required error={form.errors.password_confirmation}>{control => <input {...control} type="password" autoComplete="new-password" maxLength={72} value={form.data.password_confirmation} onChange={e => form.setData('password_confirmation', e.target.value)} />}</NusaFormField>
            </fieldset>
            <button type="submit" className="primary-button" disabled={form.processing || !form.isDirty}><Save size={16} />{form.processing ? 'Menyimpan…' : 'Simpan password'}</button>
        </form>
    </section>;
}
