import { Head, useForm, usePage } from '@inertiajs/react';
import { Clock3, Layers3, Save, Settings2, SlidersHorizontal } from 'lucide-react';
import { useEffect, useRef, useState, type RefObject } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import NusaFormField from '../../../Components/NusaFormField';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaStatCard from '../../../Components/NusaStatCard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import { focusFirstInvalid } from '../../../Support/FormNavigation';
import type { FoundationPageProps } from '../../../Types';
import type { SettingValue, SettingsWorkspace } from '../../../Types/settings';

import BackupPanel, { type BackupWorkspace } from './BackupPanel';
import EmailPanel, { type EmailWorkspace } from './EmailPanel';

type DraftValue = SettingValue;
function SettingsForm({ settings, backups, email, group, formRef, onGroupChange }: { backups: BackupWorkspace | null; email: EmailWorkspace | null; settings: SettingsWorkspace; group: string; formRef: RefObject<HTMLFormElement | null>; onGroupChange: (group: string) => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const definitions = settings.definitions.filter(d => d.group === group);
    const canUpdate = !['backup', 'email'].includes(group) && (group === 'features' ? settings.canUpdateFeatures : settings.canUpdate);
    const initial = Object.fromEntries(definitions.filter(d => d.editable).map(d => [d.key, d.type === 'integer_array' ? (settings.values[d.key] as number[]).join(', ') : settings.values[d.key]]));
    const form = useForm({ group, version: settings.version, values: initial as Record<string, DraftValue> });
    const [mounted, setMounted] = useState(false), [error, setError] = useState('');
    const [auxiliaryDirty, setAuxiliaryDirty] = useState(false);
    useEffect(() => setMounted(true), []);
    useEffect(() => { if (!form.processing && Object.keys(form.errors).length) focusFirstInvalid(formRef.current); }, [form.errors, form.processing, formRef]);
    const ownSubmit = useUnsavedChanges(form.isDirty, form.processing);
    const changeGroup = (next: string) => {
        if (form.processing || next === group) return;
        if ((form.isDirty || auxiliaryDirty) && !window.confirm('Perubahan belum disimpan. Pindah kelompok dan buang perubahan?')) return;
        onGroupChange(next);
    };
    const submit = () => {
        if (!canUpdate || !mounted || form.processing) return;
        setError('');
        form.transform(data => ({ ...data, values: Object.fromEntries(definitions.filter(d => d.editable).map(d => {
            const value = data.values[d.key];
            return [d.key, d.type === 'integer' && typeof value === 'string' && /^\d+$/.test(value) ? Number(value)
                : d.type === 'integer_array' && typeof value === 'string' ? value.split(',').map(part => /^\d+$/.test(part.trim()) ? Number(part.trim()) : part.trim()) : value];
        })) }));
        ownSubmit(() => form.put(route('settings.update'), { preserveScroll: true,
            onSuccess: () => { form.setDefaults(); toast.success('Pengaturan berhasil disimpan.'); },
            onError: errors => { setError(errors.version ?? errors.group ?? Object.values(errors)[0] ?? 'Pengaturan belum tersimpan.'); },
            onNetworkError: () => { setError('Koneksi terputus. Isian belum tersimpan; coba kembali.'); return false; },
        }));
    };
    const value = (key: string) => form.data.values[key] ?? settings.values[key];
    return <div className="settings-workspace"><nav className="shell-card settings-groups" aria-label="Kelompok pengaturan">{Object.entries(settings.groups).map(([key, label]) => <button type="button" key={key} aria-current={key === group ? 'page' : undefined} disabled={form.processing || !mounted} onClick={() => changeGroup(key)}><SlidersHorizontal size={16} /><span>{label}</span><small>{settings.definitions.filter(d => d.group === key).length}</small></button>)}{backups && <button type="button" aria-current={group === 'backup' ? 'page' : undefined} disabled={form.processing || !mounted} onClick={() => changeGroup('backup')}><SlidersHorizontal size={16} /><span>Backup &amp; Restore</span><small>{backups.archives.length}</small></button>}{email && <button type="button" aria-current={group === 'email' ? 'page' : undefined} disabled={form.processing || !mounted} onClick={() => changeGroup('email')}><SlidersHorizontal size={16} /><span>Email &amp; Aktivasi</span></button>}</nav>
        <section className="shell-card settings-editor">{group === 'email' && email ? <EmailPanel key={email.version} email={email} onDirtyChange={setAuxiliaryDirty} /> : group === 'backup' && backups ? <BackupPanel backups={backups} onDirtyChange={setAuxiliaryDirty} /> : <><div className="access-section-heading"><h2>{settings.groups[group]}</h2><NusaStatusBadge tone={canUpdate ? 'info' : 'neutral'}>{canUpdate ? 'Dapat diubah' : 'Hanya baca'}</NusaStatusBadge></div><p className="field-description">Nilai diperiksa sesuai tipe dan perubahan dicatat pada log audit. {group === 'features' ? 'Fitur aktif tetap memerlukan hak akses pengguna.' : 'Simpan perubahan untuk menerapkannya pada permintaan berikutnya.'}</p>
            {group === 'features' && <div className="settings-feature-summary"><NusaStatusBadge tone="success">{settings.summary.features_enabled} aktif</NusaStatusBadge><NusaStatusBadge tone="neutral">{settings.summary.features_disabled} nonaktif</NusaStatusBadge></div>}
            {!canUpdate && <p className="settings-readonly">Anda dapat meninjau kelompok ini. Perubahan memerlukan izin administrator.</p>}
            <form ref={formRef} onSubmit={event => { event.preventDefault(); submit(); }} aria-busy={form.processing} noValidate>
                <fieldset className="settings-fields" disabled={!canUpdate || form.processing || !mounted}>{definitions.map(d => <NusaFormField key={d.key} id={`setting-${d.key.replaceAll('.', '-')}`} label={d.label} description={d.description} error={(form.errors as Record<string, string>)[`values.${d.key}`]}>{control => <>
                    {d.type === 'boolean' ? <label className="settings-toggle"><input {...control} name={d.key} type="checkbox" checked={value(d.key) === true} disabled={!d.editable || !canUpdate || form.processing || !mounted} onChange={e => form.setData('values', { ...form.data.values, [d.key]: e.target.checked })} /><span>{!d.editable ? 'Selalu aktif · dilindungi' : value(d.key) === true ? 'Aktif' : 'Nonaktif'}</span></label>
                    : d.type === 'enum' ? <select {...control} name={d.key} value={String(value(d.key))} disabled={!d.editable} onChange={e => form.setData('values', { ...form.data.values, [d.key]: e.target.value })}>{Object.entries(d.options).map(([key, label]) => <option key={key} value={key}>{label}</option>)}</select>
                    : <input {...control} name={d.key} type="text" inputMode={d.type === 'integer' ? 'numeric' : 'text'} value={String(value(d.key))} maxLength={100} onChange={e => form.setData('values', { ...form.data.values, [d.key]: e.target.value })} />}
                    {group === 'features' && <p className="field-description">Status efektif: {settings.features[d.key.slice(9)]?.enabled ? 'aktif' : 'nonaktif'} · modul {settings.features[d.key.slice(9)]?.module}</p>}
                </>}</NusaFormField>)}</fieldset>
                {group === 'appearance' && <div className="settings-preview" data-preview-theme={String(value('ui.theme'))} aria-label="Pratinjau tampilan"><span>Pratinjau bawaan aplikasi</span><strong>{(settings.definitions.find(d => d.key === 'ui.accent')?.options as Record<string, string>)[String(value('ui.accent'))]}</strong><span className="accent-swatch settings-preview-accent" data-accent={String(value('ui.accent'))}>Contoh tindakan</span><p>Preferensi pribadi Anda tetap berlaku pada halaman ini.</p></div>}
                {group === 'tables' && <div className="settings-table-preview" aria-label="Pratinjau tabel"><strong>Pratinjau perilaku tabel</strong><p>Pencarian: minimal {String(value('ui.table.search_min_chars'))} karakter, jeda {String(value('ui.table.search_debounce_ms'))} ms.</p><p>{String(value('ui.table.page_size_default'))} baris per halaman · pilihan {String(value('ui.table.page_size_options'))}{value('ui.table.show_total_records') === true ? ' · total baris ditampilkan' : ''}.</p></div>}
                {error && <div className="field-error" role="alert"><p>{error}</p>{form.errors.version && <a className="text-button" href={route('settings.index')}>Muat ulang pengaturan</a>}</div>}
                <div className="settings-footer"><p role="status">{form.processing ? 'Menyimpan pengaturan…' : form.isDirty ? 'Perubahan belum disimpan' : 'Tidak ada perubahan yang belum disimpan'}</p>{canUpdate && <div><button type="button" className="secondary-button" disabled={!form.isDirty || form.processing || !mounted} onClick={() => { form.reset(); form.clearErrors(); setError(''); }}>Batalkan perubahan</button><button type="submit" className="primary-button" disabled={form.processing || !form.isDirty || !mounted}><Save size={16} />{form.processing ? 'Menyimpan…' : 'Simpan perubahan'}</button></div>}</div>
                <noscript>Aktifkan JavaScript untuk mengubah pengaturan.</noscript>
            </form>
        </>}</section></div>;
}

export default function Index() {
    const { settings, backups, email } = usePage<FoundationPageProps & { settings: SettingsWorkspace; backups: BackupWorkspace | null; email: EmailWorkspace | null }>().props;
    const { url } = usePage();
    const section = new URLSearchParams(url.split('?')[1]).get('section');
    const [group, setGroup] = useState(section === 'backup' && backups ? 'backup' : section === 'email' && email ? 'email' : 'appearance');
    const formRef = useRef<HTMLFormElement>(null);
    const canUpdate = !['backup', 'email'].includes(group) && (group === 'features' ? settings.canUpdateFeatures : settings.canUpdate);
    const lastChanged = settings.summary.updated_at ? new Date(settings.summary.updated_at).toLocaleString('id-ID', { timeZone: 'Asia/Jakarta', day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' }) : 'Belum diubah';
    return <ApplicationLayout title="Pengaturan Global" commands={[{ id: 'settings.save', label: 'Simpan pengaturan', group: 'Halaman ini', icon: 'settings', shortcut: 'ctrl+s', available: canUpdate, permission: group === 'features' ? 'system.features.update' : 'system.settings.update', run: () => formRef.current?.requestSubmit() }]}><Head title="Pengaturan Global" /><NusaPermissionGuard permission="system.settings.view">
        <NusaPageHeader icon="settings" title="Pengaturan Global" description="Konfigurasi terpusat yang tervalidasi." eyebrow="NUSACORE / SISTEM" shortcuts={[...(canUpdate ? [{ keys: 'Ctrl S', label: 'Simpan pengaturan' }] : []), { keys: '?', label: 'Panduan' }]} />
        <div className="access-stat-grid"><NusaStatCard title="Kelompok pengaturan" value={settings.summary.groups} description="Dikelompokkan menurut kebutuhan" icon={<Layers3 size={18} />} /><NusaStatCard title="Nilai terkelola" value={settings.summary.settings} description="Terdaftar dan bertipe dari kode" icon={<Settings2 size={18} />} /><NusaStatCard title="Perubahan terakhir" value={lastChanged} description="Waktu Indonesia Barat (WIB)" icon={<Clock3 size={18} />} /></div>
        <SettingsForm key={`${group}:${settings.version}`} settings={settings} backups={backups} email={email} group={group} formRef={formRef} onGroupChange={setGroup} />
    </NusaPermissionGuard></ApplicationLayout>;
}
