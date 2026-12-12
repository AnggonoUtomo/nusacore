import { router, useForm, usePage } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';
import type { AccessRole, PermissionOption } from '../../../Types/access';
import PermissionGrid from './PermissionGrid';

export default function RoleMatrix({ role, options }: { role: AccessRole; options: PermissionOption[] }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const form = useForm({ name: role.name, permission_ids: role.permission_ids, version: role.version });
    const [error, setError] = useState(''), [confirm, setConfirm] = useState(false), [deleting, setDeleting] = useState(false);
    const ownSubmit = useUnsavedChanges(form.isDirty, form.processing || deleting);
    const save = () => {
        if (!role.can.update || form.processing) return;
        setError(''); ownSubmit(() => form.patch(route('roles.update', role.id), { preserveScroll: true,
            onSuccess: () => toast.success('Izin peran berhasil disimpan.'),
            onError: errors => setError(errors.version ?? errors.permission_ids ?? errors.name ?? Object.values(errors)[0] ?? 'Perubahan belum tersimpan.'),
            onNetworkError: () => { setError('Koneksi terputus. Pilihan belum tersimpan; coba lagi.'); return false; },
        }));
    };
    return <section className="shell-card access-role-matrix" aria-label={`Matriks izin ${role.name}`}><div className="access-section-heading"><h2>Matriks izin — {role.name}</h2><NusaStatusBadge tone={role.protected ? 'warning' : 'neutral'}>{role.protected ? 'Dilindungi' : role.can.update ? 'Dapat diubah' : 'Hanya baca'}</NusaStatusBadge></div>
        <p className="field-description">Izin terdaftar dari kode modul. {role.protected ? 'Peran sistem dilindungi dari perubahan.' : !role.can.update ? 'Perubahan berada di luar wewenang Anda.' : 'Centang tindakan sesuai tanggung jawab peran, lalu simpan.'}</p>
        <form onSubmit={event => { event.preventDefault(); save(); }}><PermissionGrid options={options} value={form.data.permission_ids} onChange={ids => form.setData('permission_ids', ids)} disabled={!role.can.update || form.processing || deleting} />
            {error && <p className="field-error" role="alert">{error}</p>}
            <div className="access-matrix-footer"><span role="status">{form.data.permission_ids.length} izin{form.isDirty ? ' · perubahan belum disimpan' : ` · ${role.users_count} anggota`}</span>{role.can.update && <button type="submit" className="primary-button" disabled={!form.isDirty || form.processing || deleting}><Save size={16} />{form.processing ? 'Menyimpan…' : 'Simpan izin'}</button>}</div>
            {(role.can.update || role.can.delete) && <details className="access-role-settings"><summary>Kelola peran</summary>{role.can.update && <label>Nama peran<input name="name" maxLength={80} value={form.data.name} disabled={form.processing || deleting} onChange={event => form.setData('name', event.target.value)} /></label>}
                {role.can.delete && <><p className="field-description">Hanya peran tanpa anggota yang dapat dihapus.</p>{!confirm ? <button type="button" className="text-button danger-text" disabled={form.processing || deleting || role.users_count > 0} onClick={() => setConfirm(true)}>Hapus peran</button> : <div className="access-delete-confirm" role="group" aria-label="Konfirmasi hapus peran"><p>Hapus peran {role.name}? Tindakan ini tidak dapat dibatalkan.</p><button type="button" className="danger-button" disabled={deleting || form.processing} onClick={() => {
                    setDeleting(true); setError(''); ownSubmit(() => router.delete(route('roles.destroy', role.id), { data: { version: role.version, confirmation: true }, preserveScroll: true,
                        onSuccess: () => toast.success('Peran berhasil dihapus.'), onError: errors => setError(errors.role ?? errors.version ?? 'Peran belum dapat dihapus.'),
                        onNetworkError: () => { setError('Koneksi terputus. Coba kembali.'); return false; }, onFinish: () => setDeleting(false),
                    }));
                }}>{deleting ? 'Menghapus…' : 'Ya, hapus peran'}</button><button type="button" className="text-button" disabled={deleting} onClick={() => setConfirm(false)}>Batal</button></div>}</>}
            </details>}
        </form>
    </section>;
}
