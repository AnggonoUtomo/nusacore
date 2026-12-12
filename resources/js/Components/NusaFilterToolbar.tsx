import { Search, X } from 'lucide-react';
import { useEffect, useId, useRef, useState, type ReactNode } from 'react';
import type { TableFilter, TableSettings } from '../Types/tables';

export default function NusaFilterToolbar({ search, filters, definitions, settings, onSearchInput, onSearch, onFilter, onReset, children, searchDescription = 'Pencarian data' }: { search: string; filters: Record<string, string>; definitions: TableFilter[]; settings: TableSettings; onSearchInput: () => void; onSearch: (value: string) => void; onFilter: (key: string, value: string) => void; onReset: () => void; children?: ReactNode; searchDescription?: string }) {
    const hint = useId();
    const [draft, setDraft] = useState(search);
    const timer = useRef<ReturnType<typeof setTimeout> | undefined>(undefined);
    const input = useRef<HTMLInputElement>(null);
    useEffect(() => { setDraft(search); clearTimeout(timer.current); }, [search]);
    useEffect(() => () => clearTimeout(timer.current), []);
    const short = draft.trim().length > 0 && [...draft.trim()].length < settings.search_min_chars;
    return <div className="nusa-filter-toolbar">
        <div className="table-search-group"><label className="table-search"><Search size={17} aria-hidden="true" /><span className="sr-only">Cari data tabel</span><input ref={input} name="search" data-workspace-search type="search" maxLength={160} placeholder="Cari data…" aria-describedby={hint} value={draft} onChange={event => {
            const value = event.target.value; setDraft(value); onSearchInput(); clearTimeout(timer.current);
            if (value.trim() === '' || [...value.trim()].length >= settings.search_min_chars) timer.current = setTimeout(() => onSearch(value.trim()), settings.search_debounce_ms);
        }} />{draft && <button type="button" className="icon-button" aria-label="Kosongkan pencarian" onClick={() => { clearTimeout(timer.current); setDraft(''); onSearchInput(); onSearch(''); input.current?.focus(); }}><X size={14} /></button>}</label><span id={hint} className="table-search-hint" role="status">{short ? `Ketik sedikitnya ${settings.search_min_chars} karakter untuk mencari.` : `${searchDescription} · minimal ${settings.search_min_chars} karakter`}</span></div>
        <div className="table-filter-controls">{definitions.map(filter => <label key={filter.key}><span className="sr-only">{filter.label}</span><select name={`filters[${filter.key}]`} aria-label={`Saring ${filter.label.toLowerCase()}`} value={filters[filter.key]} onChange={event => { clearTimeout(timer.current); onFilter(filter.key, event.target.value); }}>{Object.entries(filter.options).map(([key, label]) => <option value={key} key={key}>{label}</option>)}</select></label>)}<button type="button" className="text-button table-reset" onClick={() => { clearTimeout(timer.current); setDraft(''); onReset(); }}>Atur ulang</button>{children}</div>
    </div>;
}
