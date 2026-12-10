import assert from 'node:assert/strict';
import { test, after } from 'node:test';
import { mkdtemp, mkdir, readFile, writeFile, unlink, rmdir } from 'node:fs/promises';
import { resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
import { transformWithOxc } from 'vite';
const cache=resolve('node_modules/.cache');await mkdir(cache,{recursive:true});const folder=await mkdtemp(resolve(cache,'nusacore-image-'));const path=resolve(folder,'crop.mjs');
after(async()=>{await unlink(path).catch(()=>{});await rmdir(folder);});
await writeFile(path,(await transformWithOxc(await readFile('resources/js/Support/ImageUpload.ts','utf8'),'ImageUpload.ts')).code);
const {cropRectangle,validateImageFile,DEFAULT_CROP}=await import(pathToFileURL(path).href);
test('crop terpusat, pembesaran dan posisi tetap di dalam sumber',()=>{
 assert.deepEqual(cropRectangle(1200,800,DEFAULT_CROP),{x:200,y:0,width:800,height:800});
 assert.deepEqual(cropRectangle(1200,800,{zoom:2,x:100,y:0}),{x:800,y:0,width:400,height:400});
 for(const size of [[20,10],[10,20],[1,1],[4096,4096]]){const r=cropRectangle(...size,{zoom:99,x:-20,y:200});assert.ok(r.x>=0&&r.y>=0&&r.x+r.width<=size[0]&&r.y+r.height<=size[1]&&r.width>=1&&r.height>=1);}
 assert.throws(()=>cropRectangle(0,10,DEFAULT_CROP),/Dimensi/);
});
test('masukan gambar dibatasi format, ekstensi dan ukuran sebelum dibaca',()=>{
 assert.doesNotThrow(()=>validateImageFile({type:'image/jpeg',name:'foto.jpg',size:100}));
 for(const f of [{type:'image/svg+xml',name:'x.svg',size:100},{type:'image/jpeg',name:'x.png',size:100},{type:'image/png',name:'x.png',size:2097153}])assert.throws(()=>validateImageFile(f));
});
