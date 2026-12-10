// Pemeriksaan formulir melalui masukan native; rahasia tidak dicetak atau disimpan.
import { spawn, spawnSync } from 'node:child_process';
import { mkdtemp, readFile, writeFile, rm, realpath, lstat, readdir } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join, resolve, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import net from 'node:net';
import { writeFileSync } from 'node:fs';

const output = dirname(fileURLToPath(import.meta.url));
const profile = await mkdtemp(join(tmpdir(), 'nusacore-history-'));
const server = net.createServer();
await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
const port = server.address().port;
await new Promise(resolve => server.close(resolve));
const browser = spawn('C:/Program Files/Google/Chrome/Application/chrome.exe', [
    '--headless=new', '--disable-gpu', '--no-first-run', '--no-default-browser-check',
    '--user-data-dir=' + profile, '--remote-debugging-port=' + port, 'about:blank',
], { windowsHide: true, stdio: 'ignore' });
const wait = ms => new Promise(resolve => setTimeout(resolve, ms));
let socket;
try {
    let targets;
    for (let attempt = 0; attempt < 100; attempt++) {
        try { targets = await (await fetch('http://127.0.0.1:' + port + '/json/list')).json(); break; } catch { await wait(100); }
    }
    if (!targets) throw new Error('Chrome terisolasi tidak dapat dimulai.');
    const target = targets.find(item => item.type === 'page');
    socket = new WebSocket(target.webSocketDebuggerUrl);
    await new Promise((resolve, reject) => { socket.onopen = resolve; socket.onerror = reject; });
    let loads = 0;
    let nextId = 0;
    const pending = new Map();
    const errors = [];
    let dialogAccept = false;
    const dialogs = [];
    const network = [];
    let pausedHandler = async () => {};
    socket.onmessage = ({ data }) => {
        const message = JSON.parse(data);
        if (message.id) {
            const item = pending.get(message.id);
            if (!item) return;
            clearTimeout(item.timer); pending.delete(message.id);
            message.error ? item.reject(new Error('Permintaan CDP ditolak.')) : item.resolve(message.result);
        }
        if (message.method === 'Page.loadEventFired') loads++;
        if (message.method === 'Fetch.requestPaused') void pausedHandler(message.params);
        if (message.method === 'Page.javascriptDialogOpening') { dialogs.push(message.params.type); void send('Page.handleJavaScriptDialog', { accept: dialogAccept }); }
        if (message.method === 'Runtime.exceptionThrown') errors.push('Pengecualian JavaScript');
        if (message.method === 'Runtime.consoleAPICalled' && ['error', 'warning'].includes(message.params.type)) errors.push('Pesan konsol ' + message.params.type);
        if (message.method === 'Log.entryAdded' && message.params.entry.source === 'security' && message.params.entry.level === 'error') errors.push('Pelanggaran kebijakan keamanan peramban');
        if (message.method === 'Network.responseReceived') {
            const { response, type } = message.params;
            if (response.url.startsWith('http://nusacore.test')) network.push({ path: new URL(response.url).pathname, status: response.status, type });
        }
    };
    const send = (method, params = {}, sessionId) => new Promise((resolve, reject) => {
        const id = ++nextId;
        const timer = setTimeout(() => { pending.delete(id); reject(new Error('Batas waktu CDP: ' + method)); }, 15000);
        pending.set(id, { resolve, reject, timer }); socket.send(JSON.stringify({ id, method, params, sessionId }));
    });
    const inspect = async (expression, sessionId) => {
        const result = await send('Runtime.evaluate', { expression, returnByValue: true }, sessionId);
        if (result.exceptionDetails) throw new Error('Pemeriksaan DOM tidak sah: ' + expression);
        return result.result.value;
    };
    await send('Page.enable'); await send('Runtime.enable'); await send('Network.enable'); await send('Log.enable');
    const checks = [];
    const check = (name, passed) => { checks.push({ pemeriksaan: name, lulus: !!passed }); writeFileSync(join(output,'BROWSER_'+scenario.toUpperCase()+'_PROGRESS.json'),JSON.stringify({checks,errors,network},null,2)+'\n'); if (!passed) throw new Error('Pemeriksaan gagal: ' + name); console.log('LULUS: ' + name); };
    const until = async (expression, sessionId) => {
        for (let attempt = 0; attempt < 120; attempt++) { if (await inspect(expression, sessionId)) return; await wait(100); }
        await writeFile(join(output, 'BROWSER_'+scenario.toUpperCase()+'_FAILURE.json'), JSON.stringify({checks, errors, network, path: await inspect('location.pathname')}, null, 2) + '\n');
        throw new Error('Keadaan belum tercapai: ' + expression);
    };
    const key = async (key, code = key, modifiers = 0) => {
        const windowsVirtualKeyCode = { a: 65, k: 75, n: 78, g: 71, d: 68, e: 69, '/': 191, '?': 191, Enter: 13, End: 35, Backspace: 8, Escape: 27, Tab: 9, Home: 36, ArrowDown: 40, ArrowUp: 38 }[key];
        await send('Input.dispatchKeyEvent', { type: 'keyDown', key, code, modifiers, windowsVirtualKeyCode });
        await send('Input.dispatchKeyEvent', { type: 'keyUp', key, code, modifiers, windowsVirtualKeyCode });
        await wait(50);
    };
    const pointOf = selector => inspect(`(() => { const el=document.querySelector(${JSON.stringify(selector)}); if(!el) return null; const r=el.getBoundingClientRect(); return {x:r.x+r.width/2,y:r.y+r.height/2}; })()`);
    const click = async selector => {
        let point = await pointOf(selector);
        if (!point) throw new Error('Elemen tidak ditemukan: ' + selector);
        const height = await inspect('innerHeight');
        if (point.y < 5 || point.y > height - 10) {
            await send('Input.dispatchMouseEvent', { type: 'mouseWheel', x: point.x, y: height/2, deltaX: 0, deltaY: point.y-height/2 });
            await wait(200); point = await pointOf(selector);
        }
        await send('Input.dispatchMouseEvent', { type: 'mousePressed', button: 'left', clickCount: 1, ...point });
        await send('Input.dispatchMouseEvent', { type: 'mouseReleased', button: 'left', clickCount: 1, ...point });
        await wait(50);
    };
    const fill = async (selector, value) => {
        await click(selector); await key('a', 'KeyA', 2); await key('Backspace'); await send('Input.insertText', { text: value });
    };
    const shot = async filename => {
        check('Tangkapan tanpa rahasia: ' + filename, await inspect('!document.querySelector("#issued-token") && !document.querySelector("#password")?.value'));
        const capture = await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false });
        await writeFile(join(output, filename), Buffer.from(capture.data, 'base64'));
    };



const scenario=process.argv[2]??'guides';if(!['guides','guide-panels'].includes(scenario))throw new Error('Skenario tidak terdaftar.');const origin='http://nusacore.test';
const password=(await readFile(resolve('.env'),'utf8')).match(/^NUSACORE_DEMO_PASSWORD=(.+)$/m)?.[1]?.trim().replace(/^['"]|['"]$/g,'');if(!password)throw new Error('Rahasia demo tidak tersedia.');
const ready=async()=>until(`!!document.querySelector('.user-guide-trigger')&&!!document.querySelector('h1')&&!document.querySelector('#app').hasAttribute('data-page')&&!!history.state?.nusaPrivate`);
const navigate=async path=>{const before=loads;await send('Page.navigate',{url:origin+path});for(let i=0;i<120&&loads<=before;i++)await wait(100);if(loads<=before)throw new Error('Dokumen baru belum selesai dimuat.');await ready();};
const openGuide=async()=>{await click('h1');await key('?','Slash',8);await until(`!!document.querySelector('.user-guide-panel')`);};
const closeGuide=async()=>{await key('Escape');await until(`!document.querySelector('.user-guide-panel')`);};
await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1100,deviceScaleFactor:1,mobile:false});await send('Network.setCacheDisabled',{cacheDisabled:true});
await send('Page.navigate',{url:origin+'/login'});await until(`!!document.querySelector('.login-fields')&&!document.querySelector('.login-fields').disabled`);await fill('#email','demo@nusacore.test');await fill('#password',password);await click('button.primary-button');await until(`location.pathname==='/dashboard'`);await ready();
if(scenario==='guides'){
check('Dasbor memakai SSR dan menampilkan kejadian audit nyata',await inspect(`document.querySelector('#app').dataset.serverRendered==='true'&&document.querySelectorAll('.activity-list > li').length>0&&document.querySelectorAll('.activity-list > li').length<=10`));
check('Linimasa menyebut aktor asli/efektif dan waktu WIB',await inspect(`document.querySelector('.activity-timeline').textContent.includes('Aktor asli')&&document.querySelector('.activity-timeline').textContent.includes('Aktor efektif')&&document.querySelector('.activity-timeline').textContent.includes('WIB')`));
await click('.activity-changes summary');check('Rincian perubahan dapat dibuka tanpa data rahasia',await inspect(`document.querySelector('.activity-changes').open&&!document.querySelector('#issued-token')`));
let held=null;pausedHandler=async params=>{held=params.requestId;};await send('Fetch.enable',{patterns:[{urlPattern:origin+'/dashboard*',requestStage:'Response'}]});await click('[data-activity-reload]');
await until(`document.querySelector('.activity-timeline').getAttribute('aria-busy')==='true'`);check('Muat ulang memperlihatkan status memuat dan mempertahankan aktivitas',await inspect(`document.querySelectorAll('.activity-list > li').length>0&&document.querySelector('.activity-load-status').textContent.includes('Memuat')`));
for(let i=0;i<100&&!held;i++)await wait(50);if(!held)throw new Error('Respons muat ulang belum tertahan.');await send('Fetch.continueRequest',{requestId:held});await send('Fetch.disable');await until(`document.querySelector('.activity-timeline').getAttribute('aria-busy')==='false'`);
await send('Network.emulateNetworkConditions',{offline:true,latency:0,downloadThroughput:-1,uploadThroughput:-1});await click('[data-activity-reload]');await until(`!!document.querySelector('.activity-error')`);check('Koneksi gagal mempertahankan data dan menyediakan coba lagi',await inspect(`document.querySelectorAll('.activity-list > li').length>0&&document.querySelector('.activity-error button').textContent.includes('Coba lagi')`));
await send('Network.emulateNetworkConditions',{offline:false,latency:0,downloadThroughput:-1,uploadThroughput:-1});await click('.activity-error button');await until(`!document.querySelector('.activity-error')&&document.querySelector('.activity-timeline').getAttribute('aria-busy')==='false'`);check('Coba lagi memulihkan linimasa',true);
}
const pages=[['/dashboard',4,'beranda.png'],['/account/profile',3,'profil.png'],['/account/notifications',5,'notifikasi.png'],['/account/tokens',3,'token.png']];
for(const [path,count,image] of pages){await navigate(path);await openGuide();await until(`!!document.querySelector('.guide-screenshot img')&&document.querySelector('.guide-screenshot img').complete&&document.querySelector('.guide-screenshot img').naturalWidth>0`);
check('Panduan konteks '+path,await inspect(`document.querySelector('.guide-screenshot img').getAttribute('src')==='/guides/${image}'&&document.querySelectorAll('.guide-steps > li').length===${count}&&document.querySelector('.user-guide-panel').contains(document.activeElement)&&!!document.querySelector('.guide-example')`));
if(path==='/account/tokens')check('Panduan token memakai pintasan N dari registri',await inspect(`[...document.querySelectorAll('.guide-shortcuts dt')].some(e=>e.textContent==='N')`));
await closeGuide();check('Escape panduan memulihkan fokus '+path,await inspect(`document.activeElement===document.querySelector('.user-guide-trigger')`));}
await navigate('/account/profile');pausedHandler=async params=>send('Fetch.failRequest',{requestId:params.requestId,errorReason:'Failed'});await send('Fetch.enable',{patterns:[{urlPattern:origin+'/guides/profil.png',requestStage:'Request'}]});await openGuide();await until(`!!document.querySelector('.guide-image-error')`);check('Gambar gagal memiliki pengganti dan langkah tetap tersedia',await inspect(`document.querySelectorAll('.guide-steps > li').length===3`));await send('Fetch.disable');await click('.guide-image-error button');await until(`!!document.querySelector('.guide-screenshot img')&&document.querySelector('.guide-screenshot img').naturalWidth>0`);check('Gambar dapat dimuat ulang',true);await closeGuide();
await navigate('/dashboard');
// Simulasi izin terbaru pada respons parsial, tanpa mengubah hak akun lokal.
pausedHandler=async params=>{const response=await send('Fetch.getResponseBody',{requestId:params.requestId});const raw=response.base64Encoded?Buffer.from(response.body,'base64').toString('utf8'):response.body;let payload;try{payload=JSON.parse(raw)}catch{}
if(payload?.props?.auth){payload.props.auth.permissions=payload.props.auth.permissions.filter(p=>p!=='system.audit.view');await send('Fetch.fulfillRequest',{requestId:params.requestId,responseCode:params.responseStatusCode,responseHeaders:(params.responseHeaders??[]).filter(h=>!['content-length','content-encoding'].includes(h.name.toLowerCase())),body:Buffer.from(JSON.stringify(payload)).toString('base64')});}else await send('Fetch.continueRequest',{requestId:params.requestId});};
await send('Fetch.enable',{patterns:[{urlPattern:origin+'/dashboard*',requestStage:'Response'}]});await click('.theme-toggle');await until(`!document.querySelector('.activity-list')&&document.querySelector('.activity-timeline').textContent.includes('memerlukan izin')`);check('Respons parsial mencabut tampilan aktivitas lama',true);await openGuide();check('Langkah panduan ikut mengikuti izin terbaru',await inspect(`document.querySelectorAll('.guide-steps > li').length===3`));await closeGuide();await send('Fetch.disable');await navigate('/dashboard');
for(const theme of ['dark','light']){if(await inspect(`document.documentElement.dataset.theme`)!==theme){await click('.theme-toggle');await until(`document.documentElement.dataset.theme==='${theme}'`);await wait(500);}await send('Page.bringToFront');await shot('linimasa-'+theme+'.png');await openGuide();await shot('panduan-'+theme+'.png');await closeGuide();}
await send('Emulation.setDeviceMetricsOverride',{width:320,height:850,deviceScaleFactor:1,mobile:false});await navigate('/dashboard');await openGuide();check('Panduan 320 piksel tidak meluapkan halaman',await inspect(`document.documentElement.scrollWidth<=innerWidth&&document.querySelector('.user-guide-panel').getBoundingClientRect().right<=innerWidth`));await shot('panduan-320.png');await closeGuide();check('Linimasa 320 piksel tetap di dalam halaman',await inspect(`document.documentElement.scrollWidth<=innerWidth`));
await click('.account-menu-trigger');await until(`!!document.querySelector('[role=menu]')`);const point=await inspect(`(()=>{const e=[...document.querySelectorAll('[role=menuitem]')].find(e=>e.textContent.trim()==='Keluar');const r=e.getBoundingClientRect();return{x:r.x+r.width/2,y:r.y+r.height/2}})()`);await send('Input.dispatchMouseEvent',{type:'mousePressed',button:'left',clickCount:1,...point});await send('Input.dispatchMouseEvent',{type:'mouseReleased',button:'left',clickCount:1,...point});await until(`location.pathname==='/login'`);check('Logout menutup linimasa dan portal panduan',!await inspect(`!!document.querySelector('.activity-timeline,.user-guide-panel')`));
check('Tidak ada galat JS/CSP/hidrasi atau server 500',errors.length===0&&!network.some(n=>n.status>=500));await writeFile(join(output,'BROWSER_'+scenario.toUpperCase()+'.json'),JSON.stringify({hasil:'LULUS',checks,errors,network,catatan:'Pencabutan izin UI melalui simulasi props respons; hak DB lokal tidak dicabut.'},null,2)+'\n');await send('Browser.close');
} finally {
    socket?.close(); browser.kill();
    await wait(500);
    // Hapus hanya profil sementara yang dibuat proses ini, setelah verifikasi jalur.
    const root = await realpath(tmpdir());
    const target = await realpath(profile);
    if (!(await lstat(profile)).isSymbolicLink() && target.toLowerCase().startsWith(join(root, 'nusacore-history-').toLowerCase()) && target.toLowerCase() === resolve(profile).toLowerCase()) {
        await rm(profile, { recursive: true, force: true, maxRetries: 3, retryDelay: 300 });
    }
}
