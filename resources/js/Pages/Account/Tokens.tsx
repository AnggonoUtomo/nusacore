import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useRef, useState } from 'react';
import { useRoute } from 'ziggy-js';
import ApplicationLayout from '../../Layouts/ApplicationLayout';
import NusaPageHeader from '../../Components/NusaPageHeader';
import NusaConfirmDialog from '../../Components/NusaConfirmDialog';
import NusaEmptyState from '../../Components/NusaEmptyState';
import NusaStatusBadge from '../../Components/NusaStatusBadge';
import type { FoundationPageProps } from '../../Types';

type Token = { id: string; name: string; abilities: string[]; created_at: string; last_used_at: string | null; expires_at: string | null; is_expired: boolean };
interface TokenProps extends FoundationPageProps {
    tokens: { data: Token[]; meta: { current_page: number; last_page: number; total: number }; links: { prev: string | null; next: string | null } };
    availableAbilities: string[];
    canCreate: boolean;
    canRevoke: boolean;
}
const labels: Record<string, string> = { 'profile:read': 'Membaca profil sendiri', 'tokens:read': 'Melihat metadata token', 'tokens:create': 'Menerbitkan token', 'tokens:revoke': 'Mencabut token' };
const dateLabel = (value: string | null) => value ? new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'Asia/Jakarta' }).format(new Date(value)) : 'Belum pernah';

export default function Tokens() {
    const page = usePage<TokenProps>();
    const { ziggy, tokens, availableAbilities, canCreate, canRevoke } = page.props;
    const flash = page.flash as { issuedToken?: string | null; notice?: string };
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const form = useForm({ name: '', abilities: ['profile:read'], expires_at: '' });
    const revoke = useForm({});
    const [days, setDays] = useState('7');
    const [confirming, setConfirming] = useState<string | null>(null);
    const [revokeError, setRevokeError] = useState('');
    const listHeadingRef = useRef<HTMLHeadingElement>(null);
    const revokeFailed = () => { setRevokeError('Token belum dapat dicabut. Coba lagi.'); };
    const abilityError = Object.entries(form.errors).find(([key]) => key.startsWith('abilities'))?.[1];

    return <ApplicationLayout title="Token API"><Head title="Token API" />
        <NusaPageHeader title="Token API" description="Atur akses layanan yang terhubung ke akun Anda." eyebrow="AKUN / INTEGRASI" />
        {flash.issuedToken && <section className="secret-notice" role="status" aria-labelledby="secret-heading"><h2 id="secret-heading">Token berhasil dibuat</h2><p>Simpan token ini di tempat aman. Rahasianya hanya diperlihatkan sekali.</p><label htmlFor="issued-token">Token baru</label><textarea id="issued-token" readOnly value={flash.issuedToken} rows={3} spellCheck={false} autoComplete="off" /><button className="secondary-button" onClick={() => router.flash('issuedToken', null)}>Saya sudah menyimpannya</button></section>}
        {flash.notice && <p className="notice" role="status">{flash.notice}</p>}
        <div className={canCreate ? 'token-grid' : 'token-grid list-only'}>
            {canCreate && <section className="identity-card token-form" aria-labelledby="new-token-heading"><span className="section-number">TOKEN BARU</span><h2 id="new-token-heading">Buat akses terbatas</h2><p className="muted">Pilih kemampuan seperlunya. Anda dapat mencabut akses kapan saja.</p>
                <form onSubmit={event => { event.preventDefault(); form.transform(data => ({ ...data, expires_at: new Date(Date.now() + Number(days) * 86400000).toISOString() })); form.post(route('tokens.store'), { preserveScroll: 'errors', onSuccess: () => form.reset() }); }}>
                    <div className="field"><label htmlFor="token-name">Nama token</label><input id="token-name" name="name" required maxLength={80} placeholder="Contoh: Integrasi laporan" value={form.data.name} onChange={event => form.setData('name', event.target.value)} aria-invalid={!!form.errors.name} aria-describedby={form.errors.name ? 'name-error' : undefined} />{form.errors.name && <p id="name-error" className="field-error" role="alert">{form.errors.name}</p>}</div>
                    <fieldset className="capabilities" aria-describedby={abilityError ? 'ability-error' : undefined}><legend>Kemampuan</legend>{availableAbilities.map(ability => <label className="check-label" key={ability}><input type="checkbox" name="abilities[]" value={ability} checked={form.data.abilities.includes(ability)} onChange={event => form.setData('abilities', event.target.checked ? [...form.data.abilities, ability] : form.data.abilities.filter(item => item !== ability))} />{labels[ability] ?? ability}</label>)}{abilityError && <p id="ability-error" className="field-error" role="alert">{abilityError}</p>}</fieldset>
                    <div className="field"><label htmlFor="duration">Masa berlaku</label><select id="duration" value={days} onChange={event => setDays(event.target.value)}><option value="1">1 hari</option><option value="7">7 hari</option><option value="30">30 hari</option></select>{form.errors.expires_at && <p className="field-error" role="alert">{form.errors.expires_at}</p>}</div>
                    <button className="primary-button full-width" disabled={form.processing}>{form.processing ? 'Membuat token…' : 'Buat token'}<span aria-hidden="true">+</span></button>
                </form>
            </section>}
            <section className="identity-card token-list" aria-labelledby="token-list-heading"><div className="list-heading"><h2 id="token-list-heading" ref={listHeadingRef} tabIndex={-1}>Token Anda</h2><span className="count-badge">{tokens.meta.total}</span></div><p className="muted">Waktu ditampilkan dalam WIB. Mencabut token tidak mengakhiri sesi Web Anda.</p>
                {tokens.data.length === 0 ? <NusaEmptyState title="Belum ada token" description="Token yang Anda buat akan muncul di sini. Rahasia token tidak disimpan dalam daftar ini." /> : <ul className="tokens">{tokens.data.map(token => <li key={token.id}>
                    <div className="token-title"><h3>{token.name}</h3><NusaStatusBadge tone={token.is_expired ? 'warning' : 'success'}>{token.is_expired ? 'Kedaluwarsa' : 'Aktif'}</NusaStatusBadge></div>
                    <p className="token-abilities">{token.abilities.map(item => labels[item] ?? item).join(' · ')}</p><dl className="token-dates"><div><dt>Berlaku hingga</dt><dd>{token.expires_at ? dateLabel(token.expires_at) : 'Tanpa batas waktu'}</dd></div><div><dt>Terakhir dipakai</dt><dd>{dateLabel(token.last_used_at)}</dd></div></dl>
                    {canRevoke && <NusaConfirmDialog open={confirming === token.id} onOpenChange={open => { setRevokeError(''); setConfirming(open ? token.id : null); }} title={`Cabut token ${token.name}?`} description="Akses dengan token ini akan langsung berhenti. Integrasi yang memakainya tidak dapat mengakses akun Anda lagi." confirmLabel="Ya, cabut token" pendingLabel="Mencabut…" pending={revoke.processing} error={revokeError} fallbackFocusRef={listHeadingRef} trigger={<button className="text-button danger-text" aria-label={`Cabut token ${token.name}`}>Cabut token</button>} onConfirm={() => { setRevokeError(''); revoke.delete(route('tokens.destroy', token.id), { preserveScroll: true, onSuccess: () => setConfirming(null), onError: revokeFailed, onHttpException: () => { revokeFailed(); return false; }, onNetworkError: () => { revokeFailed(); return false; } }); }} />}
                </li>)}</ul>}
                {tokens.meta.last_page > 1 && <nav className="pagination" aria-label="Halaman token">{tokens.links.prev ? <Link href={tokens.links.prev} preserveScroll>Sebelumnya</Link> : <span>Sebelumnya</span>}<span>{tokens.meta.current_page} dari {tokens.meta.last_page}</span>{tokens.links.next ? <Link href={tokens.links.next} preserveScroll>Berikutnya</Link> : <span>Berikutnya</span>}</nav>}
            </section>
        </div>
    </ApplicationLayout>;
}
