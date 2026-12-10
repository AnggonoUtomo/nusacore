import type { TableResult } from '../Types/tables';

export function failedSelection(result: TableResult): string[] {
    return result?.results.filter(row => row.status === 'failed').map(row => row.id) ?? [];
}

export function paginationItems(current: number, last: number): (number | 'ellipsis-start' | 'ellipsis-end')[] {
    if (last <= 7) return Array.from({ length: last }, (_, index) => index + 1);
    const pages = Array.from(new Set([1, last, ...Array.from({ length: 5 }, (_, i) => Math.min(last - 1, Math.max(2, current - 2 + i)))])).sort((a, b) => a - b);
    const output: ReturnType<typeof paginationItems> = [];
    pages.forEach((page, index) => { if (index && page - pages[index - 1] > 1) output.push(index === 1 ? 'ellipsis-start' : 'ellipsis-end'); output.push(page); });
    return output;
}

// Batalkan pada perubahan masukan, termasuk selama jeda sebelum permintaan berikutnya.
export class LatestTableVisit {
    private generation = 0;
    private cancel: (() => void) | undefined;
    invalidate() { this.generation++; const cancel = this.cancel; this.cancel = undefined; cancel?.(); return this.generation; }
    current(id: number) { return id === this.generation; }
    register(id: number, cancel: () => void) { if (!this.current(id)) cancel(); else this.cancel = cancel; }
}
