import assert from 'node:assert/strict';
import { test, after } from 'node:test';
import { mkdir, mkdtemp, readFile, writeFile, unlink, rmdir } from 'node:fs/promises';
import { resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
import { transformWithOxc } from 'vite';
const cache=resolve('node_modules/.cache'); await mkdir(cache,{recursive:true});
const temporary=await mkdtemp(resolve(cache,'nusacore-history-'));
const file=resolve(temporary,'history.mjs');
after(async()=>{try{await unlink(file);}catch{} await rmdir(temporary);});
await writeFile(file,(await transformWithOxc(await readFile('resources/js/Support/PrivateHistoryVault.ts','utf8'),'PrivateHistoryVault.ts')).code);
const { PrivateHistoryVault }=await import(pathToFileURL(file));
const state=(id='akun-a')=>({page:{component:'System/Account/Profile',props:{auth:{user:{id}},privateRecord:'Informasi privat',rememberedState:{name:'Draf'}},url:'/account/profile'}});

test('riwayat persisten hanya berisi penanda acak; halaman/draf tetap di memori',()=>{
 const vault=new PrivateHistoryVault(3); const original=state(); const marker=vault.store(original);
 assert.doesNotMatch(JSON.stringify(marker),/Informasi privat|akun-a|Draf|props|Profile/);
 assert.deepEqual(vault.restore(marker),original);
 original.page.props.privateRecord='Mutasi luar'; assert.equal(vault.restore(marker).page.props.privateRecord,'Informasi privat');
});
test('logout membatalkan seluruh penanda; akun lain tidak memperoleh data lama',()=>{
 const vault=new PrivateHistoryVault(3);const marker=vault.store(state());vault.clear();
 assert.equal(vault.restore(marker),null);vault.store(state('akun-b'));assert.equal(vault.restore(marker),null);
});
test('batas memori membuang entri lama dan penanda tidak sah ditolak',()=>{
 const vault=new PrivateHistoryVault(2);const old=vault.store(state());vault.store(state());const last=vault.store(state());
 assert.equal(vault.restore(old),null);assert.ok(vault.restore(last));assert.equal(vault.restore({nusaPrivate:'tidak-dikenal'}),null);
});

test('penggantian draf pada entri yang sama tidak menghabiskan peta atau membuang halaman sebelumnya',()=>{
 const vault=new PrivateHistoryVault(2);const previous=vault.store(state());let current=vault.store(state());
 for(let index=0;index<120;index++)current=vault.store(state(),current);
 assert.ok(vault.restore(previous));assert.ok(vault.restore(current));
});
