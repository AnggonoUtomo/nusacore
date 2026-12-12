import { router } from '@inertiajs/react';
import { useState } from 'react';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import type { AccessPreviewData } from '../../../Types/access';

export function previewQuery(preview: AccessPreviewData) {
    return { preview_mode: preview.mode, ...(preview.target ? { [preview.mode === 'role' ? 'preview_role' : 'preview_user']: preview.target } : {}), ...(preview.search ? { preview_search: preview.search } : {}) };
}
export default function AccessPreview({ preview, url, query }: { preview: AccessPreviewData; url: string; query: Record<string, unknown> }) {
    const [pending, setPending] = useState(false), [error, setError] = useState(''), [search, setSearch] = useState(preview.search);
    const visit = (patch: Record<string, string>) => {
        setError(''); router.get(url, { ...query, ...previewQuery(preview), ...patch } as Parameters<typeof router.get>[1], { preserveState: true, preserveScroll: true, showProgress: false, onStart: () => setPending(true),
            onError: errors => setError(Object.values(errors)[0] ?? 'Pratinjau belum dapat dimuat.'),
            onNetworkError: () => { setError('Koneksi terputus. Coba kembali.'); return false; }, onFinish: () => setPending(false),
        });
    };
    return <section className="shell-card access-preview" aria-label="Pratinjau izin" aria-busy={pending}><div className="access-section-heading"><h2>Pratinjau izin</h2><NusaStatusBadge tone="success">Tanpa impersonasi</NusaStatusBadge></div><p className="field-description">Periksa menu dan tindakan yang tersedia untuk peran atau pengguna sebelum menetapkan akses.</p>
        <div className="access-preview-controls"><label>Mode pratinjau<select value={preview.mode} disabled={pending} onChange={event => { setSearch(''); visit({ preview_mode: event.target.value, preview_user: '', preview_role: '', preview_search: '' }); }}><option value="role">Berdasarkan peran</option>{preview.canPreviewUsers && <option value="user">Berdasarkan pengguna</option>}</select></label>
            <label>{preview.mode === 'role' ? 'Peran' : 'Pengguna'}<select value={preview.target} disabled={pending || preview.options.length === 0} onChange={event => visit({ [preview.mode === 'role' ? 'preview_role' : 'preview_user']: event.target.value })}>{!preview.options.length && <option value="">Belum ada peran</option>}{preview.options.map(option => <option key={option.id} value={option.id}>{option.name}</option>)}</select></label>
            {preview.mode === 'user' && <form onSubmit={event => { event.preventDefault(); visit({ preview_search: search.trim() }); }}><label>Cari pengguna<input type="search" minLength={3} maxLength={80} value={search} placeholder="Minimal 3 karakter" onChange={event => setSearch(event.target.value)} /></label><button className="secondary-button" disabled={pending || search.trim().length > 0 && search.trim().length < 3}>Cari</button><small>Maksimal 30 hasil dan pengguna terpilih.</small></form>}
        </div>{error && <p className="field-error" role="alert">{error}</p>}
        <div className="access-preview-columns"><section><h3>Menu terlihat</h3>{preview.menus.length ? <ul>{preview.menus.map(menu => <li key={menu}>{menu}</li>)}</ul> : <p>Tidak ada menu yang dapat diakses.</p>}</section><section><h3>Tindakan diizinkan</h3>{preview.actions.length ? <ul>{preview.actions.map(action => <li key={action}>{action}</li>)}</ul> : <p>{preview.active ? 'Hanya akses baca yang tersedia pada pilihan ini.' : 'Akun nonaktif.'}</p>}</section><section><h3>Catatan otorisasi</h3><p>{preview.note}</p></section></div>
    </section>;
}
