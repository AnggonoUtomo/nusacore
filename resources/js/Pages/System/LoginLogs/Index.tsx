import { Head, Link, usePage } from '@inertiajs/react';
import { LogIn, ShieldAlert, Users } from 'lucide-react';
import { useState } from 'react';
import { useRoute } from 'ziggy-js';
import NusaDataTable from '../../../Components/NusaDataTable';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaStatCard from '../../../Components/NusaStatCard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../../Types';
import { loginTime, loginTone, type LoginLogEntry } from '../../../Types/login-logs';
import type { TableExport, TablePayload } from '../../../Types/tables';

export default function Index() {
    const { table, tableExport, summary, ziggy } = usePage<FoundationPageProps & { table: TablePayload<LoginLogEntry>; tableExport: TableExport; summary: { success: number; failure: number; users: number } }>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [exportOpen, setExportOpen] = useState(false);
    const sensitive = table.columns.some(c => c.key === 'ip_address');
    return <ApplicationLayout title="Log Masuk" commands={[
        { id: 'login-logs.search', label: 'Cari Log Masuk', group: 'Halaman ini', icon: 'search', shortcut: '/', run: () => document.querySelector<HTMLInputElement>('[data-workspace-search]')?.focus() },
        { id: 'login-logs.export', label: 'Ekspor Log Masuk', group: 'Halaman ini', icon: 'login', shortcut: 'e', permission: 'system.login_logs.export', available: table.can.export, run: () => setExportOpen(true) },
    ]}><Head title="Log Masuk" /><NusaPermissionGuard permission="system.login_logs.view">
        <NusaPageHeader icon="login" title="Log Masuk" description="Riwayat autentikasi dan percobaan akses." eyebrow="NUSACORE / SISTEM" shortcuts={[{ keys: '/', label: 'Cari log' }, ...(table.can.export ? [{ keys: 'E', label: 'Ekspor log' }] : []), { keys: '?', label: 'Panduan' }]} />
        <div className="access-stat-grid"><NusaStatCard title="Masuk berhasil" value={summary.success} description="30 hari terakhir" icon={<LogIn size={18} />} /><NusaStatCard title="Masuk gagal" value={summary.failure} description="Gagal dan diblokir · 30 hari terakhir" icon={<ShieldAlert size={18} />} /><NusaStatCard title="Pengguna unik" value={summary.users} description="Berhasil masuk · 30 hari terakhir" icon={<Users size={18} />} /></div>
        <NusaDataTable exportMenu={{ open: exportOpen, onOpenChange: setExportOpen }} title="Riwayat Log Masuk" defaultViewLabel="Semua Log Masuk" description={`Catatan hanya dapat dibaca. Klik waktu untuk rincian. ${sensitive ? 'IP tersamar dan keluarga peramban sesuai data yang dicatat.' : 'IP dan peramban memerlukan izin tersendiri.'}`} searchDescription={sensitive ? 'Cari nama, identitas tersamar atau IP tersamar' : 'Cari nama atau identitas tersamar'} table={table} tableExport={tableExport} result={null} renderCell={(key, row) => key === 'occurred_at' ? <Link className="login-log-time" href={route('login-logs.show', { log: row.id, _query: { ...table.state, ...(table.view_id ? { view: table.view_id } : {}) } })} aria-label={`Lihat rincian ${row.outcome_label}, ${loginTime(row.occurred_at)} WIB`}><time dateTime={row.occurred_at}>{loginTime(row.occurred_at)}</time></Link> : key === 'outcome' ? <NusaStatusBadge tone={loginTone(row.outcome)}>{row.outcome_label}</NusaStatusBadge> : key === 'identity' ? <span className="login-log-identity">{row.identity}</span> : String(row[key as keyof LoginLogEntry] ?? '—')} />
    </NusaPermissionGuard></ApplicationLayout>;
}
