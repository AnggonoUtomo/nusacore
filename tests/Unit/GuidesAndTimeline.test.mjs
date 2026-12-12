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

const permissions = await load('resources/js/Support/Permissions.ts');
const { module: { workspaceGuide } } = await load('resources/js/Support/WorkspaceGuides.ts', [['./Permissions',permissions.url]]);
const empty = await load('resources/js/Components/NusaEmptyState.tsx');
const badge = await load('resources/js/Components/NusaStatusBadge.tsx');
const { module: { default: Timeline } } = await load('resources/js/Components/NusaActivityTimeline.tsx', [['./NusaEmptyState',empty.url],['./NusaStatusBadge',badge.url]]);
const entry={id:'event',title:'Token API diterbitkan',occurred_at:'2026-12-10T01:00:00Z',source:'Web',original_actor:{name:'<script>operator</script>',self:false},effective_actor:{name:'Pemilik',self:true},actors_differ:true,impersonation:true,changes:[{label:'Status',before:'Lama',after:'Baru'}]};
test('panduan setiap halaman memiliki gambar/keterangan/contoh dan hanya langkah yang diizinkan',()=>{
    for(const component of ['System/Dashboard','System/Account/Profile','System/Account/Notifications','System/Account/Tokens']) {
        const guide=workspaceGuide(component,['system.tokens.view']);assert.ok(guide.image.endsWith('.png'));assert.ok(guide.alt && guide.caption && guide.example && guide.steps.length);
    }
    for (const component of ['System/Users/Index','System/Users/Show']) {
        assert.equal(workspaceGuide(component,[]),null);
        const guide=workspaceGuide(component,['system.users.view']);
        assert.equal(guide.steps.length,1); assert.ok(guide.image && guide.example);
    }
    assert.equal(workspaceGuide('System/Users/Index',['system.users.view','system.users.create','system.users.update','system.users.bulk_update','system.users.export']).steps.length,5);
    assert.equal(workspaceGuide('Unknown',[]),null);assert.equal(workspaceGuide('System/Account/Tokens',[]),null);
    assert.equal(workspaceGuide('System/Account/Tokens',['system.tokens.view']).steps.length,1);
    assert.equal(workspaceGuide('System/Account/Tokens',['system.tokens.view','system.tokens.create','system.tokens.revoke']).steps.length,3);
    assert.equal(workspaceGuide('System/Account/Notifications',[]).steps.length,3);
    assert.equal(workspaceGuide('System/Account/Notifications',['system.notifications.bulk_read','system.notifications.export']).steps.length,5);
});
test('linimasa SSR menyatakan kedua aktor, waktu, sumber, perubahan dan konteks tanpa HTML tersisip',()=>{
    const markup=renderToStaticMarkup(createElement(Timeline,{activity:{state:'ready',data:[entry],has_more:false}}));
    for(const value of ['Aktor asli','Aktor efektif','Pemilik','Web','Impersonasi tercatat','Lihat perubahan','2026-12-10T01:00:00Z'])assert.ok(markup.includes(value));
    assert.ok(markup.includes('&lt;script&gt;'));assert.ok(!markup.includes('<script>'));assert.ok(markup.includes('<ol'));assert.ok(markup.includes('<details'));
});
test('keadaan tanpa akses, kosong, memuat dan gagal tetap dapat dipahami saat SSR',()=>{
    const render=(activity,extra={})=>renderToStaticMarkup(createElement(Timeline,{activity,onRetry(){},...extra}));
    assert.ok(!render({state:'forbidden',data:[entry],has_more:false}).includes(entry.title));
    assert.match(render({state:'ready',data:[],has_more:false}),/Belum ada aktivitas/);
    assert.match(render({state:'ready',data:[],has_more:false},{loading:true}),/Memuat aktivitas/);
    assert.match(render({state:'ready',data:[],has_more:false},{error:'Koneksi terputus'}),/Coba lagi/);
});


test('panduan pengaturan memisahkan izin baca, ubah dan penanda fitur', () => {
    assert.equal(workspaceGuide('System/Settings/Index', []), null);
    assert.equal(workspaceGuide('System/Settings/Index', ['system.settings.view']).steps.length, 1);
    assert.equal(workspaceGuide('System/Settings/Index', ['system.settings.view', 'system.features.update']).steps.length, 2);
});

test('panduan Log Masuk menyaring halaman dan ekspor sesuai izin', () => {
    assert.equal(workspaceGuide('System/LoginLogs/Index', []), null);
    assert.equal(workspaceGuide('System/LoginLogs/Show', []), null);
    const read = workspaceGuide('System/LoginLogs/Index', ['system.login_logs.view']);
    const exporter = workspaceGuide('System/LoginLogs/Index', ['system.login_logs.view', 'system.login_logs.export']);
    assert.equal(exporter.steps.length, read.steps.length + 1);
    assert.ok(workspaceGuide('System/LoginLogs/Show', ['system.login_logs.view']).steps.length);
});

test('panduan Log Audit membatasi akses dan langkah ekspor', () => {
    assert.equal(workspaceGuide('System/AuditLogs/Index', []), null);
    const read = workspaceGuide('System/AuditLogs/Index', ['system.audit.view']);
    const exporter = workspaceGuide('System/AuditLogs/Index', ['system.audit.view', 'system.audit.export']);
    assert.equal(read.steps.length, 2);
    assert.equal(exporter.steps.length, 3);
    assert.equal(read.image, 'log-audit.png');
});

test('panduan impersonasi hanya tersedia untuk operator berizin', () => {
    assert.equal(workspaceGuide('System/Impersonation/Index', []), null);
    const guide = workspaceGuide('System/Impersonation/Index', ['system.impersonation.start']);
    assert.equal(guide.steps.length, 3);
    assert.equal(guide.image, 'impersonasi.png');
    assert.ok(guide.example.includes('Baca saja'));
});

test('panduan registri dan kesehatan mengikuti izin dan menjelaskan bukti belum tersedia', () => {
    for (const [component, permission] of [['System/Modules/Index','system.modules.view'],['System/SystemHealth/Index','system.health.view']]) {
        assert.equal(workspaceGuide(component,[]),null); const guide=workspaceGuide(component,[permission]); assert.ok(guide.image.endsWith('.png')); assert.ok(guide.steps.length && guide.example && guide.alt);
    }
    assert.match(workspaceGuide('System/SystemHealth/Index',['system.health.view']).note,/impersonasi/);
});
