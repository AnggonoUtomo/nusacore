import assert from 'node:assert/strict';
import { mkdtemp, readFile, writeFile, unlink, rmdir, mkdir } from 'node:fs/promises';
import { resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
import { after, test } from 'node:test';
import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { transformWithOxc } from 'vite';

// Kompilasi TSX ke lokasi sementara yang diabaikan Git; tanpa paket pengujian baru.
const cache = resolve('node_modules/.cache');
await mkdir(cache, { recursive: true });
const temporary = await mkdtemp(resolve(cache, 'nusacore-components-'));
const files = [];
after(async () => { for (const file of files) await unlink(file); await rmdir(temporary); });
async function component(name) {
    const source = await readFile(`resources/js/Components/${name}.tsx`, 'utf8');
    const file = resolve(temporary, `${name}.mjs`); files.push(file);
    await writeFile(file, (await transformWithOxc(source, `${name}.tsx`, { jsx: { runtime: 'automatic' } })).code);
    return (await import(pathToFileURL(file).href)).default;
}
const Stat = await component('NusaStatCard');
const Empty = await component('NusaEmptyState');
const Avatar = await component('NusaAvatar');
const html = (Component, props) => renderToStaticMarkup(createElement(Component, props));

test('SSR mempertahankan angka nol yang sah; data belum tersedia tidak disamarkan menjadi nol', () => {
    assert.match(html(Stat, { title: 'Token aktif', description: 'Akun sendiri', value: 0 }), /<strong>0<\/strong>/);
    const unknown = html(Stat, { title: 'Token aktif', description: 'Akun sendiri' });
    assert.match(unknown, /Belum tersedia/);
    assert.doesNotMatch(unknown, /<strong>0<\/strong>/);
});

test('keadaan memuat dan gagal tidak menampilkan nilai lama sebagai data terkini', () => {
    const loading = html(Stat, { title: 'Token aktif', description: 'Akun sendiri', value: 20, state: 'loading' });
    assert.match(loading, /aria-busy="true"/);
    assert.doesNotMatch(loading, /<strong>/);
    const failed = html(Stat, { title: 'Token aktif', description: 'Akun sendiri', value: 20, state: 'error', onRetry() {} });
    assert.match(failed, /Coba lagi/);
    assert.doesNotMatch(failed, /<strong>/);
});

test('keadaan kosong membedakan tanpa data, tanpa hasil, tanpa izin dan galat', () => {
    for (const [variant, message] of Object.entries({ empty: 'Belum ada data', search: 'Tidak ada hasil', forbidden: 'Akses belum tersedia', error: 'Data belum dapat dimuat' })) {
        const markup = html(Empty, { variant });
        assert.ok(markup.includes(message));
        assert.match(markup, /aria-labelledby=/);
        assert.doesNotMatch(markup, /<button/);
    }
});

test('avatar SSR menghasilkan inisial stabil termasuk spasi, satu nama dan huruf Unicode', () => {
    for (const [name, initials] of [['  Siti  Nur Aisyah  ', 'SA'], ['Éka', 'É'], ['', 'N']]) {
        assert.ok(html(Avatar, { name }).includes(`>${initials}</span>`));
    }
    assert.match(html(Avatar, { name: 'Siti Aisyah', src: '/account/avatar' }), /<img[^>]+src="\/account\/avatar"/);
});
