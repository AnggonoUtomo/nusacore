import { Head, Link, router, usePage } from '@inertiajs/react';
import { Eye, Plus, UserCheck, UserRoundX, Users, Archive } from 'lucide-react';
import { useRoute } from 'ziggy-js';
import NusaAvatar from '../../../Components/NusaAvatar';
import NusaDataTable from '../../../Components/NusaDataTable';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaStatCard from '../../../Components/NusaStatCard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import NusaPermissionGuard, { usePermission } from '../../../Components/NusaPermissionGuard';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../../Types';
import type { TablePayload, TableResult, TableExport } from '../../../Types/tables';
import { userDate, type ManagedUser } from '../../../Types/users';
import UserActions from './UserActions';

interface Props extends FoundationPageProps { table: TablePayload<ManagedUser>; tableResult: TableResult; tableExport: TableExport; summary: { total: number; active: number; inactive: number; deleted: number } }
export default function Index() {
    const { ziggy, table, tableResult, tableExport, summary } = usePage<Props>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const query = { ...table.state, ...(table.view_id ? { view: table.view_id } : {}) };
    const detailUrl = (id: string) => route('users.show', { user: id, _query: query });
    const createUrl = route('users.create', { _query: query });
    const canCreate = usePermission({ permission: 'system.users.create' });
    const bulk = usePermission({ allOf: ['system.users.update', 'system.users.bulk_update'] });
    const exp = usePermission({ permission: 'system.users.export' });
    return <ApplicationLayout title="Pengguna" commands={[
        { id: 'users.create', label: 'Tambah pengguna', group: 'Halaman ini', icon: 'users', shortcut: 'n', permission: 'system.users.create', available: canCreate, run: () => router.visit(createUrl) },
        { id: 'users.search', label: 'Cari pengguna', group: 'Halaman ini', icon: 'search', shortcut: '/', run: () => document.querySelector<HTMLInputElement>('[data-workspace-search]')?.focus() },
    ]}><Head title="Pengguna" /><NusaPermissionGuard permission="system.users.view">
        <NusaPageHeader icon="users" title="Pengguna" description="Kelola identitas dan akses akun organisasi Anda." eyebrow="SISTEM / PENGGUNA" actions={canCreate && <Link className="primary-button" href={createUrl}><Plus size={17} />Tambah pengguna</Link>} />
        <div className="user-stat-grid"><NusaStatCard title="Total pengguna" value={summary.total} description="Akun yang belum terhapus" icon={<Users size={18} />} /><NusaStatCard title="Aktif" value={summary.active} description="Dapat mengakses aplikasi" icon={<UserCheck size={18} />} /><NusaStatCard title="Nonaktif" value={summary.inactive} description="Akses akun dihentikan" icon={<UserRoundX size={18} />} /><NusaStatCard title="Terhapus" value={summary.deleted} description="Dapat dipulihkan kembali" icon={<Archive size={18} />} /></div>
        <NusaDataTable table={{ ...table, can: { bulk: table.can.bulk && bulk, export: table.can.export && exp } }} title="Daftar pengguna" defaultViewLabel="Semua pengguna" description="Cari nama atau email, lalu kelola akun sesuai hak akses." searchDescription="Cari nama atau email" result={tableResult} tableExport={exp ? tableExport : null} bulkAction={{ label: 'Nonaktifkan', title: 'Nonaktifkan pengguna pilihan?', description: 'Akun sendiri dan administrator aktif terakhir dilindungi. Hasil setiap baris akan ditampilkan.', confirmLabel: 'Ya, nonaktifkan pilihan' }} renderCell={(key, user) => {
            if (key === 'name') return <Link className="user-table-identity" href={detailUrl(user.id)}><NusaAvatar name={user.name} src={user.avatar_url ?? undefined} size="small" /><strong>{user.name}</strong></Link>;
            if (key === 'email') return <span className="user-email">{user.email}</span>;
            if (key === 'is_active') return <NusaStatusBadge tone={user.deleted_at ? 'warning' : user.is_active ? 'success' : 'neutral'}>{user.deleted_at ? 'Terhapus' : user.is_active ? 'Aktif' : 'Nonaktif'}</NusaStatusBadge>;
            if (key === 'created_at') return <time className="table-date" dateTime={user.created_at ?? undefined}>{userDate(user.created_at)}</time>;
            return null;
        }} rowActions={user => <div className="user-actions"><Link className="icon-button" href={detailUrl(user.id)} aria-label={`Lihat ${user.name}`}><Eye size={17} /></Link><UserActions key={user.version} user={user} editUrl={route('users.edit', { user: user.id, _query: query })} /></div>} />
    </NusaPermissionGuard></ApplicationLayout>;
}
