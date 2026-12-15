import { router, useForm, usePage } from '@inertiajs/react';
import { Archive, Download, HardDriveDownload, RotateCcw } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import NusaConfirmDialog from '../../../Components/NusaConfirmDialog';
import NusaFormField from '../../../Components/NusaFormField';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';

type BackupRecord = { id: string; kind: string; created_at: string; bytes: number; sha256: string };
export type BackupWorkspace = {
    application: string; timezone: string; schedule: { enabled: boolean; time: string }; worker_active: boolean; upload_limit_mb: number;
    archives: BackupRecord[];
    operations: { id: string; type: string; status: string; created_at: string; finished_at: string | null; message: string }[];
};
const date = (value: string) => new Date(value).toLocaleString('id-ID');
const labels: Record<string, string> = { manual: 'Manual', automatic: 'Otomatis', safety: 'Pengaman restore', import: 'Diunggah', restore: 'Restore', queued: 'Menunggu', running: 'Berjalan', completed: 'Selesai', failed: 'Gagal' };

export default function BackupPanel({ backups, onDirtyChange }: { backups: BackupWorkspace; onDirtyChange: (dirty: boolean) => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const schedule = useForm({ enabled: backups.schedule.enabled, time: backups.schedule.time });
    const manual = useForm({ confirmed: true });
    const restore = useForm({ archive: '', password: '', application: '', confirmed: true });
    const upload = useForm<{ archive: File | null }>({ archive: null });
    const [confirm, setConfirm] = useState<'backup' | 'restore' | null>(null);
    const [selected, setSelected] = useState<BackupRecord | null>(null);
    const [pollMessage, setPollMessage] = useState('');
    const fileRef = useRef<HTMLInputElement>(null);
    const busy = backups.operations.some(row => row.status === 'queued' || row.status === 'running');
    const submitting = manual.processing || restore.processing || upload.processing || schedule.processing;
    const ownSubmit = useUnsavedChanges(schedule.isDirty || Boolean(restore.data.password) || Boolean(upload.data.archive), submitting);
    useEffect(() => { onDirtyChange(schedule.isDirty || Boolean(restore.data.password) || Boolean(upload.data.archive)); }, [schedule.isDirty, restore.data.password, upload.data.archive, onDirtyChange]);
    useEffect(() => {
        if (!busy) return;
        const timer = window.setInterval(() => ownSubmit(() => router.reload({ only: ['backups'],
            onSuccess: () => setPollMessage(''),
            onHttpException: response => { if (response.status === 503) { setPollMessage('Aplikasi sedang dalam pemeliharaan. Status akan diperbarui otomatis; setelah restore selesai Anda perlu masuk kembali.'); return false; } },
            onNetworkError: () => { setPollMessage('Koneksi terputus. Pemeriksaan status akan dicoba kembali.'); return false; },
        })), 5000);
        return () => window.clearInterval(timer);
    }, [busy]);
    const manualError = Object.values(manual.errors)[0];
    const restoreError = Object.values(restore.errors)[0];
    return <div className="backup-panel">
        <div className="access-section-heading"><h2>Backup &amp; Restore</h2><NusaStatusBadge tone="info">Khusus super-system</NusaStatusBadge></div>
        <p className="field-description">Cadangkan database dan berkas media privat dalam arsip terenkripsi. Simpan salinan arsip dan kunci aplikasi secara terpisah di tempat aman. Sesi masuk, token API, antrean dan cache tidak dipulihkan.</p>
        {!backups.worker_active && <p className="settings-readonly" role="status">Penjadwal belum memberikan sinyal terbaru. Permintaan tetap menunggu sampai layanan aktif; hubungi pengelola instalasi.</p>}
        {pollMessage && <p className="settings-readonly" role="status">{pollMessage}</p>}
        <section className="backup-section" aria-labelledby="backup-manual-title"><h3 id="backup-manual-title"><HardDriveDownload size={18} /> Backup manual</h3><p>Buat salinan data saat ini. Proses dijalankan oleh penjadwal dan hasilnya muncul pada riwayat.</p>
            <button className="primary-button" type="button" disabled={busy || submitting} onClick={() => { manual.clearErrors(); setConfirm('backup'); }}><Archive size={16} />Buat backup</button>
        </section>
        <form className="backup-section" onSubmit={event => { event.preventDefault(); ownSubmit(() => schedule.put(route('settings.backups.schedule'), { preserveScroll: true, onSuccess: () => { schedule.setDefaults(); toast.success('Jadwal backup tersimpan.'); } })); }}>
            <h3>Backup otomatis</h3><p>Berjalan setiap hari menurut zona waktu {backups.timezone}. Jika layanan terlambat aktif, jadwal hari ini dijalankan sekali saat layanan kembali tersedia.</p>
            <label className="settings-toggle"><input type="checkbox" checked={schedule.data.enabled} disabled={submitting || busy} onChange={e => schedule.setData('enabled', e.target.checked)} /><span>Aktifkan backup harian</span></label>
            <NusaFormField id="backup-time" label="Jam backup" error={schedule.errors.time}>{control => <input {...control} type="time" required value={schedule.data.time} disabled={submitting || busy} onChange={e => schedule.setData('time', e.target.value)} />}</NusaFormField>
            {Object.values(schedule.errors).length > 0 && <p className="field-error" role="alert">{Object.values(schedule.errors)[0]}</p>}
            <button type="submit" className="primary-button" disabled={!schedule.isDirty || submitting || busy}>{schedule.processing ? 'Menyimpan…' : 'Simpan jadwal'}</button>
        </form>
        <section className="backup-section" aria-labelledby="backup-history-title"><h3 id="backup-history-title">Arsip backup</h3><p>Unduh arsip untuk disimpan di lokasi terpisah. Cadangan pengaman dipertahankan; belum ada penghapusan otomatis.</p>
            {backups.archives.length === 0 ? <p className="field-description">Belum ada arsip. Buat backup manual pertama.</p> : <ul className="backup-records">{backups.archives.map(row => <li key={row.id}>
                <div><strong>{date(row.created_at)}</strong><span>{labels[row.kind] ?? row.kind} · {(row.bytes / 1048576).toLocaleString('id-ID', { maximumFractionDigits: 2 })} MB</span><code title={row.sha256}>{row.id}</code></div>
                <div className="backup-actions"><a className="secondary-button" href={route('settings.backups.download', { archive: row.id })}><Download size={16} />Unduh</a><button type="button" className="secondary-button" disabled={busy || submitting} onClick={() => { setSelected(row); restore.reset(); restore.clearErrors(); restore.setData('archive', row.id); }}><RotateCcw size={16} />Pulihkan</button></div>
            </li>)}</ul>}
        </section>
        <form className="backup-section" onSubmit={event => { event.preventDefault(); ownSubmit(() => upload.post(route('settings.backups.import'), { forceFormData: true, preserveScroll: true, onSuccess: () => { upload.reset(); if (fileRef.current) fileRef.current.value = ''; toast.success('Arsip diperiksa dan ditambahkan.'); } })); }}>
            <h3>Unggah arsip dari penyimpanan lain</h3><p>Gunakan berkas .ncb dari aplikasi, versi kode dan kunci aplikasi yang sama. Batas unggahan server saat ini: {backups.upload_limit_mb} MB.</p>
            <NusaFormField id="backup-upload" label="Berkas backup terenkripsi" error={Object.values(upload.errors)[0]}>{control => <input {...control} ref={fileRef} type="file" accept=".ncb" disabled={busy || submitting} onChange={e => upload.setData('archive', e.target.files?.[0] ?? null)} />}</NusaFormField>
            {upload.progress && <p role="status">Mengunggah {upload.progress.percentage}%</p>}<button className="secondary-button" type="submit" disabled={!upload.data.archive || busy || submitting}>{upload.processing ? 'Memeriksa…' : 'Unggah dan periksa arsip'}</button>
        </form>
        {selected && <form className="backup-section backup-restore" onSubmit={event => { event.preventDefault(); restore.clearErrors(); setConfirm('restore'); }}>
            <h3>Pulihkan backup {date(selected.created_at)}</h3><p>Data aktif akan diganti. Aplikasi masuk pemeliharaan sementara dan membuat cadangan pengaman terlebih dahulu. Setelah selesai, seluruh pengguna harus masuk kembali. Restore hanya dijalankan manual.</p>
            <NusaFormField id="restore-application" label={`Ketik ${backups.application} untuk melanjutkan`} error={restore.errors.application}>{control => <input {...control} autoComplete="off" required value={restore.data.application} onChange={e => restore.setData('application', e.target.value)} />}</NusaFormField>
            <NusaFormField id="restore-password" label="Kata sandi Anda saat ini" error={restore.errors.password}>{control => <input {...control} type="password" autoComplete="current-password" required value={restore.data.password} onChange={e => restore.setData('password', e.target.value)} />}</NusaFormField>
            <div className="backup-actions"><button type="button" className="secondary-button" disabled={restore.processing} onClick={() => { restore.reset(); setSelected(null); }}>Batal</button><button className="danger-button" type="submit" disabled={busy || submitting || restore.data.application !== backups.application || !restore.data.password}>Lanjutkan restore</button></div>
        </form>}
        <section className="backup-section" aria-labelledby="backup-operations-title"><h3 id="backup-operations-title">Riwayat proses</h3>{backups.operations.length === 0 ? <p className="field-description">Belum ada proses backup atau restore.</p> : <ul className="backup-records">{backups.operations.map(row => <li key={row.id}><div><strong>{labels[row.type] ?? row.type} · {date(row.created_at)}</strong><span>{row.message}</span></div><NusaStatusBadge tone={row.status === 'failed' ? 'danger' : row.status === 'completed' ? 'success' : 'info'}>{labels[row.status] ?? row.status}</NusaStatusBadge></li>)}</ul>}</section>
        <NusaConfirmDialog open={confirm === 'backup'} onOpenChange={open => { if (!open) setConfirm(null); }} title="Buat backup sekarang?" description="Database dan media privat saat ini akan disalin ke arsip terenkripsi. Pastikan ruang penyimpanan mencukupi." confirmLabel="Ya, buat backup" severity="info" pending={manual.processing} error={manualError} onConfirm={() => manual.post(route('settings.backups.create'), { preserveScroll: true, onSuccess: () => { setConfirm(null); toast.success('Backup masuk antrean.'); } })} />
        <NusaConfirmDialog open={confirm === 'restore'} onOpenChange={open => { if (!open) setConfirm(null); }} title="Ganti data aktif dengan backup ini?" description="Perubahan setelah waktu backup akan diganti. Cadangan pengaman dibuat dahulu, aplikasi masuk pemeliharaan dan seluruh sesi masuk dicabut. Tindakan ini hanya dilakukan setelah konfirmasi Anda." confirmLabel="Ya, pulihkan data" pending={restore.processing} error={restoreError} onConfirm={() => ownSubmit(() => restore.post(route('settings.backups.restore'), { preserveScroll: true, onSuccess: () => { setConfirm(null); restore.reset(); setSelected(null); toast.success('Restore masuk antrean. Aplikasi akan menjalani pemeliharaan.'); }, onFinish: () => restore.setData('password', '') }))} />
    </div>;
}
