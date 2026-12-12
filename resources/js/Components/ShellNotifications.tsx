import { Link, router, usePage } from '@inertiajs/react';
import { Bell, CheckCheck } from 'lucide-react';
import { Popover } from 'radix-ui';
import { useState } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import type { FoundationPageProps } from '../Types';
import { PopoverContent } from './ui/overlays';

export default function ShellNotifications() {
    const { ui, ziggy, impersonation } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [processing, setProcessing] = useState(false);
    const options = { preserveScroll: true, onStart: () => setProcessing(true), onFinish: () => setProcessing(false), onError: () => toast.error('Notifikasi belum dapat diperbarui.') };
    return <Popover.Root><Popover.Trigger asChild><button className="icon-button notification-trigger" aria-label={`Notifikasi, ${ui.notifications.unread_count} belum dibaca`}><Bell size={19} />{!impersonation && ui.notifications.unread_count > 0 && <span className="notification-dot" aria-hidden="true" />}</button></Popover.Trigger>
        <PopoverContent align="end" className="notifications-popover" aria-label="Notifikasi Anda"><div className="notification-popover-heading"><h2>Notifikasi</h2><span className="shell-count">{ui.notifications.unread_count} baru</span></div>
            {!impersonation && ui.notifications.unread_count > 0 && <button className="text-button mark-all" disabled={processing} onClick={() => router.post(route('notifications.read-all'), {}, options)}><CheckCheck size={15} />Tandai semua dibaca</button>}
            {ui.notifications.recent.length === 0 ? <div className="shell-empty"><Bell size={24} /><h3>Belum ada notifikasi</h3><p>Pembaruan untuk akun Anda akan muncul di sini.</p></div> : <ul className="notification-preview">{ui.notifications.recent.map(item => <li key={item.id} data-unread={!item.read_at}><span className="notice-indicator" aria-hidden="true" /><div><h3>{item.title}</h3><p>{item.message}</p>{!impersonation && !item.read_at && <button className="text-button" disabled={processing} onClick={() => router.patch(route('notifications.read', item.id), {}, options)}>Tandai dibaca</button>}</div></li>)}</ul>}
            <Link className="notification-footer-link" href={route('notifications.index')}>Lihat semua notifikasi <span aria-hidden="true">→</span></Link>
        </PopoverContent>
    </Popover.Root>;
}
