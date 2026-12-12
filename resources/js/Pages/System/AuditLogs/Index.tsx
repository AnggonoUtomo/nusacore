import { Head, router, usePage } from '@inertiajs/react';
import { Activity, FilePenLine, ShieldAlert } from 'lucide-react';
import { useRef, useState } from 'react';
import { useRoute } from 'ziggy-js';
import NusaDataTable from '../../../Components/NusaDataTable';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaStatCard from '../../../Components/NusaStatCard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../../Types';
import { auditTime, type AuditLogDetail, type AuditLogEntry } from '../../../Types/audit-logs';
import type { TableExport, TablePayload } from '../../../Types/tables';

export default function Index() {
    const { table, tableExport, summary, detail, ziggy } = usePage<FoundationPageProps & { table: TablePayload<AuditLogEntry>; tableExport: TableExport; summary: { activities: number; changes: number; sensitive: number }; detail: AuditLogDetail | null }>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [exportOpen, setExportOpen] = useState(false);
    const detailTrigger = useRef<HTMLElement | null>(null);
    const query = { ...table.state, ...(table.view_id ? { view: table.view_id } : {}), ...(tableExport ? { export: tableExport.id } : {}) };
    const closeDetail = () => router.get(route('audit-logs.index'), query, { only: ['detail'], replace: true, preserveState: true, preserveScroll: true });
    return <ApplicationLayout title="Log Audit" commands={[
        { id: 'audit-logs.search', label: 'Cari Log Audit', group: 'Halaman ini', icon: 'search', shortcut: '/', run: () => document.querySelector<HTMLInputElement>('[data-workspace-search]')?.focus() },
        { id: 'audit-logs.export', label: 'Ekspor Log Audit', group: 'Halaman ini', icon: 'audit', shortcut: 'e', permission: 'system.audit.export', available: table.can.export, run: () => setExportOpen(true) },
    ]}><Head title="Log Audit" /><NusaPermissionGuard permission="system.audit.view">
        <NusaPageHeader icon="audit" title="Log Audit" description="Jejak perubahan dan tindakan kritis." eyebrow="NUSACORE / SISTEM" actions={table.can.export && <button type="button" className="primary-button" onClick={() => setExportOpen(true)}>Ekspor audit</button>} shortcuts={[{ keys: '/', label: 'Cari aktivitas' }, ...(table.can.export ? [{ keys: 'E', label: 'Ekspor log' }] : []), { keys: '?', label: 'Panduan' }]} />
        <div className="access-stat-grid"><NusaStatCard title="Aktivitas" value={summary.activities} description="30 hari terakhir" icon={<Activity size={18} />} /><NusaStatCard title="Perubahan data" value={summary.changes} description="Buat, ubah dan hapus · 30 hari terakhir" icon={<FilePenLine size={18} />} /><NusaStatCard title="Tindakan sensitif" value={summary.sensitive} description="Dilindungi dari retensi otomatis" icon={<ShieldAlert size={18} />} /></div>
        <NusaDataTable exportMenu={{ open: exportOpen, onOpenChange: setExportOpen }} title="Riwayat Log Audit" defaultViewLabel="Semua Log Audit" description="Catatan hanya dapat dibaca. Gunakan Lihat perubahan untuk meninjau rincian aman." searchDescription="Cari kejadian, nama aktor, modul atau subjek" table={table} tableExport={tableExport} result={null} renderCell={(key, row) => key === 'created_at' ? <time dateTime={row.created_at}>{auditTime(row.created_at)}</time> : key === 'event' ? <span className="audit-event-label">{row.event}{row.impersonation && <NusaStatusBadge tone="warning">Impersonasi</NusaStatusBadge>}</span> : String(row[key as keyof AuditLogEntry] ?? '—')} rowActions={row => <button type="button" className="text-button" onClick={event => { detailTrigger.current = event.currentTarget; router.get(route('audit-logs.index'), { ...query, detail: row.id }, { only: ['detail'], preserveState: true, preserveScroll: true }); }} aria-label={`Lihat perubahan: ${row.event}, ${auditTime(row.created_at)} WIB`}>Lihat perubahan</button>} />
        <NusaFormSheet open={!!detail} onOpenChange={open => { if (!open) closeDetail(); }} mode="view" presentation="dialog" title={detail?.event ?? 'Detail Log Audit'} description="Rincian audit aman; catatan tidak dapat disunting." fallbackFocusRef={detailTrigger} onSubmit={() => {}} onDiscard={() => {}}>
            {detail && <div className="audit-detail"><dl className="user-page-details"><div><dt>Waktu (WIB)</dt><dd><time dateTime={detail.created_at}>{auditTime(detail.created_at)} WIB</time></dd></div><div><dt>Modul</dt><dd>{detail.module}</dd></div><div><dt>Aktor asli</dt><dd>{detail.original_actor}</dd></div><div><dt>Aktor efektif</dt><dd>{detail.effective_actor}</dd></div><div><dt>Subjek</dt><dd>{detail.subject}{detail.subject_id && <small className="audit-id">{detail.subject_id}</small>}</dd></div><div><dt>Sumber</dt><dd>{detail.source}</dd></div></dl>
                {detail.actors_differ && <p className="field-description">Dua aktor berbeda tercatat. Aktor asli memulai tindakan; aktor efektif adalah akun yang digunakan.</p>}
                {detail.impersonation && <p className="field-description">Konteks impersonasi tercatat{detail.session_id ? ` pada sesi ${detail.session_id}` : ''}.</p>}
                <section className="audit-changes" aria-label="Perubahan aman"><h3>Perubahan tercatat</h3>{detail.changes.length ? <dl>{detail.changes.map(change => <div key={change.label}><dt>{change.label}</dt><dd><span>{change.before}</span><span aria-label="menjadi"> → </span><strong>{change.after}</strong></dd></div>)}</dl> : <p>Rincian perubahan tidak tersedia untuk ditampilkan secara aman pada kejadian ini.</p>}</section>
                <p className="field-description">{detail.critical ? 'Catatan ini dilindungi dari pembersihan otomatis.' : 'Catatan operasional mengikuti retensi audit biasa.'} Rahasia dan isi pribadi disamarkan.</p><p className="field-description audit-id">ID catatan: {detail.id}</p>
            </div>}
        </NusaFormSheet>
    </NusaPermissionGuard></ApplicationLayout>;
}
