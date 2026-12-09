import { Head, Link, router, usePage } from '@inertiajs/react';
import { Check, CheckCheck, Info } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import NusaPageHeader from '../../Components/NusaPageHeader';
import NusaEmptyState from '../../Components/NusaEmptyState';
import ApplicationLayout from '../../Layouts/ApplicationLayout';
import type { FoundationPageProps, WorkspaceNotification } from '../../Types';

interface NotificationProps extends FoundationPageProps { notifications: { data: WorkspaceNotification[]; meta: { current_page: number; last_page: number; total: number }; links: { prev: string | null; next: string | null } } }

export default function Notifications() {
    const { ui, ziggy, notifications } = usePage<NotificationProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [processing, setProcessing] = useState(false);
    const options = { preserveScroll: true, onStart: () => setProcessing(true), onFinish: () => setProcessing(false), onError: () => toast.error('Notifikasi belum dapat diperbarui.'), onSuccess: () => toast.success('Notifikasi ditandai dibaca.', { id: 'notification-read' }) };
    return <ApplicationLayout title="Notifikasi"><Head title="Notifikasi" /><NusaPageHeader icon="bell" title="Notifikasi" description="Pembaruan dan informasi yang ditujukan untuk akun Anda." eyebrow="AKUN" actions={ui.notifications.unread_count > 0 && <button className="primary-button" disabled={processing} onClick={() => router.post(route('notifications.read-all'), {}, options)}><CheckCheck size={17} />Tandai semua dibaca</button>} />
        <section className="shell-card notification-page"><div className="notification-page-heading"><h2>Semua pemberitahuan</h2><span className="shell-count">{ui.notifications.unread_count} belum dibaca</span></div>
            {notifications.data.length === 0 ? <NusaEmptyState title="Belum ada notifikasi" description="Anda akan melihat pembaruan untuk akun Anda di sini." /> : <ul className="notification-rows">{notifications.data.map(item => <li key={item.id} data-unread={!item.read_at}><span className="notice-type" data-category={item.category}>{item.category === 'success' ? <Check size={19} /> : <Info size={19} />}</span><div className="notification-row-content"><h3>{item.title}{!item.read_at && <span className="unread-label">Baru</span>}</h3><p>{item.message}</p><time dateTime={item.created_at}>{new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Jakarta' }).format(new Date(item.created_at))} WIB</time></div>{!item.read_at ? <button className="secondary-button" disabled={processing} aria-label={`Tandai dibaca: ${item.title}`} onClick={() => router.patch(route('notifications.read', item.id), {}, options)}><Check size={15} /><span>Tandai dibaca</span></button> : <span className="read-label"><CheckCheck size={15} />Dibaca</span>}</li>)}</ul>}
            <div className="notification-pagination"><span>{notifications.meta.total} pemberitahuan</span>{notifications.meta.last_page > 1 && <nav aria-label="Halaman notifikasi">{notifications.links.prev && <Link href={notifications.links.prev}>Sebelumnya</Link>}<span>{notifications.meta.current_page} dari {notifications.meta.last_page}</span>{notifications.links.next && <Link href={notifications.links.next}>Berikutnya</Link>}</nav>}</div>
        </section>
    </ApplicationLayout>;
}
