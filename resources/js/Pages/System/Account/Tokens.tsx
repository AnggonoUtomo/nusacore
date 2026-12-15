import { Head, Link, router, useForm, usePage, useRemember } from '@inertiajs/react';
import { useRef, useState } from 'react';
import { useRoute } from 'ziggy-js';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaFormField from '../../../Components/NusaFormField';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import NusaConfirmDialog from '../../../Components/NusaConfirmDialog';
import NusaEmptyState from '../../../Components/NusaEmptyState';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import NusaPermissionGuard, { usePermission } from '../../../Components/NusaPermissionGuard';
import type { FoundationPageProps } from '../../../Types';

type Token = { id: string; name: string; abilities: string[]; created_at: string; last_used_at: string | null; expires_at: string | null; is_expired: boolean };
interface TokenProps extends FoundationPageProps {
    tokens: { data: Token[]; meta: { current_page: number; last_page: number; total: number }; links: { prev: string | null; next: string | null } };
    availableAbilities: string[];
    canCreate: boolean;
    canRevoke: boolean;
}
const labels: Record<string, string> = { 'profile:read': 'Membaca profil sendiri', 'tokens:read': 'Melihat metadata token', 'tokens:create': 'Menerbitkan token', 'tokens:revoke': 'Mencabut token',
    'profile:write': 'Mengubah profil sendiri', 'users:read': 'Melihat pengguna', 'users:create': 'Membuat pengguna', 'users:update': 'Mengubah pengguna',
    'roles:read': 'Melihat peran', 'permissions:read': 'Melihat dan memeriksa izin', 'settings:read': 'Membaca pengaturan yang diizinkan',
    'login-logs:read': 'Melihat Log Masuk', 'audit-logs:read': 'Melihat Log Audit', 'modules:read': 'Melihat metadata modul', 'health:read': 'Melihat status kesehatan minimum' };
const dateLabel = (value: string | null) => value ? new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'Asia/Jakarta' }).format(new Date(value)) : 'Belum pernah';

export default function Tokens() {
    const page = usePage<TokenProps>();
    const { ziggy, tokens, availableAbilities, canCreate: policyCanCreate, canRevoke: policyCanRevoke } = page.props;
    const createAllowed = usePermission({ permission: 'system.tokens.create' });
    const revokeAllowed = usePermission({ permission: 'system.tokens.revoke' });
    const canCreate = policyCanCreate && createAllowed;
    const canRevoke = policyCanRevoke && revokeAllowed;
    const flash = page.flash as { issuedToken?: string | null; notice?: string };
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const draftKey = `CreateToken:${page.props.auth.user?.id}`;
    const form = useForm(draftKey, { name: '', abilities: ['profile:read'], days: '7', expires_at: '' });
    const [creating, setCreating] = useRemember(false, `${draftKey}:open`);
    const [submitError, setSubmitError] = useState('');
    const submit = useUnsavedChanges(creating && form.isDirty, form.processing);
    const revoke = useForm({});
    const [confirming, setConfirming] = useState<string | null>(null);
    const [revokeError, setRevokeError] = useState('');
    const listHeadingRef = useRef<HTMLHeadingElement>(null);
    const revokeFailed = () => { setRevokeError('Token belum dapat dicabut. Coba lagi.'); };
    const abilityError = Object.entries(form.errors).find(([key]) => key.startsWith('abilities'))?.[1];

    const discard = () => { form.resetAndClearErrors(); setSubmitError(''); };
    const createFailed = () => setSubmitError('Token belum dapat dibuat. Isian Anda tetap tersedia. Coba lagi.');
    const createToken = () => {
        setSubmitError('');
        form.transform(({ name, abilities, days }) => ({ name, abilities, expires_at: new Date(Date.now() + Number(days) * 86400000).toISOString() }));
        submit(() => form.post(route('tokens.store'), { preserveScroll: true, onSuccess: () => { discard(); setCreating(false); }, onHttpException: () => { createFailed(); return false; }, onNetworkError: () => { createFailed(); return false; } }));
    };

    return <ApplicationLayout title="Token API" commands={[{ id: 'tokens.create', label: 'Buat token API', group: 'Halaman ini', icon: 'key', shortcut: 'n', contexts: ['System/Account/Tokens'], allOf: ['system.tokens.view', 'system.tokens.create'], available: canCreate, run: () => { setSubmitError(''); setCreating(true); } }]}><Head title="Token API" />
        <NusaPermissionGuard permission="system.tokens.view" fallback={<NusaEmptyState variant="forbidden" title="Akses token tidak tersedia" description="Hak akses Anda telah berubah. Hubungi administrator bila memerlukan akses." />}>
        <NusaPageHeader icon="key" title="Token API" description="Atur akses layanan yang terhubung ke akun Anda." eyebrow="AKUN / INTEGRASI" actions={canCreate && <NusaFormSheet open={creating} onOpenChange={open => { setSubmitError(''); setCreating(open); }} mode="create" title="Buat token API" description="Berikan akses seperlunya kepada layanan yang Anda percaya. Akses dapat dicabut kapan saja." dirty={form.isDirty} pending={form.processing} errors={form.errors} error={submitError} onSubmit={createToken} onDiscard={discard} submitLabel="Buat token" pendingLabel="Membuat token…" trigger={<button type="button" className="primary-button">Buat token <span aria-hidden="true">+</span></button>}>
            <NusaFormField id="token-name" label="Nama token" required description="Gunakan nama yang mudah dikenali, maksimal 80 karakter." error={form.errors.name}>{control => <input {...control} name="name" autoComplete="off" maxLength={80} placeholder="Contoh: Integrasi laporan" value={form.data.name} onChange={event => form.setData('name', event.target.value)} />}</NusaFormField>
            <NusaFormField id="token-abilities" label="Kemampuan" required group description="Pilih sedikitnya satu kemampuan sesuai kebutuhan integrasi." error={abilityError}>{control => <div className="token-capabilities">{availableAbilities.map((ability, index) => <label className="check-label" key={ability}><input id={index === 0 ? control.id : `${control.id}-${index}`} aria-describedby={control['aria-describedby']} aria-invalid={control['aria-invalid']} type="checkbox" name="abilities[]" value={ability} checked={form.data.abilities.includes(ability)} onChange={event => form.setData('abilities', event.target.checked ? [...form.data.abilities, ability] : form.data.abilities.filter(item => item !== ability))} /><span>{labels[ability] ?? ability}</span></label>)}</div>}</NusaFormField>
            <NusaFormField id="duration" label="Masa berlaku" required description="Akses berakhir otomatis setelah masa berlaku habis." error={form.errors.expires_at}>{control => <select {...control} name="duration" value={form.data.days} onChange={event => form.setData('days', event.target.value)}><option value="1">1 hari</option><option value="7">7 hari</option><option value="30">30 hari</option></select>}</NusaFormField>
        </NusaFormSheet>} />
        {flash.issuedToken && <section className="secret-notice" role="status" aria-labelledby="secret-heading"><h2 id="secret-heading">Token berhasil dibuat</h2><p>Simpan token ini di tempat aman. Rahasianya hanya diperlihatkan sekali.</p><label htmlFor="issued-token">Token baru</label><textarea id="issued-token" readOnly value={flash.issuedToken} rows={3} spellCheck={false} autoComplete="off" /><button className="secondary-button" onClick={() => router.flash('issuedToken', null)}>Saya sudah menyimpannya</button></section>}
        {flash.notice && <p className="notice" role="status">{flash.notice}</p>}
        <div className="token-grid list-only">
            <section className="identity-card token-list" aria-labelledby="token-list-heading"><div className="list-heading"><h2 id="token-list-heading" ref={listHeadingRef} tabIndex={-1}>Token Anda</h2><span className="count-badge">{tokens.meta.total}</span></div><p className="muted">Waktu ditampilkan dalam WIB. Mencabut token tidak mengakhiri sesi Web Anda.</p>
                {tokens.data.length === 0 ? <NusaEmptyState title="Belum ada token" description="Token yang Anda buat akan muncul di sini. Rahasia token tidak disimpan dalam daftar ini." /> : <ul className="tokens">{tokens.data.map(token => <li key={token.id}>
                    <div className="token-title"><h3>{token.name}</h3><NusaStatusBadge tone={token.is_expired ? 'warning' : 'success'}>{token.is_expired ? 'Kedaluwarsa' : 'Aktif'}</NusaStatusBadge></div>
                    <p className="token-abilities">{token.abilities.map(item => labels[item] ?? item).join(' · ')}</p><dl className="token-dates"><div><dt>Berlaku hingga</dt><dd>{token.expires_at ? dateLabel(token.expires_at) : 'Tanpa batas waktu'}</dd></div><div><dt>Terakhir dipakai</dt><dd>{dateLabel(token.last_used_at)}</dd></div></dl>
                    {canRevoke && <NusaConfirmDialog open={confirming === token.id} onOpenChange={open => { setRevokeError(''); setConfirming(open ? token.id : null); }} title={`Cabut token ${token.name}?`} description="Akses dengan token ini akan langsung berhenti. Integrasi yang memakainya tidak dapat mengakses akun Anda lagi." confirmLabel="Ya, cabut token" pendingLabel="Mencabut…" pending={revoke.processing} error={revokeError} fallbackFocusRef={listHeadingRef} trigger={<button className="text-button danger-text" aria-label={`Cabut token ${token.name}`}>Cabut token</button>} onConfirm={() => { setRevokeError(''); revoke.delete(route('tokens.destroy', token.id), { preserveScroll: true, onSuccess: () => setConfirming(null), onError: revokeFailed, onHttpException: () => { revokeFailed(); return false; }, onNetworkError: () => { revokeFailed(); return false; } }); }} />}
                </li>)}</ul>}
                {tokens.meta.last_page > 1 && <nav className="pagination" aria-label="Halaman token">{tokens.links.prev ? <Link href={tokens.links.prev} preserveScroll>Sebelumnya</Link> : <span>Sebelumnya</span>}<span>{tokens.meta.current_page} dari {tokens.meta.last_page}</span>{tokens.links.next ? <Link href={tokens.links.next} preserveScroll>Berikutnya</Link> : <span>Berikutnya</span>}</nav>}
            </section>
        </div>
        </NusaPermissionGuard>
    </ApplicationLayout>;
}
