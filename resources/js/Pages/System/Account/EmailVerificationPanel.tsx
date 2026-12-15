import { Link, usePage } from '@inertiajs/react';
import { MailCheck } from 'lucide-react';
import { useRoute } from 'ziggy-js';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import type { FoundationPageProps } from '../../../Types';

export default function EmailVerificationPanel({ verified }: { verified: boolean }) {
    const { ziggy, impersonation } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    if (impersonation) return null;
    return <section className="shell-card account-security-panel" aria-labelledby="email-verification-heading"><div className="access-section-heading"><h2 id="email-verification-heading"><MailCheck size={18} /> Verifikasi email</h2><NusaStatusBadge tone={verified ? 'success' : 'warning'}>{verified ? 'Terverifikasi' : 'Belum diverifikasi'}</NusaStatusBadge></div><p className="page-description">{verified ? 'Alamat email akun ini telah dikonfirmasi.' : 'Konfirmasikan kepemilikan email Anda melalui tautan yang dikirim ke kotak masuk.'}</p>{!verified && <Link className="secondary-button" href={route('verification.notice')}>Verifikasi email saya</Link>}</section>;
}
