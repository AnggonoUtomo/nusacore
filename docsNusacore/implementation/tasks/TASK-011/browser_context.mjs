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


const scenario = 'context';
const origin='http://nusacore.test';
const password=(await readFile(resolve('.env'),'utf8')).match(/^NUSACORE_DEMO_PASSWORD=(.+)$/m)?.[1]?.trim().replace(/^['"]|['"]$/g,'');
if(!password)throw new Error('Rahasia demo tidak tersedia.');
await send('Emulation.setDeviceMetricsOverride',{width:1280,height:900,deviceScaleFactor:1,mobile:false});
await send('Page.navigate',{url:origin+'/login'});await until('!!document.querySelector(".login-fields") && !document.querySelector(".login-fields").disabled');
await fill('#email','demo@nusacore.test');await fill('#password',password);await click('button.primary-button');
await until('location.pathname==="/dashboard" && !!history.state?.nusaPrivate');
await send('Page.navigate',{url:origin+'/account/notifications'});await until('!!document.querySelector("[data-workspace-search]") && !document.querySelector("#app").hasAttribute("data-page") && !!history.state?.nusaPrivate');
check('Dokumen notifikasi final tetap memakai SSR',await inspect('document.querySelector("#app").dataset.serverRendered==="true"'));
await click('h1');await key('/','Slash');check('Perintah pencarian milik halaman memfokuskan kolom',await inspect('document.activeElement===document.querySelector("[data-workspace-search]")'));
await click('h1');await key('k','KeyK',2);await until('!!document.querySelector(".command-dialog")');
check('Registri halaman menampilkan pencarian beserta pintasan',await inspect('[...document.querySelectorAll(".command-option")].some(e=>e.dataset.command==="workspace.search" && e.querySelector("kbd"))'));
await fill('.command-dialog input','cari notifikasi');await key('Enter');await until('!document.querySelector(".command-dialog") && document.activeElement===document.querySelector("[data-workspace-search]")');
check('Eksekusi pencarian dari palet mempertahankan fokus tujuan',true);
await click('h1');await key('k','KeyK',2);await until('!!document.querySelector(".command-dialog")');await fill('.command-dialog input','Token API');await key('Enter');
await until('location.pathname==="/account/tokens" && !!document.querySelector(".token-list") && !document.querySelector("#app").hasAttribute("data-page")');
check('Navigasi dari palet tetap berjalan sesudah penutupan selesai',true);
await click('h1');await key('k','KeyK',2);await until('!!document.querySelector(".command-dialog")');await fill('.command-dialog input','Buat token');await key('Enter');await until('!!document.querySelector("#token-name") && document.activeElement.id==="token-name"');
check('Perintah buat sesudah perbaikan tetap membuka panel dan memfokuskan nama',true);await key('Escape');await until('!document.querySelector("#token-name")');
await click('h1');await key('k','KeyK',2);await until('!!document.querySelector(".command-dialog")');await fill('.command-dialog input','Panduan');await key('Enter');await until('!!document.querySelector(".user-guide-panel")');
check('Perintah panduan sesudah perbaikan membuka dialog tujuan',await inspect('document.querySelector(".user-guide-panel").contains(document.activeElement)'));await key('Escape');await until('!document.querySelector(".user-guide-panel")');
await click('h1');await key('k','KeyK',2);await until('!!document.querySelector(".command-dialog")');await key('Escape');await until('!document.querySelector(".command-dialog")');
check('Escape tanpa eksekusi tetap memulihkan fokus pemicu',await inspect('document.activeElement===document.querySelector(".command-trigger")'));
await click('.account-menu-trigger');await until('!!document.querySelector("[role=menu]")');
const point=await inspect('(()=>{const e=[...document.querySelectorAll("[role=menuitem]")].find(e=>e.textContent.trim()==="Keluar");const r=e.getBoundingClientRect();return{x:r.x+r.width/2,y:r.y+r.height/2}})()');
await send('Input.dispatchMouseEvent',{type:'mousePressed',button:'left',clickCount:1,...point});await send('Input.dispatchMouseEvent',{type:'mouseReleased',button:'left',clickCount:1,...point});await until('location.pathname==="/login"');
check('Penutup final tanpa galat JS, CSP, hidrasi atau server 500',errors.length===0 && !network.some(item=>item.status>=500));
await writeFile(join(output,'BROWSER_CONTEXT.json'),JSON.stringify({hasil:'LULUS',checks,errors,network},null,2)+'\n');await send('Browser.close');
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
