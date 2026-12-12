import { Head, router, usePage } from '@inertiajs/react';
import { Check, CheckCheck } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaDataTable from '../../../Components/NusaDataTable';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import { usePermission } from '../../../Components/NusaPermissionGuard';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps, WorkspaceNotification } from '../../../Types';
import type { TableExport, TablePayload, TableResult } from '../../../Types/tables';

interface NotificationProps extends FoundationPageProps { table: TablePayload<WorkspaceNotification>; tableResult: TableResult; tableExport: TableExport }

export default function Notifications() {
    const { ui, ziggy, impersonation, table, tableResult, tableExport } = usePage<NotificationProps>().props;
    const bulkAllowed = usePermission({ permission: 'system.notifications.bulk_read' });
    const exportAllowed = usePermission({ permission: 'system.notifications.export' });
    const authorizedTable = { ...table, can: { bulk: table.can.bulk && bulkAllowed, export: table.can.export && exportAllowed } };
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [processing, setProcessing] = useState(false);
    const options = { preserveScroll: true, onStart: () => setProcessing(true), onFinish: () => setProcessing(false), onError: () => toast.error('Notifikasi belum dapat diperbarui.'), onSuccess: () => toast.success('Notifikasi ditandai dibaca.', { id: 'notification-read' }), onNetworkError: () => { toast.error('Notifikasi belum dapat diperbarui. Coba lagi.'); return false as const; } };
    return <ApplicationLayout title="Notifikasi" commands={[{ id: 'workspace.search', label: 'Cari notifikasi', group: 'Halaman ini', icon: 'search', shortcut: '/', contexts: ['System/Account/Notifications'], run: () => document.querySelector<HTMLInputElement>('[data-workspace-search]')?.focus() }]}><Head title="Notifikasi" /><NusaPageHeader icon="bell" title="Notifikasi" description="Pembaruan dan informasi yang ditujukan untuk akun Anda." eyebrow="AKUN" actions={!impersonation && ui.notifications.unread_count > 0 && <button className="primary-button" disabled={processing} onClick={() => router.post(route('notifications.read-all'), {}, options)}><CheckCheck size={17} />Tandai semua dibaca</button>} />
        <NusaDataTable table={authorizedTable} title="Semua pemberitahuan" defaultViewLabel="Semua notifikasi" description="Kelola pembaruan untuk akun Anda." searchDescription="Cari pada judul dan pesan" bulkAction={{ label: 'Tandai dibaca', title: 'Tandai pilihan dibaca?', description: 'Setiap notifikasi diperiksa. Pilihan yang tidak tersedia tetap dipertahankan.', confirmLabel: 'Ya, tandai dibaca' }} result={tableResult} tableExport={exportAllowed ? tableExport : null} renderCell={(column, item) => {
            if (column === 'title') return <div className="notification-table-title"><strong>{item.title}</strong><p>{item.message}</p></div>;
            if (column === 'message') return <span className="notification-table-message">{item.message}</span>;
            if (column === 'category') return <NusaStatusBadge tone={item.category === 'success' ? 'success' : item.category === 'warning' ? 'warning' : 'info'}>{({ info: 'Informasi', success: 'Berhasil', warning: 'Perhatian' })[item.category]}</NusaStatusBadge>;
            if (column === 'read_at') return <span className="notification-read-status" data-unread={!item.read_at}>{!item.read_at && <span aria-hidden="true" />}{item.read_at ? 'Sudah dibaca' : 'Belum dibaca'}</span>;
            if (column === 'created_at') return <time className="table-date" dateTime={item.created_at}>{new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'Asia/Jakarta' }).format(new Date(item.created_at))}</time>;
            return null;
        }} rowActions={impersonation ? undefined : item => !item.read_at ? <button className="icon-button" disabled={processing} aria-label={`Tandai dibaca: ${item.title}`} onClick={() => router.patch(route('notifications.read', item.id), {}, options)}><Check size={17} /></button> : <CheckCheck className="table-read-icon" size={17} aria-label="Sudah dibaca" />} />
    </ApplicationLayout>;
}
