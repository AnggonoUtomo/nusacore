import { ChevronLeft, ChevronRight, ChevronsLeft, ChevronsRight } from 'lucide-react';
import { paginationItems } from '../Support/TableNavigation';
import type { TableMeta, TableSettings } from '../Types/tables';

export default function NusaPagination({ meta, settings, busy = false, onPage, onSize }: { meta: TableMeta; settings: TableSettings; busy?: boolean; onPage: (page: number) => void; onSize: (size: number) => void }) {
    return <footer className="nusa-pagination">
        <div className="pagination-summary"><span>{meta.from}–{meta.to}{settings.show_total_records ? ` dari ${new Intl.NumberFormat('id-ID').format(meta.total)}` : ''} baris</span><label>Per halaman<select name="per_page" aria-label="Baris per halaman" value={meta.per_page} onChange={event => onSize(Number(event.target.value))}>{settings.page_size_options.map(size => <option key={size} value={size}>{size}</option>)}</select></label></div>
        <nav aria-label="Halaman tabel" aria-busy={busy}>
            <button type="button" className="icon-button" aria-label="Halaman pertama" disabled={meta.current_page <= 1} onClick={() => onPage(1)}><ChevronsLeft size={16} /></button>
            <button type="button" className="icon-button" aria-label="Halaman sebelumnya" disabled={meta.current_page <= 1} onClick={() => onPage(meta.current_page - 1)}><ChevronLeft size={16} /></button>
            {paginationItems(meta.current_page, meta.last_page).map(page => typeof page === 'number' ? <button type="button" key={page} className="pagination-number" aria-label={`Halaman ${page}`} aria-current={page === meta.current_page ? 'page' : undefined} onClick={() => onPage(page)}>{page}</button> : <span key={page} className="pagination-ellipsis" aria-hidden="true">…</span>)}
            <button type="button" className="icon-button" aria-label="Halaman berikutnya" disabled={meta.current_page >= meta.last_page} onClick={() => onPage(meta.current_page + 1)}><ChevronRight size={16} /></button>
            <button type="button" className="icon-button" aria-label="Halaman terakhir" disabled={meta.current_page >= meta.last_page} onClick={() => onPage(meta.last_page)}><ChevronsRight size={16} /></button>
        </nav>
    </footer>;
}
