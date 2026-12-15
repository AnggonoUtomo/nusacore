import { Head, useForm, usePage } from '@inertiajs/react';
import { CheckCircle2, ShieldAlert, UsersRound } from 'lucide-react';
import { useRoute } from 'ziggy-js';
import NusaDataTable from '../../../Components/NusaDataTable';
import NusaFormField from '../../../Components/NusaFormField';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaStatCard from '../../../Components/NusaStatCard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';
import type { TablePayload } from '../../../Types/tables';

type Session = { id: string; original_actor: string; target: string; reason: string; mode: string; status: string; started_at: string; ended_at: string | null };
const time = (value: string) => new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Jakarta' }).format(new Date(value));

export default function Index() {
    const { table, targets, summary, ziggy } = usePage<FoundationPageProps & { table: TablePayload<Session>; targets: { id: string; name: string }[]; summary: { active: number; ended: number; denied: number } }>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const form = useForm({ target_user_id: '', reason: '', mode: 'read_only' });
    const submit = useUnsavedChanges(form.isDirty, form.processing);
    return <ApplicationLayout title="Impersonasi" commands={[{ id: 'impersonation.reason', label: 'Isi alasan impersonasi', group: 'Halaman ini', icon: 'impersonation', run: () => document.querySelector<HTMLTextAreaElement>('#impersonation-reason')?.focus() }, { id: 'impersonation.search', label: 'Cari riwayat impersonasi', group: 'Halaman ini', icon: 'search', shortcut: '/', run: () => document.querySelector<HTMLInputElement>('[data-workspace-search]')?.focus() }]}><Head title="Impersonasi" /><NusaPermissionGuard permission="system.impersonation.start">
        <NusaPageHeader icon="impersonation" title="Impersonasi" description="Bantuan pengguna dengan sesi dan tindakan yang dibatasi." eyebrow="NUSACORE / SISTEM" shortcuts={[{ keys: '/', label: 'Cari riwayat' }, { keys: '?', label: 'Panduan' }]} />
        <div className="access-stat-grid"><NusaStatCard title="Sesi aktif" value={summary.active} description="Sesi Anda yang belum kedaluwarsa" icon={<UsersRound size={18} />} /><NusaStatCard title="Sesi selesai" value={summary.ended} description="Riwayat Anda · 30 hari terakhir" icon={<CheckCircle2 size={18} />} /><NusaStatCard title="Ditolak" value={summary.denied} description="Target tidak memenuhi syarat · 30 hari" icon={<ShieldAlert size={18} />} /></div>
        <div className="impersonation-grid"><section className="shell-card impersonation-start"><h2>Mulai impersonasi</h2><p className="field-description">Alasan wajib dicatat. Hak akses mengikuti target dan batas operator asli.</p><form method="post" action={route('impersonation.store')} onSubmit={event => { event.preventDefault(); submit(() => form.post(route('impersonation.store'))); }}>
            <NusaFormField id="impersonation-target" label="Target pengguna" required error={form.errors.target_user_id}>{control => <select {...control} id="impersonation-target" name="target_user_id" value={form.data.target_user_id} required disabled={form.processing} onChange={event => form.setData('target_user_id', event.target.value)}><option value="">Pilih pengguna</option>{targets.map(target => <option key={target.id} value={target.id}>{target.name}</option>)}</select>}</NusaFormField>
            <NusaFormField id="impersonation-reason" label="Alasan" required error={form.errors.reason} description="Jelaskan kebutuhan bantuan dalam 10–500 karakter. Jangan menulis kata sandi atau rahasia.">{control => <textarea {...control} id="impersonation-reason" name="reason" minLength={10} maxLength={500} required rows={3} value={form.data.reason} disabled={form.processing} onChange={event => form.setData('reason', event.target.value)} placeholder="Contoh: Meninjau kendala akses yang dilaporkan pengguna" />}</NusaFormField>
            <NusaFormField id="impersonation-mode" label="Mode" error={form.errors.mode}>{control => <select {...control} id="impersonation-mode" name="mode" value={form.data.mode} disabled={form.processing} onChange={event => form.setData('mode', event.target.value)}><option value="read_only">Baca saja</option><option value="controlled_write">Tulis terbatas sesuai daftar izin</option></select>}</NusaFormField>
            <p className="field-description">Maksimal 15 menit · Tanpa sesi bertingkat · Tindakan sensitif dilarang</p>{targets.length === 0 && <p role="status">Belum ada target yang memenuhi syarat.</p>}<button type="submit" className="primary-button" disabled={form.processing || !targets.length}>{form.processing ? 'Memulai…' : 'Mulai sesi'}</button>
        </form></section><section className="shell-card impersonation-policy"><h2>Kebijakan tindakan</h2><ul><li><span>Lihat data sesuai izin target</span><NusaStatusBadge tone="success">Diizinkan</NusaStatusBadge></li><li><span>Tandai notifikasi massal</span><NusaStatusBadge tone="warning">Dua izin + mode tulis</NusaStatusBadge></li><li><span>Token, kata sandi, peran dan keamanan</span><NusaStatusBadge tone="danger">Diblokir</NusaStatusBadge></li><li><span>Profil, avatar, penghapusan dan ekspor</span><NusaStatusBadge tone="danger">Diblokir</NusaStatusBadge></li><li><span>Target administrator terlindungi atau lebih berhak</span><NusaStatusBadge tone="danger">Diblokir</NusaStatusBadge></li></ul><p className="field-description">Spanduk dan tombol berhenti tetap tersedia. Alasan tersimpan terenkripsi; audit mencatat kedua aktor tanpa rahasia. Penyesuaian tampilan selama impersonasi hanya berlaku lokal.</p></section></div>
        <NusaDataTable title="Riwayat impersonasi" defaultViewLabel="Semua sesi Anda" description="Riwayat hanya milik operator yang sedang masuk. Alasan tidak menjadi bahan pencarian." searchDescription="Cari nama operator atau target" table={table} tableExport={null} result={null} renderCell={(key, row) => key === 'started_at' || key === 'ended_at' ? row[key] ? <time dateTime={row[key]!}>{time(row[key]!)}</time> : 'Belum berakhir' : key === 'status' ? <NusaStatusBadge tone={row.status === 'Aktif' ? 'warning' : 'neutral'}>{row.status}</NusaStatusBadge> : String(row[key as keyof Session] ?? '')} />
    </NusaPermissionGuard></ApplicationLayout>;
}
