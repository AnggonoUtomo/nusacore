import { Head, useForm, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { useRoute } from 'ziggy-js';
import NusaFormField from '../../../Components/NusaFormField';
import { focusFirstInvalid } from '../../../Support/FormNavigation';
import IdentityLayout from '../../../Layouts/IdentityLayout';
import type { FoundationPageProps } from '../../../Types';

export default function Login() {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const form = useForm({ email: '', password: '', remember: false });
    const formRef = useRef<HTMLFormElement>(null);
    const [ready, setReady] = useState(false);
    useEffect(() => { setReady(true); }, []);
    useEffect(() => { focusFirstInvalid(formRef.current); }, [form.errors]);
    const [visible, setVisible] = useState(false);

    return <IdentityLayout>
        <Head title="Masuk" />
        <div className="login-grid">
            <section className="login-intro"><p className="eyebrow">RUANG KERJA ORGANISASI</p><h1>Selamat datang{' '}<br />kembali.</h1><p className="intro">Masuk untuk melanjutkan pekerjaan Anda dengan akses yang aman dan tertata.</p><div className="login-note"><span aria-hidden="true">↗</span><p>Satu akun untuk terhubung dengan ruang kerja organisasi Anda.</p></div></section>
            <section className="identity-card login-card" aria-labelledby="login-heading">
                <p className="eyebrow">AKUN ANDA</p><h2 id="login-heading">Masuk ke NusaCore</h2><p className="muted">Gunakan akun yang diberikan administrator.</p>
                <form ref={formRef} method="post" action={route('login.store')} onSubmit={event => { event.preventDefault(); if (ready && !form.processing) form.post(route('login.store'), { onFinish: () => form.reset('password') }); }}>
                    <fieldset className="login-fields" disabled={!ready || form.processing}>
                    <NusaFormField id="email" label="Email" required error={form.errors.email}>{control => <input {...control} name="email" type="email" autoComplete="username" maxLength={255} value={form.data.email} onChange={event => form.setData('email', event.target.value)} placeholder="nama@organisasi.id" />}</NusaFormField>
                    <NusaFormField id="password" label="Kata sandi" required error={form.errors.password}>{control => <div className="password-field"><input {...control} name="password" type={visible ? 'text' : 'password'} autoComplete="current-password" value={form.data.password} onChange={event => form.setData('password', event.target.value)} /><button type="button" className="text-button" onClick={() => setVisible(!visible)} aria-pressed={visible} aria-label={visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}>{visible ? 'Sembunyikan' : 'Lihat'}</button></div>}</NusaFormField>
                    <label className="check-label"><input name="remember" type="checkbox" checked={form.data.remember} onChange={event => form.setData('remember', event.target.checked)} /><span>Ingat saya selama 14 hari</span></label>
                    <button className="primary-button full-width" disabled={!ready || form.processing}>{!ready ? 'Menyiapkan formulir…' : form.processing ? 'Memeriksa akun…' : 'Masuk' }<span aria-hidden="true">→</span></button>
                    </fieldset>
                    <noscript><p className="field-error">Aktifkan JavaScript untuk menggunakan formulir masuk.</p></noscript>
                </form>
                <p className="account-help">Belum memiliki akun atau kesulitan masuk? Hubungi administrator organisasi Anda.</p>
            </section>
        </div>
    </IdentityLayout>;
}
