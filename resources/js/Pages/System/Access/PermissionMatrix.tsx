import { useState } from 'react';
import type { PermissionOption } from '../../../Types/access';

export default function PermissionMatrix({ options, value, onChange, readOnly = false }: { options: PermissionOption[]; value: string[]; onChange?: (value: string[]) => void; readOnly?: boolean }) {
    const [search, setSearch] = useState('');
    const visible = options.filter(item => `${item.name} ${item.label} ${item.group}`.toLocaleLowerCase('id').includes(search.toLocaleLowerCase('id')) && (!readOnly || value.includes(item.id)));
    const toggle = (ids: string[], checked: boolean) => onChange?.(checked ? [...new Set([...value, ...ids])] : value.filter(id => !ids.includes(id)));
    return <div className="permission-matrix"><label className="permission-search">Cari izin<input type="search" value={search} onChange={event => setSearch(event.target.value)} placeholder="Cari sumber daya atau tindakan" /></label>
        <p className="field-description">{value.length} izin {readOnly ? 'pada peran ini' : 'dipilih'}. {readOnly ? 'Definisi berasal dari kode aplikasi.' : 'Pilihan terkunci berada di luar wewenang Anda.'}</p>
        {[...new Set(visible.map(item => item.group))].map(group => { const items = visible.filter(item => item.group === group); const ids = items.filter(item => item.grantable).map(item => item.id); const all = ids.length > 0 && ids.every(id => value.includes(id));
            return <fieldset className="permission-group" key={group}><legend>{group}</legend>{!readOnly && ids.length > 0 && <button type="button" className="text-button" onClick={() => toggle(ids, !all)}>{all ? 'Batalkan kelompok' : 'Pilih kelompok'}</button>}<div className="permission-options">{items.map(item => <label className="permission-choice" key={item.id}>
                {!readOnly && <input type="checkbox" checked={value.includes(item.id)} disabled={!item.grantable} onChange={event => toggle([item.id], event.target.checked)} />}
                <span><strong>{item.label}</strong><code>{item.name}</code></span></label>)}</div></fieldset>;
        })}{visible.length === 0 && <p className="field-description">Tidak ada izin yang sesuai.</p>}
    </div>;
}
