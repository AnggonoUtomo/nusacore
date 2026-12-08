import { Head, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useRoute } from 'ziggy-js';
import IdentityLayout from '../../Layouts/IdentityLayout';
import type { FoundationPageProps } from '../../Types';

export default function Login() {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const form = useForm({ email: '', password: '', remember: false });
    const [visible, setVisible] = useState(false);

    return <IdentityLayout>
        <Head title="Masuk" />
        <div className="login-grid">
            <section className="login-intro"><p className="eyebrow">RUANG KERJA ORGANISASI</p><h1>Selamat datang{' '}<br />kembali.</h1><p className="intro">Masuk untuk melanjutkan pekerjaan Anda dengan akses yang aman dan tertata.</p><div className="login-note"><span aria-hidden="true">↗</span><p>Satu akun untuk terhubung dengan ruang kerja organisasi Anda.</p></div></section>
            <section className="identity-card login-card" aria-labelledby="login-heading">
                <p className="eyebrow">AKUN ANDA</p><h2 id="login-heading">Masuk ke NusaCore</h2><p className="muted">Gunakan akun yang diberikan administrator.</p>
                <form onSubmit={event => { event.preventDefault(); form.post(route('login.store'), { onFinish: () => form.reset('password') }); }}>
                    <div className="field"><label htmlFor="email">Surel</label><input id="email" name="email" type="email" autoComplete="username" required maxLength={255} value={form.data.email} onChange={event => form.setData('email', event.target.value)} aria-invalid={!!form.errors.email} aria-describedby={form.errors.email ? 'email-error' : undefined} placeholder="nama@organisasi.id" />{form.errors.email && <p className="field-error" id="email-error" role="alert">{form.errors.email}</p>}</div>
                    <div className="field"><label htmlFor="password">Kata sandi</label><div className="password-field"><input id="password" name="password" type={visible ? 'text' : 'password'} autoComplete="current-password" required value={form.data.password} onChange={event => form.setData('password', event.target.value)} aria-invalid={!!form.errors.password} aria-describedby={form.errors.password ? 'password-error' : undefined} /><button type="button" className="text-button" onClick={() => setVisible(!visible)} aria-pressed={visible} aria-label={visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}>{visible ? 'Sembunyikan' : 'Lihat'}</button></div>{form.errors.password && <p className="field-error" id="password-error" role="alert">{form.errors.password}</p>}</div>
                    <label className="check-label"><input name="remember" type="checkbox" checked={form.data.remember} onChange={event => form.setData('remember', event.target.checked)} />Ingat saya selama 14 hari</label>
                    <button className="primary-button full-width" disabled={form.processing}>{form.processing ? 'Memeriksa akun…' : 'Masuk' }<span aria-hidden="true">→</span></button>
                </form>
                <p className="account-help">Belum memiliki akun atau kesulitan masuk? Hubungi administrator organisasi Anda.</p>
            </section>
        </div>
    </IdentityLayout>;
}
