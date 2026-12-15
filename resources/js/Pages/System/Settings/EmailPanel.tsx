import { useForm, usePage } from '@inertiajs/react';
import { Mail, Save, Send } from 'lucide-react';
import { useEffect } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import NusaFormField from '../../../Components/NusaFormField';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';

type Configuration = { mode: 'mailhog' | 'smtp'; host: string; port: number; encryption: 'none' | 'tls' | 'ssl'; username: string; from_address: string; from_name: string; activation_enabled: boolean };
export type EmailWorkspace = { config: Configuration; password_set: boolean; version: string };

export default function EmailPanel({ email, onDirtyChange }: { email: EmailWorkspace; onDirtyChange: (dirty: boolean) => void }) {
    const { ziggy, auth } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const form = useForm({ ...email.config, port: String(email.config.port), version: email.version, smtp_password: '', clear_password: false });
    const test = useForm({ version: email.version });
    const ownSubmit = useUnsavedChanges(form.isDirty, form.processing);
    useEffect(() => { onDirtyChange(form.isDirty); return () => onDirtyChange(false); }, [form.isDirty, onDirtyChange]);
    const busy = form.processing || test.processing;
    const testMailError = (test.errors as Record<string, string>).mail;
    const changeMode = (mode: Configuration['mode']) => form.setData({ ...form.data, mode, host: mode === 'mailhog' ? '127.0.0.1' : '', port: mode === 'mailhog' ? '1025' : '587', encryption: mode === 'mailhog' ? 'none' : 'tls' });
    return <div className="email-panel"><div className="access-section-heading"><h2><Mail size={18} /> Email &amp; Aktivasi</h2><NusaStatusBadge tone="info">Administrator</NusaStatusBadge></div>
        <p className="field-description">Pilih MailHog untuk menampung email lokal. Saat online, ganti ke SMTP dan isi layanan email Anda di sini.</p>
        <form onSubmit={event => { event.preventDefault(); ownSubmit(() => {
            form.transform(data => ({ ...data, port: Number(data.port) }));
            form.put(route('settings.email.update'), { preserveScroll: true, onSuccess: () => toast.success('Konfigurasi email disimpan.'), onFinish: () => form.reset('smtp_password'), onNetworkError: () => { toast.error('Konfigurasi belum dapat disimpan. Coba lagi.'); return false; } });
        }); }}>
            <fieldset className="settings-fields" disabled={busy}>
                <NusaFormField id="mail-mode" label="Layanan email" error={form.errors.mode}>{control => <select {...control} value={form.data.mode} onChange={e => changeMode(e.target.value as Configuration['mode'])}><option value="mailhog">MailHog · lokal</option><option value="smtp">SMTP · layanan email</option></select>}</NusaFormField>
                <div className="email-field-grid">
                    <NusaFormField id="mail-host" label="Host SMTP" required description="Nama host atau alamat IP, tanpa http:// atau jalur." error={form.errors.host}>{control => <input {...control} value={form.data.host} autoComplete="off" placeholder={form.data.mode === 'mailhog' ? '127.0.0.1' : 'smtp.example.com'} onChange={e => form.setData('host', e.target.value)} />}</NusaFormField>
                    <NusaFormField id="mail-port" label="Port" required error={form.errors.port}>{control => <input {...control} type="number" inputMode="numeric" min={1} max={65535} value={form.data.port} onChange={e => form.setData('port', e.target.value)} />}</NusaFormField>
                </div>
                <NusaFormField id="mail-encryption" label="Keamanan koneksi" description="SMTP jaringan memerlukan TLS dengan sertifikat yang sah." error={form.errors.encryption}>{control => <select {...control} value={form.data.encryption} onChange={e => form.setData('encryption', e.target.value as Configuration['encryption'])}><option value="none">Tanpa TLS · MailHog lokal</option><option value="tls">STARTTLS · biasanya port 587</option><option value="ssl">TLS langsung · biasanya port 465</option></select>}</NusaFormField>
                {form.data.mode === 'smtp' && <>
                    <NusaFormField id="mail-username" label="Username SMTP" error={form.errors.username}>{control => <input {...control} value={form.data.username} autoComplete="off" onChange={e => form.setData('username', e.target.value)} />}</NusaFormField>
                    <NusaFormField id="mail-password" label="Password SMTP" description={email.password_set ? 'Password sudah tersimpan. Kosongkan untuk mempertahankannya.' : 'Disimpan terenkripsi; gunakan kredensial dari penyedia email.'} error={form.errors.smtp_password}>{control => <input {...control} type="password" autoComplete="new-password" maxLength={1024} value={form.data.smtp_password} disabled={form.data.clear_password} onChange={e => form.setData('smtp_password', e.target.value)} />}</NusaFormField>
                    {email.password_set && <label className="check-label"><input type="checkbox" checked={form.data.clear_password} onChange={e => { form.setData('clear_password', e.target.checked); if (e.target.checked) form.setData('smtp_password', ''); }} /><span>Hapus password SMTP tersimpan</span></label>}
                </>}
                <div className="email-field-grid">
                    <NusaFormField id="mail-from-address" label="Email pengirim" required error={form.errors.from_address}>{control => <input {...control} type="email" value={form.data.from_address} onChange={e => form.setData('from_address', e.target.value)} />}</NusaFormField>
                    <NusaFormField id="mail-from-name" label="Nama pengirim" required error={form.errors.from_name}>{control => <input {...control} maxLength={120} value={form.data.from_name} onChange={e => form.setData('from_name', e.target.value)} />}</NusaFormField>
                </div>
                <NusaFormField id="mail-activation" label="Aktivasi akun lewat email" group description="Saat diaktifkan, akun baru dan akun yang mengganti email wajib memverifikasi alamatnya sebelum menggunakan fitur. Akun lama tidak dikunci secara massal; kewajiban yang sudah diberikan tetap berlaku.">{() => <label className="check-label"><input type="checkbox" checked={form.data.activation_enabled} onChange={e => form.setData('activation_enabled', e.target.checked)} /><span>Wajibkan verifikasi email untuk akun baru</span></label>}</NusaFormField>
            </fieldset>
            {form.errors.version && <p className="field-error" role="alert">{form.errors.version} <a href={route('settings.index', { section: 'email' })}>Muat ulang pengaturan</a></p>}
            <div className="settings-footer"><p role="status">{form.isDirty ? 'Perubahan belum disimpan' : 'Konfigurasi siap digunakan'}</p><div><button type="button" className="secondary-button" disabled={busy || !form.isDirty} onClick={() => form.resetAndClearErrors()}>Batalkan perubahan</button><button type="submit" className="primary-button" disabled={busy || !form.isDirty}><Save size={16} />{form.processing ? 'Menyimpan…' : 'Simpan email'}</button></div></div>
        </form>
        <section className="email-test-section" aria-labelledby="mail-test-heading"><h3 id="mail-test-heading">Uji pengiriman</h3><p>Simpan konfigurasi terlebih dahulu. Pesan uji hanya dikirim ke email akun Anda: <strong>{auth.user?.email}</strong>.</p>{email.config.mode === 'mailhog' && <p>Buka kotak masuk MailHog lokal untuk membaca pesan uji dan aktivasi. Email tidak diteruskan ke internet.</p>}
            {testMailError && <p className="field-error" role="alert">{testMailError}</p>}{test.errors.version && <p className="field-error" role="alert">{test.errors.version}</p>}
            <button type="button" className="secondary-button" disabled={busy || form.isDirty} onClick={() => test.post(route('settings.email.test'), { preserveScroll: true, onSuccess: () => toast.success('Pesan uji diserahkan ke layanan email. Periksa kotak masuk.'), onNetworkError: () => { toast.error('Uji kirim belum dapat dipastikan. Periksa kotak masuk sebelum mencoba lagi.'); return false; } })}><Send size={16} />{test.processing ? 'Mengirim…' : 'Kirim email uji'}</button>
        </section>
    </div>;
}
