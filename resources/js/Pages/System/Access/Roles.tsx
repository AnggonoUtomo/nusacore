import { Head, Link, usePage } from '@inertiajs/react';
import { KeyRound, Plus, ShieldCheck, UsersRound } from 'lucide-react';
import { useRef, useState } from 'react';
import { useRoute } from 'ziggy-js';
import NusaDataTable from '../../../Components/NusaDataTable';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaStatCard from '../../../Components/NusaStatCard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import NusaPermissionGuard, { usePermission } from '../../../Components/NusaPermissionGuard';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../../Types';
import type { AccessPreviewData, AccessRole, PermissionOption } from '../../../Types/access';
import type { TablePayload, TableResult } from '../../../Types/tables';
import AccessPreview, { previewQuery } from './AccessPreview';
import RoleEditor from './RoleEditor';
import RoleMatrix from './RoleMatrix';

interface Props extends FoundationPageProps { table: TablePayload<AccessRole>; selectedRole: AccessRole | null; permissionOptions: PermissionOption[]; tableResult: TableResult; accessPreview: AccessPreviewData; summary: { roles: number; permissions: number; assignments: number } }
export default function Roles() {
    const { ziggy, table, selectedRole, permissionOptions, tableResult, summary, accessPreview } = usePage<Props>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [create, setCreate] = useState(false);
    const fallback = useRef<HTMLButtonElement>(null);
    const canCreate = usePermission({ permission: 'system.roles.create' });
    const query = { ...table.state, ...(table.view_id ? { view: table.view_id } : {}) };
    const roleUrl = (id: string) => route('roles.show', { role: id, _query: { ...query, ...previewQuery(accessPreview) } });
    return <ApplicationLayout title="Role & permission" commands={[
        { id: 'roles.create', label: 'Tambah peran', group: 'Halaman ini', icon: 'shield', shortcut: 'n', permission: 'system.roles.create', available: canCreate, run: () => setCreate(true) },
        { id: 'roles.search', label: 'Cari peran', group: 'Halaman ini', icon: 'search', shortcut: '/', run: () => { const toggle = document.querySelector<HTMLButtonElement>('.nusa-data-list [aria-expanded]'); if (toggle?.getAttribute('aria-expanded') === 'false') toggle.click(); requestAnimationFrame(() => document.querySelector<HTMLInputElement>('[data-workspace-search]')?.focus()); } },
    ]}><Head title="Role & permission" /><NusaPermissionGuard permission="system.roles.view"><NusaPageHeader shortcuts={[]} title="Role & permission" description="Kontrol akses berdasarkan peran dan izin." eyebrow="NUSACORE / SISTEM" actions={canCreate && <RoleEditor open={create} onOpenChange={setCreate} fallbackFocusRef={fallback} trigger={<button ref={fallback} type="button" className="primary-button"><Plus size={17} />Tambah peran</button>} />} />
        <AccessPreview preview={accessPreview} url={selectedRole ? route('roles.show', selectedRole.id) : table.routes.index} query={query} />
        <div className="access-shortcuts" aria-label="Pintasan halaman"><span>Pintasan</span>{canCreate && <span><kbd>N</kbd> Tambah peran</span>}<span><kbd>/</kbd> Cari peran</span><span><kbd>?</kbd> Panduan</span></div>
        <div className="access-stat-grid"><NusaStatCard title="Peran" value={summary.roles} description="Termasuk peran yang dilindungi" icon={<ShieldCheck size={18} />} /><NusaStatCard title="Izin" value={summary.permissions} description="Terdaftar dari kode modul" icon={<KeyRound size={18} />} /><NusaStatCard title="Penugasan" value={summary.assignments} description="Pasangan peran dan akun aktif" icon={<UsersRound size={18} />} /></div>
        <div className="access-role-workspace"><NusaDataTable table={table} result={tableResult} tableExport={null} title="Daftar peran" defaultViewLabel="Semua peran" description="Pilih peran untuk melihat izinnya." searchDescription="Cari nama peran" renderCell={(_key, role) => role.name} renderList={roles => <div className="access-role-list">{roles.length ? roles.map(role => <Link key={role.id} href={roleUrl(role.id)} preserveState preserveScroll className="access-role-option" aria-current={selectedRole?.id === role.id ? 'true' : undefined}><span>{role.name}</span>{role.protected && <NusaStatusBadge tone="warning">Dilindungi</NusaStatusBadge>}</Link>) : <p className="field-description">Tidak ada peran yang sesuai. Ubah pencarian atau tambah peran.</p>}</div>} />
            {selectedRole ? <RoleMatrix key={`${selectedRole.id}:${selectedRole.version}`} role={selectedRole} options={permissionOptions} /> : <section className="shell-card access-role-matrix"><h2>Matriks izin</h2><p className="field-description">Pilih atau buat peran untuk mengatur izin.</p></section>}
        </div>
    </NusaPermissionGuard></ApplicationLayout>;
}
