import { Head, Link, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import IdentityLayout from '../Layouts/IdentityLayout';
import type { FoundationPageProps } from '../Types';

export default function Dashboard() {
    const { auth, ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    return <IdentityLayout><Head title="Beranda" />
        <section className="page-heading"><p className="eyebrow">BERANDA</p><h1>Halo, {auth.user?.name}.</h1><p className="intro">Selamat datang di ruang kerja NusaCore Anda.</p></section>
        <div className="dashboard-grid"><section className="identity-card"><span className="section-number">01 / AKUN</span><h2>Identitas Anda</h2><dl className="account-details"><div><dt>Nama</dt><dd>{auth.user?.name}</dd></div><div><dt>Surel</dt><dd>{auth.user?.email}</dd></div></dl><p className="muted">Hubungi administrator untuk perubahan data dan hak akses.</p></section>
        {auth.canManageTokens && <section className="identity-card"><span className="section-number">02 / INTEGRASI</span><h2>Hubungkan layanan Anda</h2><p className="muted">Buat token dengan kemampuan dan masa berlaku sesuai kebutuhan integrasi Anda.</p><Link className="primary-button" href={route('tokens.index')}>Kelola token API <span aria-hidden="true">↗</span></Link></section>}</div>
    </IdentityLayout>;
}
