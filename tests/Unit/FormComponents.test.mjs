import assert from 'node:assert/strict';
import { test, after } from 'node:test';
import { mkdtemp, readFile, writeFile, unlink, rmdir, mkdir } from 'node:fs/promises';
import { resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { transformWithOxc } from 'vite';

const cache = resolve('node_modules/.cache');
await mkdir(cache, { recursive: true });
const temporary = await mkdtemp(resolve(cache, 'nusacore-forms-'));
const files = [];
after(async () => { for (const file of files) await unlink(file); await rmdir(temporary); });
async function load(sourcePath) {
    const source = await readFile(sourcePath, 'utf8');
    const filename = resolve(temporary, `${files.length}.mjs`); files.push(filename);
    await writeFile(filename, (await transformWithOxc(source, sourcePath, { jsx: { runtime: 'automatic' } })).code);
    return import(pathToFileURL(filename).href);
}
const { default: Field } = await load('resources/js/Components/NusaFormField.tsx');
const { shouldProtectVisit } = await load('resources/js/Support/FormNavigation.ts');
const field = props => renderToStaticMarkup(createElement(Field, { id: 'name', label: 'Nama token', ...props }, control => createElement('input', control)));

test('SSR bidang menautkan label, deskripsi, wajib dan galat tanpa API peramban', () => {
    const markup = field({ required: true, description: 'Maksimal 80 karakter.', error: 'Nama wajib diisi.' });
    assert.match(markup, /for="name"/);
    assert.match(markup, /id="name-description"/);
    assert.match(markup, /id="name-error"/);
    assert.match(markup, /aria-describedby="name-description name-error"/);
    assert.match(markup, /aria-invalid="true"/);
    assert.match(markup, /required=""/);
    assert.match(markup, /Wajib/);
});

test('bidang sah tidak mengacu pada pesan yang tidak ada; kelompok memakai legend', () => {
    assert.doesNotMatch(field({}), /aria-invalid|aria-describedby/);
    const group = field({ group: true, error: 'Pilih kemampuan.' });
    assert.match(group, /<fieldset/); assert.match(group, /<legend/);
    assert.doesNotMatch(group, /<label/);
});

test('navigasi serta mutasi dilindungi; preferensi parsial aman tetap langsung', () => {
    assert.equal(shouldProtectVisit({ async: false, only: [], preserveState: false, preserveUrl: false }), true);
    assert.equal(shouldProtectVisit({ async: true, only: ['tokens'], preserveState: true, preserveUrl: true }), true);
    assert.equal(shouldProtectVisit({ async: true, only: ['ui'], preserveState: true, preserveUrl: true }), false);
    assert.equal(shouldProtectVisit({ async: true, only: [], preserveState: true, preserveUrl: true }), true);
});
