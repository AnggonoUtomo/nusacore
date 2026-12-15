import { router, useForm, usePage } from '@inertiajs/react';
import { ArrowDown, ArrowUp, ArrowUpDown, Bookmark, CheckCheck, Columns3, Download, FileSpreadsheet, MoreHorizontal, Plus, RefreshCw, Save, Trash2 } from 'lucide-react';
import { DropdownMenu } from 'radix-ui';
import { useEffect, useRef, useState, type ReactNode } from 'react';
import useUnsavedChanges from '../Hooks/useUnsavedChanges';
import { failedSelection, LatestTableVisit } from '../Support/TableNavigation';
import type { TableExport, TablePayload, TableResult, TableState } from '../Types/tables';
import NusaConfirmDialog from './NusaConfirmDialog';
import NusaEmptyState from './NusaEmptyState';
import NusaFilterToolbar from './NusaFilterToolbar';
import NusaFormField from './NusaFormField';
import NusaFormSheet from './NusaFormSheet';
import NusaPagination from './NusaPagination';
import { MenuContent } from './ui/overlays';

type Props<T extends { id: string }> = { table: TablePayload<T>; result: TableResult; tableExport: TableExport; renderCell: (key: string, row: T) => ReactNode; rowActions?: (row: T) => ReactNode; renderList?: (rows: T[]) => ReactNode; title: string; defaultViewLabel?: string; description?: string; searchDescription?: string; exportMenu?: { open: boolean; onOpenChange: (open: boolean) => void }; bulkAction?: { label: string; title: string; description: string; confirmLabel: string } };

export default function NusaDataTable<T extends { id: string }>({ table, result, tableExport, renderCell, rowActions, renderList, title, defaultViewLabel = 'Semua data', description = 'Cari, saring dan atur data sesuai kebutuhan.', searchDescription, exportMenu, bulkAction }: Props<T>) {
    const { impersonation } = usePage().props;
    const [busy, setBusy] = useState(false);
    const [controlsOpen, setControlsOpen] = useState(false);
    const [error, setError] = useState('');
    const [selected, setSelected] = useState<string[]>([]);
    const [highlighted, setHighlighted] = useState<string[]>([]);
    const [bulkOpen, setBulkOpen] = useState(false);
    const [bulkBusy, setBulkBusy] = useState(false);
    const [viewOpen, setViewOpen] = useState(false);
    const [viewMode, setViewMode] = useState<'create' | 'edit'>('create');
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [deleteBusy, setDeleteBusy] = useState(false);
    const [exportBusy, setExportBusy] = useState(false);
    const [viewError, setViewError] = useState('');
    const fallback = useRef<HTMLButtonElement>(null);
    const allCheckbox = useRef<HTMLInputElement>(null);
    const requests = useRef(new LatestTableVisit());
    const lastRequest = useRef<Record<string, unknown>>(table.state);
    const desired = useRef<TableState>(table.state);
    const alive = useRef(true);
    const selectedView = table.views.find(view => view.id === table.view_id);
    const viewForm = useForm({ name: '', is_default: false, definition: table.state });
    const ownSubmit = useUnsavedChanges(viewOpen && viewForm.isDirty, viewForm.processing);
    const visible = table.columns.filter(column => table.state.columns.includes(column.key));
    const allSelected = table.data.length > 0 && table.data.every(row => selected.includes(row.id));
    useEffect(() => { if (!table.can.bulk) { setSelected([]); setBulkOpen(false); } }, [table.can.bulk]);
    useEffect(() => { desired.current = table.state; }, [table.state]);
    useEffect(() => { if (allCheckbox.current) allCheckbox.current.indeterminate = !allSelected && table.data.some(row => selected.includes(row.id)); }, [allSelected, selected, table.data]);
    useEffect(() => { alive.current = true; return () => { alive.current = false; requests.current.invalidate(); }; }, []);
    useEffect(() => {
        if (!result) return;
        setSelected(failedSelection(result));
        setHighlighted(result.results.filter(row => row.status === 'success').map(row => row.id));
        const timer = setTimeout(() => setHighlighted([]), 1500);
        return () => clearTimeout(timer);
    }, [result]);
    useEffect(() => {
        if (tableExport?.status !== 'queued' || exportBusy) return;
        let polling = false;
        let cancel: (() => void) | undefined;
        const timer = setInterval(() => {
            if (polling) return;
            polling = true;
            router.reload({ only: ['tableExport'], showProgress: false,
                onCancelToken: token => { cancel = () => token.cancel(); },
                onFinish: () => { polling = false; }, onNetworkError: () => false,
            });
        }, 2500);
        return () => { clearInterval(timer); cancel?.(); };
    }, [tableExport?.id, tableExport?.status, exportBusy]);
    const invalidate = () => { requests.current.invalidate(); setBusy(false); };
    const visit = (data: Record<string, unknown>) => {
        const generation = requests.current.invalidate(); lastRequest.current = data; setError(''); setBusy(false);
        const fail = () => { if (alive.current && requests.current.current(generation)) { setError('Tabel belum dapat dimuat. Pilihan Anda tetap tersimpan; silakan coba lagi.'); setBusy(false); } return false as const; };
        router.get(table.routes.index, data as Parameters<typeof router.get>[1], { preserveState: true, preserveScroll: true, showProgress: false, replace: true,
            onStart: () => { if (alive.current && requests.current.current(generation)) setBusy(true); },
            onCancelToken: token => requests.current.register(generation, () => token.cancel()), onError: fail, onNetworkError: fail,
            onHttpException: response => { if ([401, 419].includes(response.status)) return; return fail(); },
            onFinish: () => { if (alive.current && requests.current.current(generation)) setBusy(false); },
        });
    };
    const change = (patch: Partial<TableState>) => { desired.current = { ...desired.current, ...patch }; visit({ ...desired.current, view: table.view_id ?? '', export: tableExport?.id }); };
    const toggle = (id: string) => setSelected(values => values.includes(id) ? values.filter(value => value !== id) : values.length < 100 ? [...values, id] : values);
    const mutationFailure = () => { setError('Tindakan belum dapat diselesaikan. Coba lagi.'); return false as const; };
    const openView = (mode: 'create' | 'edit') => {
        setViewError(''); viewForm.clearErrors(); setViewMode(mode);
        const initial = { name: mode === 'edit' ? selectedView?.name ?? '' : '', is_default: mode === 'edit' ? selectedView?.is_default ?? false : false, definition: table.state };
        viewForm.setDefaults(initial); viewForm.setData(initial); setViewOpen(true);
    };
    const saveView = () => ownSubmit(() => {
        setViewError('');
        const options = { preserveScroll: true, onSuccess: () => { setViewOpen(false); viewForm.reset(); }, onError: () => setViewError('Periksa isian tampilan, lalu coba lagi.'), onNetworkError: () => { setViewError('Tampilan belum dapat disimpan. Coba lagi.'); return false as const; } };
        if (viewMode === 'edit' && selectedView) viewForm.patch(selectedView.url, options); else viewForm.post(table.routes.views, options);
    });
    const failed = result?.results.filter(row => row.status === 'failed') ?? [];
    return <section className={`shell-card nusa-data-table${renderList ? ' nusa-data-list' : ''}`} aria-label={title} data-table-id={table.tableId}>
        <div className="table-heading"><div><h2>{title}</h2><p>{description}</p></div><div className="table-heading-actions">{renderList && <button type="button" className="text-button" aria-expanded={controlsOpen} onClick={() => setControlsOpen(value => !value)}>Saring dan tampilan</button>}{!renderList && <DropdownMenu.Root><DropdownMenu.Trigger asChild><button className="secondary-button" aria-label="Pilih kolom"><Columns3 size={16} />Kolom</button></DropdownMenu.Trigger><MenuContent align="end" aria-label="Kolom tabel"><DropdownMenu.Label className="menu-section-label">KOLOM TABEL</DropdownMenu.Label>{table.columns.map(column => <DropdownMenu.CheckboxItem key={column.key} className="shell-menu-item" disabled={column.required} checked={table.state.columns.includes(column.key)} onSelect={event => event.preventDefault()} onCheckedChange={checked => change({ columns: checked ? [...table.state.columns, column.key] : table.state.columns.filter(key => key !== column.key) })}><span className="table-column-check">{table.state.columns.includes(column.key) ? '✓' : ''}</span>{column.label}</DropdownMenu.CheckboxItem>)}</MenuContent></DropdownMenu.Root>}
            {table.can.export && <DropdownMenu.Root open={exportMenu?.open} onOpenChange={exportMenu?.onOpenChange}><DropdownMenu.Trigger asChild><button className="secondary-button" disabled={exportBusy} aria-label="Format ekspor"><Download size={16} />{exportBusy ? 'Menyiapkan…' : 'Ekspor'}</button></DropdownMenu.Trigger><MenuContent align="end" aria-label="Format ekspor tabel"><DropdownMenu.Item className="shell-menu-item" onSelect={() => { invalidate(); setExportBusy(true); setError(''); router.post(table.routes.export, { ...table.state, view: table.view_id ?? '', format: 'csv' }, { preserveScroll: true, onFinish: () => setExportBusy(false), onError: errors => setError(String(errors.export ?? 'Ekspor belum dapat disiapkan.')), onNetworkError: () => { setError('Ekspor belum dapat disiapkan. Coba lagi.'); return false; } }); }}><FileSpreadsheet size={17} />CSV · kolom yang terlihat</DropdownMenu.Item></MenuContent></DropdownMenu.Root>}
        </div></div>
        <div hidden={!!renderList && !controlsOpen}><div className="table-views"><Bookmark size={16} aria-hidden="true" /><label><span className="sr-only">Tampilan tersimpan</span><select name="view" aria-label="Tampilan tersimpan" value={table.view_id ?? ''} onChange={event => visit({ view: event.target.value, reset: 1 })}><option value="">{defaultViewLabel}</option>{table.views.map(view => <option key={view.id} value={view.id}>{view.name}{view.is_default ? ' · bawaan' : ''}</option>)}</select></label><button ref={fallback} type="button" className="text-button" disabled={!!impersonation} onClick={() => openView('create')}><Plus size={15} />Simpan tampilan</button>{selectedView && !impersonation && <DropdownMenu.Root><DropdownMenu.Trigger asChild><button className="icon-button" aria-label="Kelola tampilan"><MoreHorizontal size={17} /></button></DropdownMenu.Trigger><MenuContent align="end"><DropdownMenu.Item className="shell-menu-item" onSelect={() => openView('edit')}><Save size={15} />Perbarui tampilan</DropdownMenu.Item><DropdownMenu.Item className="shell-menu-item danger-text" onSelect={() => { setError(''); setDeleteOpen(true); }}><Trash2 size={15} />Hapus tampilan</DropdownMenu.Item></MenuContent></DropdownMenu.Root>}<span className="table-private-note">Pribadi · hanya akun Anda</span></div>
        <NusaFilterToolbar searchDescription={searchDescription} search={table.state.search} filters={table.state.filters} definitions={table.filters} settings={table.settings} onSearchInput={invalidate} onSearch={search => change({ search, page: 1 })} onFilter={(key, value) => change({ filters: { ...desired.current.filters, [key]: value }, page: 1 })} onReset={() => visit({ reset: 1 })} /></div>
        {table.notice && <p className="table-notice" role="status">{table.notice}</p>}
        {error && <div className="table-error" role="alert"><p>{error}</p><button type="button" className="text-button" onClick={() => visit(lastRequest.current)}><RefreshCw size={15} />Coba lagi</button></div>}
        {tableExport && <div className="table-export-status" data-status={tableExport.status} role="status">{tableExport.status === 'queued' ? 'Ekspor sedang disiapkan. Anda boleh melanjutkan pekerjaan di halaman ini.' : tableExport.status === 'ready' ? <><CheckCheck size={17} /><span>Ekspor siap · {tableExport.row_count} baris · tautan berlaku maksimal 60 menit</span><a className="text-button" href={tableExport.download_url ?? undefined}><Download size={15} />Unduh CSV</a></> : tableExport.status === 'failed' ? 'Ekspor gagal disiapkan. Periksa izin Anda, lalu pilih Ekspor untuk mencoba lagi.' : 'Tautan ekspor kedaluwarsa. Pilih Ekspor untuk menyiapkan berkas baru.'}</div>}
        {result && <div className="table-result" role="status"><p>{result.results.filter(row => row.status !== 'failed').length} selesai · {failed.length} belum berhasil.{failed.length > 0 && ' Pilihan yang gagal tetap dipertahankan.'}</p>{failed.length > 0 && <details><summary>Rincian hasil per baris</summary><ul>{result.results.map((row, index) => <li key={row.id}>Baris {index + 1}: {row.message}</li>)}</ul></details>}</div>}
        {(table.can.bulk && !!bulkAction) && selected.length > 0 && <div className="table-selection" role="region" aria-label="Tindakan pilihan"><strong>{selected.length} dipilih</strong><button type="button" className="secondary-button" onClick={() => setBulkOpen(true)}><CheckCheck size={16} />{bulkAction?.label}</button><button type="button" className="text-button" onClick={() => setSelected([])}>Batal memilih</button><span>Maksimal 100 baris</span></div>}
        <div className="table-loading" role="status" aria-live="polite">{busy ? 'Memuat hasil terbaru…' : ''}</div>
        {renderList ? <div aria-busy={busy}>{renderList(table.data)}</div> : <div className="table-scroll" tabIndex={0} role="region" aria-label={`${title}, gulir mendatar bila diperlukan`} aria-busy={busy}>
            <table><caption className="sr-only">{title}. Pilih judul kolom untuk mengurutkan.</caption><thead><tr>{(table.can.bulk && !!bulkAction) && <th scope="col" className="table-selection-cell"><label><input ref={allCheckbox} type="checkbox" aria-label="Pilih semua baris halaman ini" checked={allSelected} onChange={() => setSelected(values => allSelected ? values.filter(id => !table.data.some(row => row.id === id)) : Array.from(new Set([...values, ...table.data.map(row => row.id)])).slice(0, 100))} /></label></th>}{visible.map(column => <th scope="col" key={column.key} aria-sort={column.sortable ? table.state.sort === column.key ? table.state.direction === 'asc' ? 'ascending' : 'descending' : 'none' : undefined}>{column.sortable ? <button type="button" onClick={() => change({ sort: column.key, direction: table.state.sort === column.key && table.state.direction === 'asc' ? 'desc' : 'asc', page: 1 })}>{column.label}{table.state.sort === column.key ? table.state.direction === 'asc' ? <ArrowUp size={14} /> : <ArrowDown size={14} /> : <ArrowUpDown size={14} />}</button> : column.label}</th>)}{rowActions && <th scope="col"><span className="sr-only">Tindakan</span></th>}</tr></thead><tbody>{table.data.map(row => <tr key={row.id} data-row-id={row.id} data-highlighted={highlighted.includes(row.id)} data-selected={selected.includes(row.id)}>{(table.can.bulk && !!bulkAction) && <td className="table-selection-cell"><label><input type="checkbox" aria-label={`Pilih baris ${table.data.indexOf(row) + 1}`} checked={selected.includes(row.id)} disabled={!selected.includes(row.id) && selected.length >= 100} onChange={() => toggle(row.id)} /></label></td>}{visible.map(column => <td key={column.key} data-column={column.key}>{renderCell(column.key, row)}</td>)}{rowActions && <td className="table-row-actions">{rowActions(row)}</td>}</tr>)}</tbody></table>
            {table.data.length === 0 && <NusaEmptyState title={table.state.search || Object.values(table.state.filters).some(value => value !== 'all') ? 'Tidak ada hasil yang sesuai' : 'Belum ada data'} description="Coba ubah pencarian atau penyaring. Data yang tersedia akan muncul di sini." />}
        </div>}
        <NusaPagination meta={table.meta} settings={table.settings} busy={busy} onPage={page => change({ page })} onSize={per_page => change({ per_page, page: 1 })} />
        <NusaFormSheet open={viewOpen} onOpenChange={setViewOpen} mode={viewMode} title={viewMode === 'create' ? 'Simpan tampilan pribadi' : 'Perbarui tampilan pribadi'} description="Simpan pencarian, penyaring, urutan, kolom dan ukuran halaman untuk digunakan kembali." fallbackFocusRef={fallback} onSubmit={saveView} onDiscard={() => viewForm.reset()} dirty={viewForm.isDirty} pending={viewForm.processing} error={viewError} errors={viewForm.errors} submitLabel="Simpan tampilan"><NusaFormField id="table-view-name" label="Nama tampilan" required error={viewForm.errors.name}>{control => <input {...control} value={viewForm.data.name} maxLength={80} onChange={event => viewForm.setData('name', event.target.value)} placeholder="Misalnya: Perlu ditinjau" />}</NusaFormField><label className="check-label"><input type="checkbox" checked={viewForm.data.is_default} onChange={event => viewForm.setData('is_default', event.target.checked)} /><span>Gunakan sebagai tampilan bawaan</span></label></NusaFormSheet>
        <NusaConfirmDialog open={bulkOpen && table.can.bulk} onOpenChange={setBulkOpen} title={bulkAction?.title ?? 'Proses pilihan?'} description={`${selected.length} baris dipilih. ${bulkAction?.description ?? 'Periksa kembali pilihan Anda.'}`} confirmLabel={bulkAction?.confirmLabel ?? 'Ya, lanjutkan'} pending={bulkBusy} severity="info" error={error} fallbackFocusRef={fallback} onConfirm={() => { if (!table.can.bulk) return; invalidate(); setBulkBusy(true); router.post(table.routes.bulk, { ids: selected }, { preserveScroll: true, onFinish: () => setBulkBusy(false), onSuccess: () => setBulkOpen(false), onError: () => setError('Pilihan belum dapat diproses. Periksa batas dan izin Anda.'), onNetworkError: () => { setError('Tindakan belum dapat disimpan. Coba lagi.'); return false; } }); }} />
        <NusaConfirmDialog open={deleteOpen} onOpenChange={setDeleteOpen} title="Hapus tampilan ini?" description="Hanya pengaturan tampilan yang dihapus. Data Anda tetap tersedia." confirmLabel="Ya, hapus tampilan" pending={deleteBusy} error={error} fallbackFocusRef={fallback} onConfirm={() => { if (!selectedView) return; setDeleteBusy(true); router.delete(selectedView.url, { preserveScroll: true, onFinish: () => setDeleteBusy(false), onSuccess: () => setDeleteOpen(false), onError: mutationFailure, onNetworkError: mutationFailure }); }} />
    </section>;
}
