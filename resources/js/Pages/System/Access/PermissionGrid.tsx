import type { PermissionOption } from '../../../Types/access';

const actions = [{ key: 'view', label: 'Lihat' }, { key: 'create', label: 'Buat' }, { key: 'update', label: 'Ubah' }, { key: 'delete', label: 'Hapus' }];
export default function PermissionGrid({ options, value, onChange, disabled = false }: { options: PermissionOption[]; value: string[]; onChange: (ids: string[]) => void; disabled?: boolean }) {
    const toggle = (id: string, checked: boolean) => onChange(checked ? [...new Set([...value, id])] : value.filter(item => item !== id));
    const control = (item: PermissionOption) => <input type="checkbox" aria-label={`${item.group}: ${item.label}`} title={item.name} checked={value.includes(item.id)} disabled={disabled || !item.grantable} onChange={event => toggle(item.id, event.target.checked)} />;
    return <div className="access-matrix-scroll" tabIndex={0} role="region" aria-label="Matriks izin, gulir mendatar bila diperlukan"><table className="access-matrix-table"><caption className="sr-only">Izin terdaftar menurut sumber daya dan tindakan. Tanda pisah berarti tindakan tidak tersedia.</caption>
        <thead><tr><th scope="col">Sumber daya</th>{actions.map(action => <th scope="col" key={action.key}>{action.label}</th>)}<th scope="col">Lainnya</th></tr></thead><tbody>
            {[...new Set(options.map(item => item.group))].map(group => { const items = options.filter(item => item.group === group); const extra = items.filter(item => !actions.some(action => item.name.endsWith(`.${action.key}`))); return <tr key={group}><th scope="row">{group}</th>{actions.map(action => { const item = items.find(item => item.name.endsWith(`.${action.key}`)); return <td key={action.key}>{item ? <label className="matrix-choice">{control(item)}</label> : <span aria-label="Tidak tersedia">—</span>}</td>; })}<td className="access-extra-actions">{extra.length ? extra.map(item => <label className="check-label" key={item.id}>{control(item)}<span>{item.label}</span></label>) : <span aria-label="Tidak tersedia">—</span>}</td></tr>; })}
        </tbody></table>{options.length === 0 && <p className="field-description">Belum ada izin terdaftar.</p>}</div>;
}
