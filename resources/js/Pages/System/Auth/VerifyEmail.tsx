import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { MailCheck, Send } from 'lucide-react';
import { useRoute } from 'ziggy-js';
import IdentityLayout from '../../../Layouts/IdentityLayout';
import type { FoundationPageProps } from '../../../Types';

export default function VerifyEmail() {
    const { ziggy, verification } = usePage<FoundationPageProps & { verification: { email: string; required: boolean; sent: boolean; expires_in_minutes: number } }>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const form = useForm({});
    const emailError = (form.errors as Record<string, string>).email;
    return <IdentityLayout><Head title="Verifikasi email" /><section className="identity-card activation-card" aria-labelledby="verification-heading">
        <MailCheck size={32} aria-hidden="true" /><p className="eyebrow">AKTIVASI AKUN</p><h1 id="verification-heading">Verifikasi email Anda</h1>
        <p className="muted">{verification.required ? 'Konfirmasikan email sebelum menggunakan fitur aplikasi.' : 'Konfirmasikan alamat email yang terhubung dengan akun Anda.'} Buka tautan aktivasi pada pesan untuk <strong>{verification.email}</strong>.</p>
        <p className="muted">Tautan berlaku {verification.expires_in_minutes} menit dan hanya dapat dipakai oleh akun ini. Jika pesan belum diterima atau tautan kedaluwarsa, kirim ulang. Anda dapat mengirim ulang sekali per menit.</p>
        {verification.sent && <p role="status" className="notice">Email aktivasi telah diserahkan ke layanan email. Silakan periksa kotak masuk.</p>}
        {emailError && <p className="field-error" role="alert">{emailError}</p>}
        <form onSubmit={event => { event.preventDefault(); form.post(route('verification.send'), { preserveScroll: true }); }}><button type="submit" className="primary-button" disabled={form.processing}><Send size={16} />{form.processing ? 'Mengirim…' : 'Kirim ulang email aktivasi'}</button></form>
        {!verification.required && <Link className="text-button" href={route('profile.show')}>Kembali ke profil</Link>}
    </section></IdentityLayout>;
}
