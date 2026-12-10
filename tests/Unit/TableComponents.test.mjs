import assert from 'node:assert/strict';
import { test, after } from 'node:test';
import { mkdtemp, readFile, writeFile, unlink, rmdir, mkdir } from 'node:fs/promises';
import { resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { transformWithOxc } from 'vite';

const cache = resolve('node_modules/.cache'); await mkdir(cache, { recursive: true });
const temporary = await mkdtemp(resolve(cache, 'nusacore-tables-'));
const files = [];
after(async () => { for (const file of files) await unlink(file); await rmdir(temporary); });
async function load(path, replacements = []) {
    let source = await readFile(path, 'utf8');
    for (const [from, to] of replacements) source = source.replace(from, to);
    const filename = resolve(temporary, `${files.length}.mjs`); files.push(filename);
    await writeFile(filename, (await transformWithOxc(source, path, { jsx: { runtime: 'automatic' } })).code);
    return { url: pathToFileURL(filename).href, module: await import(pathToFileURL(filename).href) };
}
const navigation = await load('resources/js/Support/TableNavigation.ts');
const { LatestTableVisit, paginationItems, failedSelection } = navigation.module;
const { module: { default: Pagination } } = await load('resources/js/Components/NusaPagination.tsx', [['../Support/TableNavigation', navigation.url]]);
const { module: { default: Toolbar } } = await load('resources/js/Components/NusaFilterToolbar.tsx');
const settings = { page_size_options: [10, 25, 50, 100], page_size_default: 10, search_min_chars: 3, search_debounce_ms: 350, show_total_records: true };

test('SSR paginasi menyediakan navigasi lengkap, total, ukuran dan keadaan batas tanpa API browser', () => {
    const markup = renderToStaticMarkup(createElement(Pagination, { meta: { current_page: 1, last_page: 20, per_page: 10, total: 195, from: 1, to: 10 }, settings, onPage() {}, onSize() {} }));
    for (const label of ['Halaman pertama', 'Halaman sebelumnya', 'Halaman berikutnya', 'Halaman terakhir', 'Baris per halaman']) assert.ok(markup.includes(label));
    assert.match(markup, /1–10 dari 195 baris/); assert.match(markup, /aria-current="page"/); assert.match(markup, /value="100"/); assert.match(markup, /…/);
    assert.equal((markup.match(/disabled=""/g) ?? []).length, 2);
});

test('nomor/elipsis menyertakan halaman aktif dan batas tanpa nomor ganda', () => {
    assert.deepEqual(paginationItems(1, 1), [1]);
    for (const current of [1, 2, 20, 500, 999, 1000]) {
        const pages = paginationItems(current, 1000).filter(value => typeof value === 'number');
        assert.ok(pages.includes(current)); assert.equal(pages[0], 1); assert.equal(pages.at(-1), 1000);
        assert.equal(new Set(pages).size, pages.length); assert.ok(pages.every(page => page >= 1 && page <= 1000));
    }
});

test('masukan baru membatalkan kunjungan lama; callback dan pendaftaran token lama ditolak', () => {
    const visits = new LatestTableVisit(); let cancelled = 0;
    const first = visits.invalidate(); visits.register(first, () => cancelled++);
    const second = visits.invalidate(); assert.equal(cancelled, 1); assert.equal(visits.current(first), false); assert.equal(visits.current(second), true);
    visits.register(first, () => cancelled++); assert.equal(cancelled, 2);
    visits.register(second, () => cancelled++); visits.invalidate(); assert.equal(cancelled, 3);
});

test('hasil parsial hanya mempertahankan pilihan gagal, termasuk baris di luar halaman', () => {
    assert.deepEqual(failedSelection({ results: [{ id: 'satu', status: 'success' }, { id: 'dua', status: 'failed' }, { id: 'tiga', status: 'unchanged' }, { id: 'luar-halaman', status: 'failed' }] }), ['dua', 'luar-halaman']);
    assert.deepEqual(failedSelection(null), []);
});

test('SSR toolbar menautkan petunjuk pencarian dan label penyaring dengan nilai awal server', () => {
    const markup = renderToStaticMarkup(createElement(Toolbar, { search: 'panduan', filters: { status: 'unread' }, definitions: [{ key: 'status', label: 'Status', options: { all: 'Semua', unread: 'Belum dibaca' } }], settings, onSearchInput() {}, onSearch() {}, onFilter() {}, onReset() {} }));
    assert.match(markup, /value="panduan"/); assert.match(markup, /aria-describedby=/); assert.match(markup, /Saring status/); assert.match(markup, /minimal 3 karakter/); assert.doesNotMatch(markup, /undefined|NaN/);
});
