import { Head, usePage } from '@inertiajs/react';
import { Boxes, KeyRound, Layers } from 'lucide-react';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaStatCard from '../../../Components/NusaStatCard';
import NusaDataTable from '../../../Components/NusaDataTable';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import type { FoundationPageProps } from '../../../Types';
import type { TablePayload } from '../../../Types/tables';

type Module = { id: string; name: string; key: string; namespace: string; version: string; status: string; permissions: number; dependencies: string };

export default function Index() {
    const { table, summary } = usePage<FoundationPageProps & { table: TablePayload<Module>; summary: { modules: number; permissions: number; synced: number; namespaces: number } }>().props;
    return <ApplicationLayout title="Registri Modul" commands={[{ id: 'modules.search', label: 'Cari modul', group: 'Halaman ini', icon: 'search', shortcut: '/', run: () => document.querySelector<HTMLInputElement>('[data-workspace-search]')?.focus() }]}><Head title="Registri Modul" />
        <NusaPageHeader icon="modules" title="Registri Modul" description="Inventaris modul berbasis kode dan integrasi." eyebrow="NUSACORE / SISTEM" />
        <div className="access-stat-grid"><NusaStatCard title="Modul terdaftar" value={summary.modules} description="Definisi nyata dari kode aplikasi" icon={<Boxes size={18} />} /><NusaStatCard title="Izin terdaftar" value={summary.permissions} description={summary.synced + ' tersinkronisasi di basis data'} icon={<KeyRound size={18} />} /><NusaStatCard title="Ruang nama" value={summary.namespaces} description="Pengelompokan modul aplikasi" icon={<Layers size={18} />} /></div>
        <p className="field-description">Sumber kebenaran adalah kode. Modul dan dependensi diubah melalui pengembangan yang disetujui; halaman ini tidak memasang atau mengaktifkan plugin.</p>
        <NusaDataTable title="Modul terdaftar" defaultViewLabel="Semua modul" description="Ruang nama dapat mengikuti kebutuhan aplikasi, seperti Academic, Laboratory atau Finance." searchDescription="Cari nama, kunci atau ruang nama modul" table={table} result={null} tableExport={null} renderCell={(key, row) => key === 'status' ? <NusaStatusBadge tone={row.status === 'Aktif' ? 'success' : 'warning'}>{row.status}</NusaStatusBadge> : key === 'name' ? <div><strong>{row.name}</strong><small className="module-key">{row.key}</small></div> : String(row[key as keyof Module] ?? '')} />
    </ApplicationLayout>;
}
