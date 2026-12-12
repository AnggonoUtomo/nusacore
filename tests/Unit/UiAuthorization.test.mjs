import assert from 'node:assert/strict';
import { test, after } from 'node:test';
import { mkdtemp, mkdir, readFile, writeFile, unlink, rmdir } from 'node:fs/promises';
import { resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
import { transformWithOxc } from 'vite';
import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
const cache = resolve('node_modules/.cache'); await mkdir(cache, { recursive: true });
const temporary = await mkdtemp(resolve(cache, 'nusacore-permissions-')); const files = [];
after(async () => { for (const file of files) await unlink(file); await rmdir(temporary); });
async function load(path, replacements = []) {
    let source = await readFile(path, 'utf8');
    for (const [from, to] of replacements) source = source.replace(from, to);
    const filename = resolve(temporary, `${files.length}.mjs`); files.push(filename);
    await writeFile(filename, (await transformWithOxc(source, path, { jsx: { runtime: 'automatic' } })).code);
    const url = pathToFileURL(filename).href; return { url, module: await import(url) };
}
const permission = await load('resources/js/Support/Permissions.ts');
const { allowsPermissions } = permission.module;
const { module: { availableCommands, WorkspaceShortcutSequence } } = await load('resources/js/Support/WorkspaceCommands.ts', [['./Permissions', permission.url]]);
const command = (id, shortcut, extra = {}) => ({ id, shortcut, label: id, group: 'Akun', icon: 'key', run() {}, ...extra });

test('izin tunggal, salah satu, seluruh dan gabungan menolak aturan kosong atau hak yang kurang', () => {
    const granted = ['read', 'create'];
    for (const rule of [{permission:'read'}, {anyOf:['missing','read']}, {allOf:['read','create']}, {permission:'read',anyOf:['create'],allOf:['read']}]) assert.equal(allowsPermissions(granted, rule), true);
    for (const rule of [{permission:''}, {permission:'missing'}, {anyOf:[]}, {allOf:[]}, {allOf:['read','missing']}, {permission:'read',anyOf:['missing']}]) assert.equal(allowsPermissions(granted, rule), false);
    assert.equal(allowsPermissions([], {}), true);
});
test('registri menyaring tamu, izin, konteks dan tindakan nonaktif; pintasan tidak ganda', () => {
    const commands = [command('home','g d'),command('create','n',{permission:'create',contexts:['tokens']}),command('hidden','e',{available:false}),command('other','n')];
    const actor = {authenticated:true,permissions:['create'],context:'tokens'};
    assert.equal(availableCommands(commands,{...actor,authenticated:false}).length,0);
    const allowed = availableCommands(commands,actor); assert.deepEqual(allowed.map(x=>x.id),['home','create','other']); assert.equal(allowed[2].shortcut,undefined);
    assert.deepEqual(availableCommands(commands,{...actor,permissions:[],context:'profile'}).map(x=>x.id),['home','other']);
    assert.throws(()=>availableCommands([command('same'),command('same')],actor),/unik/);
});
test('urutan berlaku 900 ms, membaca perintah terbaru dan tidak mengambil kombinasi peramban/editor/dialog', () => {
    const sequence = new WorkspaceShortcutSequence(); const commands = [command('home','g d'),command('create','n')];
    const key = (key,now=1,extra={},blocked=false,list=commands) => sequence.resolve({key,...extra},list,blocked,now);
    assert.equal(key('k',1,{ctrlKey:true}),'palette'); assert.equal(key('n'),'create');
    assert.equal(key('g',100),null); assert.equal(key('d',999),'home');
    key('g',1000); assert.equal(key('d',1901),null);
    for (const extra of [{ctrlKey:true},{metaKey:true},{altKey:true},{repeat:true},{isComposing:true},{defaultPrevented:true},{shiftKey:true}]) assert.equal(key('n',2000,extra),null);
    key('g',2000); assert.equal(key('d',2010,{},true),null); assert.equal(key('d',2020),null);
    assert.equal(key('n',2030,{},false,[]),null); key('g',2040); sequence.reset(); assert.equal(key('d',2050),null);
});

test('SSR penjaga tidak merender isi terlarang; pengganti aman dan gabungan aturan konsisten', async () => {
    const { module: { default: Guard } } = await load('resources/js/Components/NusaPermissionGuard.tsx', [
        ["import { usePage } from '@inertiajs/react';", 'const usePage = () => globalThis.__nusaPermissionPage;'], ['../Support/Permissions', permission.url],
    ]);
    const render = props => renderToStaticMarkup(createElement(Guard, {...props, fallback:createElement('p',null,'Akses ditolak')},createElement('button',null,'Rahasia')));
    try {
        globalThis.__nusaPermissionPage = {props:{auth:{user:{id:'actor'},permissions:['read','create']}}};
        assert.match(render({permission:'read',allOf:['create']}),/Rahasia/);
        assert.doesNotMatch(render({permission:'read',anyOf:['missing']}),/Rahasia/);
        assert.match(render({allOf:[]}),/Akses ditolak/);
        globalThis.__nusaPermissionPage = {props:{auth:{user:null,permissions:['read']}}};
        assert.doesNotMatch(render({permission:'read'}),/Rahasia/);
    } finally { delete globalThis.__nusaPermissionPage; }
});


test('Ctrl S hanya berlaku bila perintah simpan tersedia dan tidak saat komposisi atau overlay', () => {
    const sequence = new WorkspaceShortcutSequence();
    const save = [command('settings.save', 'ctrl+s')];
    assert.equal(sequence.resolve({ key: 's', ctrlKey: true }, save, false, 1), 'settings.save');
    assert.equal(sequence.resolve({ key: 's', metaKey: true }, save, false, 1), 'settings.save');
    assert.equal(sequence.resolve({ key: 's', ctrlKey: true }, [], false, 1), null);
    assert.equal(sequence.resolve({ key: 's', ctrlKey: true, isComposing: true }, save, false, 1), null);
    assert.equal(sequence.resolve({ key: 's', ctrlKey: true }, save, true, 1), null);
});

test('Alt R diagnostik tersedia sesuai konteks tanpa mengambil Ctrl R atau editor', () => {
    const sequence = new WorkspaceShortcutSequence(); const commands = [command('health.refresh', 'alt+r')];
    assert.equal(sequence.resolve({key:'r',altKey:true},commands,false,0),'health.refresh');
    for (const event of [{key:'r',ctrlKey:true},{key:'r',altKey:true,shiftKey:true},{key:'k',altKey:true},{key:'r',altKey:true,repeat:true}]) assert.equal(sequence.resolve(event,commands,false,0),null);
    assert.equal(sequence.resolve({key:'r',altKey:true},commands,true,0),null);
    assert.equal(sequence.resolve({key:'r',altKey:true},[],false,0),null);
});
