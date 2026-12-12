import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowLeft, LockKeyhole } from 'lucide-react';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../../Types';
import { loginTime, loginTone, type LoginLogEntry } from '../../../Types/login-logs';

export default function Show() {
    const { log, backUrl } = usePage<FoundationPageProps & { log: LoginLogEntry; backUrl: string }>().props;
    return <ApplicationLayout title="Detail Log Masuk"><Head title="Detail Log Masuk" /><NusaPermissionGuard permission="system.login_logs.view">
        <NusaPageHeader icon="login" title="Detail Log Masuk" description="Rincian peristiwa autentikasi yang dicatat aplikasi." eyebrow="SISTEM / LOG MASUK" breadcrumbs={[{ label: 'Log Masuk', href: backUrl }, { label: 'Detail' }]} actions={<Link className="secondary-button" href={backUrl}><ArrowLeft size={16} />Kembali ke Log Masuk</Link>} />
        <section className="shell-card login-log-detail"><div className="access-section-heading"><h2>Peristiwa autentikasi</h2><NusaStatusBadge tone={loginTone(log.outcome)}>{log.outcome_label}</NusaStatusBadge></div>
            <dl className="user-page-details"><div><dt>Identitas</dt><dd>{log.identity}</dd></div><div><dt>Waktu (WIB)</dt><dd><time dateTime={log.occurred_at}>{loginTime(log.occurred_at)} WIB</time></dd></div><div><dt>Sumber</dt><dd>{log.source}</dd></div>
                {'ip_address' in log && <><div><dt>IP tersamar</dt><dd>{log.ip_address ?? 'Tidak tersedia'}</dd></div><div><dt>Peramban</dt><dd>{log.user_agent}</dd></div></>}
                <div><dt>Retensi</dt><dd>{log.critical ? 'Dilindungi dari pembersihan otomatis' : 'Mengikuti retensi Log Masuk'}</dd></div><div><dt>ID catatan</dt><dd><code>{log.id}</code></dd></div></dl>
            <p className="field-description"><LockKeyhole size={15} aria-hidden="true" /> Catatan tidak dapat diubah melalui aplikasi. Identitas gagal selalu disamarkan; data sensitif mengikuti izin Anda.</p>
        </section>
    </NusaPermissionGuard></ApplicationLayout>;
}
