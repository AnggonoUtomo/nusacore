import { Head, Link, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import NusaDataTable from '../../../Components/NusaDataTable';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../../Types';
import type { PermissionOption } from '../../../Types/access';
import type { TablePayload } from '../../../Types/tables';

export default function Permissions() {
    const { table, ziggy } = usePage<FoundationPageProps & { table: TablePayload<PermissionOption> }>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    return <ApplicationLayout title="Izin" commands={[{ id: 'permissions.search', label: 'Cari izin', group: 'Halaman ini', icon: 'search', shortcut: '/', run: () => document.querySelector<HTMLInputElement>('[data-workspace-search]')?.focus() }]}><Head title="Izin" /><NusaPermissionGuard permission="system.permissions.view">
        <NusaPageHeader icon="key" title="Izin" description="Definisi izin berasal dari kode. Gunakan peran untuk mengelompokkan akses." eyebrow="SISTEM / PENGENDALIAN AKSES" actions={<Link className="secondary-button" href={route('access.self')}>Pratinjau akses saya</Link>} />
        <NusaDataTable title="Daftar izin" defaultViewLabel="Semua izin" description="Izin lama yang tidak lagi terdaftar tetap dipertahankan dan tidak dapat ditambahkan ke peran baru." searchDescription="Cari kunci izin" table={table} result={null} tableExport={null} renderCell={(key, item) => key === 'registered' ? <NusaStatusBadge tone={item.registered ? 'success' : 'warning'}>{item.registered ? 'Terdaftar' : 'Izin lama'}</NusaStatusBadge> : key === 'name' ? <code className="permission-key">{item.name}</code> : String(item[key as keyof PermissionOption] ?? '—')} />
    </NusaPermissionGuard></ApplicationLayout>;
}
