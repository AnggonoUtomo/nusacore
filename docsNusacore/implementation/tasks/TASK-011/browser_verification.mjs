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

const scenario = 'authorization';
const origin = 'http://nusacore.test';
const privateEnv = await readFile(resolve('.env'), 'utf8');
const password = privateEnv.match(/^NUSACORE_DEMO_PASSWORD=(.+)$/m)?.[1]?.trim().replace(/^['"]|['"]$/g, '');
if (!password) throw new Error('Rahasia demo tidak tersedia.');
const hydrated = async () => until('!!document.querySelector(".command-trigger") && !document.querySelector("#app").hasAttribute("data-page") && !!history.state?.nusaPrivate');
const palette = async () => { await click('h1'); await key('k','KeyK',2); await until('!!document.querySelector(".command-dialog input") && document.activeElement===document.querySelector(".command-dialog input")'); };
const closePalette = async () => { await key('Escape'); await until('!document.querySelector(".command-dialog")'); await wait(100); };
await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1000,deviceScaleFactor:1,mobile:false});
await send('Page.navigate',{url:origin+'/login'});
await until('!!document.querySelector(".login-fields") && !document.querySelector(".login-fields").disabled');
await fill('#email','demo@nusacore.test'); await fill('#password',password); await click('button.primary-button');
await until('location.pathname==="/dashboard" && !!document.querySelector(".workspace-topbar")'); await hydrated();
check('Dokumen awal dirender SSR dan riwayat hanya menyimpan penanda privat',await inspect('document.querySelector("#app").dataset.serverRendered==="true" && Object.keys(history.state).join(",")==="nusaPrivate"'));
await palette();
check('Ctrl K membuka palet dan memfokuskan combobox',await inspect('document.activeElement.getAttribute("role")==="combobox" && document.activeElement.getAttribute("aria-activedescendant")===document.querySelector("[role=option]").id'));
check('Registri dasar berikon dan tidak menawarkan buat token di beranda',await inspect('document.querySelectorAll("[role=option] .workspace-icon").length===document.querySelectorAll("[role=option]").length && !document.querySelector("[data-command=\\\"tokens.create\\\"]")'));
await fill('.command-dialog input','tidak-ada-perintah-ini');
check('Pencarian kosong menampilkan pesan tanpa pilihan aktif',await inspect('!!document.querySelector(".command-empty") && !document.querySelector(".command-dialog input").hasAttribute("aria-activedescendant")'));
await closePalette();
check('Escape memulihkan fokus ke pemicu palet',await inspect('document.activeElement===document.querySelector(".command-trigger")'));
await palette();
check('Pembukaan melalui pintasan membersihkan pencarian lama',await inspect('document.querySelector(".command-dialog input").value===""'));
await fill('.command-dialog input','token'); await key('ArrowDown'); await key('Enter');
await until('location.pathname==="/account/tokens" && !!document.querySelector(".token-list")'); await hydrated();
check('Enter mengunjungi halaman dan petunjuk N berasal dari konteks token',await inspect('document.querySelector(".workspace-shortcuts").textContent.includes("N") && document.querySelector(".workspace-shortcuts").textContent.includes("Buat token API")'));
await click('h1'); await key('n','KeyN'); await until('!!document.querySelector("#token-name") && document.activeElement.id==="token-name"');
check('N membuka panel buat token dengan fokus pada nama',true);
await key('k','KeyK',2); await key('g','KeyG'); await key('d','KeyD');
check('Kolom masukan/dialog tidak memicu palet atau navigasi',await inspect('!document.querySelector(".command-dialog") && location.pathname==="/account/tokens" && !!document.querySelector("#token-name")'));
await key('Escape'); await until('!document.querySelector("#token-name")');
await palette(); await fill('.command-dialog input','buat token'); await key('Enter');
await until('!!document.querySelector("#token-name") && document.activeElement.id==="token-name"');
check('Perintah kontekstual membuka panel tanpa fokus direbut pemicu palet',!await inspect('!!document.querySelector(".command-dialog")'));
await key('Escape'); await until('!document.querySelector("#token-name")');
await click('h1'); await key('g','KeyG'); await key('d','KeyD');
await until('location.pathname==="/dashboard"'); await hydrated();
check('Urutan G lalu D membuka beranda',true);
await click('.sidebar-link[href="http://nusacore.test/account/notifications"]');
await until('location.pathname==="/account/notifications" && !!document.querySelector("[data-workspace-search]")'); await hydrated();
await click('h1'); await key('/','Slash');
check('Garis miring memfokuskan pencarian halaman',await inspect('document.activeElement===document.querySelector("[data-workspace-search]")'));
await key('n','KeyN'); await key('k','KeyK',2);
check('Pencarian tidak diambil alih pintasan global',!await inspect('!!document.querySelector(".command-dialog")'));
await click('h1'); await key('?','Slash',8); await until('!!document.querySelector(".user-guide-panel")');
check('Tanda tanya membuka panduan yang sudah tersedia',true); await key('Escape'); await until('!document.querySelector(".user-guide-panel")');
// Simulasi pencabutan pada respons nyata: hanya props browser diubah, hak DB lokal tetap.
pausedHandler = async params => {
    if (params.responseStatusCode===200 && new URL(params.request.url).pathname==='/account/notifications') {
        const response=await send('Fetch.getResponseBody',{requestId:params.requestId});
        const raw=response.base64Encoded?Buffer.from(response.body,'base64').toString('utf8'):response.body;
        let payload; try { payload=JSON.parse(raw); } catch {}
        if(payload?.props?.auth) {
            payload.props.auth.permissions=[];payload.props.auth.canManageTokens=false;
            const responseHeaders=(params.responseHeaders??[]).filter(h=>!['content-length','content-encoding'].includes(h.name.toLowerCase()));
            await send('Fetch.fulfillRequest',{requestId:params.requestId,responseCode:200,responseHeaders,body:Buffer.from(JSON.stringify(payload)).toString('base64')});return;
        }
    }
    await send('Fetch.continueRequest',{requestId:params.requestId});
};
await send('Fetch.enable',{patterns:[{urlPattern:origin+'/account/notifications*',requestStage:'Response'}]});
// Ukuran halaman memicu respons parsial tabel; auth selalu dikirim bersama.
await click('[aria-label="Baris per halaman"]'); await key('Home'); await key('ArrowDown'); await key('Enter');
await until('document.querySelector("[aria-label=\\\"Baris per halaman\\\"]").value==="25" && !document.querySelector("[aria-label=\\\"Format ekspor\\\"]")');
check('Izin terbaru pada respons parsial menyembunyikan ekspor dan pilihan massal',await inspect('!document.querySelector("tbody input[type=checkbox]") && !document.querySelector(".sidebar-link[href$=\\\"/account/tokens\\\"]")'));
await palette();
check('Palet memakai izin terbaru walaupun navigasi lama masih tersimpan di props',!await inspect('!!document.querySelector("[data-command=\\\"tokens.index\\\"]")'));
await closePalette();await send('Fetch.disable');
await send('Page.navigate',{url:origin+'/account/tokens'});await until('!!document.querySelector(".token-list")');await hydrated();
// Cabut hanya izin membuat dalam props respons parsial preferensi, bukan pada DB.
pausedHandler = async params => {
    if(params.responseStatusCode===200 && new URL(params.request.url).pathname==='/account/tokens') {
        const response=await send('Fetch.getResponseBody',{requestId:params.requestId});
        const raw=response.base64Encoded?Buffer.from(response.body,'base64').toString('utf8'):response.body;
        let payload;try{payload=JSON.parse(raw)}catch{}
        if(payload?.props?.auth){payload.props.auth.permissions=payload.props.auth.permissions.filter(p=>p!=='system.tokens.create');
            await send('Fetch.fulfillRequest',{requestId:params.requestId,responseCode:200,responseHeaders:(params.responseHeaders??[]).filter(h=>!['content-length','content-encoding'].includes(h.name.toLowerCase())),body:Buffer.from(JSON.stringify(payload)).toString('base64')});return;}
    }
    await send('Fetch.continueRequest',{requestId:params.requestId});
};
await send('Fetch.enable',{patterns:[{urlPattern:origin+'/account/tokens*',requestStage:'Response'}]});
const startTheme=await inspect('document.documentElement.dataset.theme');
await click('.theme-toggle');await until('!document.querySelector(".page-actions button")');
await click('h1');await key('n','KeyN');
check('Izin buat dicabut pada respons parsial: tombol, petunjuk dan N langsung tidak tersedia',await inspect('!document.querySelector("#token-name") && !document.querySelector(".workspace-shortcuts").textContent.includes("Buat token API")'));
await palette();check('Palet tidak menawarkan buat token sesudah izin dicabut',!await inspect('!!document.querySelector("[data-command=\\\"tokens.create\\\"]")'));
await closePalette();await send('Fetch.disable');
// Muat ulang data asli dan periksa tema serta layar sempit tanpa mengubah data bisnis.
await send('Page.navigate',{url:origin+'/account/tokens'});await until('!!document.querySelector(".token-list")');await hydrated();
for(const theme of ['dark','light']) {
    if(await inspect('document.documentElement.dataset.theme')!==theme){await click('.theme-toggle');await until('document.documentElement.dataset.theme==='+JSON.stringify(theme));await wait(600);}
    await palette();await shot('palet-'+theme+'.png');await closePalette();
}
await send('Emulation.setDeviceMetricsOverride',{width:320,height:850,deviceScaleFactor:1,mobile:false});await wait(200);
await palette();
check('Palet 320 piksel berada dalam viewport dan halaman tidak meluap',await inspect('document.documentElement.scrollWidth<=innerWidth && document.querySelector(".command-dialog").getBoundingClientRect().left>=0 && document.querySelector(".command-dialog").getBoundingClientRect().right<=innerWidth'));
await shot('palet-320.png');await closePalette();
await click('[aria-label="Buka navigasi"]');await until('!!document.querySelector(".mobile-sidebar")');await key('n','KeyN');
check('Drawer seluler menahan pintasan tindakan di belakangnya',!await inspect('!!document.querySelector("#token-name")'));await key('Escape');
await click('.account-menu-trigger');await until('!!document.querySelector("[role=menu]")');
const point=await inspect('(()=>{const e=[...document.querySelectorAll("[role=menuitem]")].find(e=>e.textContent.trim()==="Keluar");if(!e)return null;const r=e.getBoundingClientRect();return{x:r.x+r.width/2,y:r.y+r.height/2}})()');
await send('Input.dispatchMouseEvent',{type:'mousePressed',button:'left',clickCount:1,...point});await send('Input.dispatchMouseEvent',{type:'mouseReleased',button:'left',clickCount:1,...point});
await until('location.pathname==="/login" && !!document.querySelector("#email")');
check('Logout penutup membersihkan ruang kerja dan dialog privat',!await inspect('!!document.querySelector(".application-shell,.command-dialog,#token-name")'));
check('Tidak ada pengecualian, peringatan konsol, CSP atau respons server 500',errors.length===0 && !network.some(item=>item.status>=500));
await writeFile(join(output,'BROWSER_AUTHORIZATION.json'),JSON.stringify({hasil:'LULUS',checks,errors,network,catatan:'Penolakan UI setelah pencabutan disimulasikan pada props respons browser; hak DB lokal tidak diubah. Penolakan server diuji terpisah secara transaksional.'},null,2)+'\n');
console.log(JSON.stringify({hasil:'LULUS',pemeriksaan:checks.length}));await send('Browser.close');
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
