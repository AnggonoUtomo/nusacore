import { Link, useForm, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useRoute } from 'ziggy-js';
import type { FoundationPageProps } from '../Types';

export default function IdentityLayout({ children }: { children: ReactNode }) {
    const { appName, auth, ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const logout = useForm({});

    return <div className="identity-shell">
        <a href="#main-content" className="skip-link">Langsung ke isi</a>
        <header className="identity-header">
            <Link href={route(auth.user ? 'dashboard' : 'home')} className="brand"><span className="brand-mark" aria-hidden="true">N</span>{appName}</Link>
            {auth.user && <nav aria-label="Navigasi akun">
                <Link href={route('dashboard')}>Beranda</Link>
                {auth.canManageTokens && <Link href={route('tokens.index')}>Token API</Link>}
                <form onSubmit={event => { event.preventDefault(); logout.post(route('logout')); }}><button className="text-button" disabled={logout.processing}>Keluar</button></form>
            </nav>}
        </header>
        <main id="main-content" className="identity-main">{children}</main>
        <footer className="identity-footer"><span>NusaCore</span><span>Akses yang terjaga. Pekerjaan yang terarah.</span></footer>
    </div>;
}
