import { Head, router, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaEmptyState from '../../../Components/NusaEmptyState';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../../Types';
import type { PermissionOption } from '../../../Types/access';

type Preview = { user: { id: string; name: string }; active: boolean; permissions: PermissionOption[]; roles?: string[] };
export default function Effective() {
    const { preview, modules, ziggy, auth } = usePage<FoundationPageProps & { preview: Preview; modules: string[] }>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const own = preview.user.id === auth.user?.id;
    const module = new URL(ziggy.location).searchParams.get('module') ?? '';
    return <ApplicationLayout title="Pratinjau akses"><Head title="Pratinjau akses" /><NusaPageHeader icon="shield" title={own ? 'Akses saya' : `Akses ${preview.user.name}`} description="Pratinjau dihitung dari peran dan izin terkini. Setiap tindakan tetap diperiksa kembali oleh server." eyebrow="PENGENDALIAN AKSES / PRATINJAU" />
        <section className="identity-card effective-access"><div className="list-heading"><h2>{preview.permissions.length} izin efektif</h2><label>Modul<select value={module} onChange={event => router.get(route(own ? 'access.self' : 'access.preview', own ? undefined : preview.user.id), event.target.value ? { module: event.target.value } : {}, { preserveScroll: true, showProgress: false })}><option value="">Semua modul</option>{modules.map(item => <option key={item} value={item}>{item}</option>)}</select></label></div>
            {!preview.active && <p className="notice">Akun tidak aktif. Tidak ada akses efektif yang dapat digunakan.</p>}
            {preview.roles && <p className="field-description">Peran: {preview.roles.join(', ') || 'Belum ada peran'}.</p>}
            {preview.permissions.length ? <ul className="effective-permissions">{preview.permissions.map(item => <li key={item.id}><div><strong>{item.group} · {item.label}</strong><code>{item.name}</code></div>{item.reasons && <span>{item.reasons.join(', ')}</span>}</li>)}</ul> : <NusaEmptyState title="Tidak ada izin efektif" description="Belum ada izin pada cakupan yang dipilih." />}
        </section>
    </ApplicationLayout>;
}
