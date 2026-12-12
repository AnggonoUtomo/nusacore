import { router, usePage } from '@inertiajs/react';
import { ShieldAlert } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { useRoute } from 'ziggy-js';
import type { FoundationPageProps } from '../Types';

export default function ImpersonationBanner() {
    const { impersonation: session, ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [remaining, setRemaining] = useState(() => session ? Math.max(0, Math.ceil((Date.parse(session.expires_at) - Date.parse(session.server_now)) / 1000)) : 0);
    const [pending, setPending] = useState(false);
    const [error, setError] = useState('');
    const expirationSent = useRef(false);
    const stop = () => router.post(route('impersonation.stop'), {}, { onStart: () => setPending(true), onFinish: () => setPending(false), onNetworkError: () => { setError('Koneksi terputus. Coba berhenti kembali.'); return false; } });
    useEffect(() => {
        if (!session) return;
        const initial = Math.max(0, Date.parse(session.expires_at) - Date.parse(session.server_now));
        const started = Date.now();
        const tick = () => setRemaining(Math.max(0, Math.ceil((initial - (Date.now() - started)) / 1000)));
        tick();
        const timer = setInterval(tick, 1000);
        return () => clearInterval(timer);
    }, [session?.id, session?.server_now, session?.expires_at]);
    useEffect(() => {
        if (session && remaining === 0 && !expirationSent.current) { expirationSent.current = true; stop(); }
    }, [session?.id, remaining]);
    if (!session) return null;
    return <aside className="impersonation-banner" aria-label="Sesi impersonasi aktif"><ShieldAlert size={21} aria-hidden="true" /><div><strong>Impersonasi: {session.target_name}</strong><span>Operator: {session.original_name} · {session.mode === 'read_only' ? 'Baca saja' : 'Tulis terbatas: hanya penandaan notifikasi massal'}</span>{error && <span role="alert">{error}</span>}</div><span className="impersonation-clock" aria-label="Waktu tersisa">{String(Math.floor(remaining / 60)).padStart(2, '0')}:{String(remaining % 60).padStart(2, '0')}</span><button type="button" className="secondary-button" disabled={pending} onClick={stop}>{pending ? 'Mengakhiri…' : 'Berhenti dan kembali'}</button></aside>;
}
