// Pemeriksaan formulir melalui masukan native; rahasia tidak dicetak atau disimpan.
import { spawn } from 'node:child_process';
import { mkdtemp, readFile, writeFile, rm, realpath, lstat } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join, resolve, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import net from 'node:net';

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
    const pausedRequests = [];
    const privacyAttributes = [];
    let dialogAccept = false;
    const dialogs = [];
    const network = [];
    socket.onmessage = ({ data }) => {
        const message = JSON.parse(data);
        if (message.id) {
            const item = pending.get(message.id);
            if (!item) return;
            clearTimeout(item.timer); pending.delete(message.id);
            message.error ? item.reject(new Error('Permintaan CDP ditolak.')) : item.resolve(message.result);
        }
        if (message.method === 'Page.javascriptDialogOpening') { dialogs.push(message.params.type); void send('Page.handleJavaScriptDialog', { accept: dialogAccept }); }
        if (message.method === 'DOM.attributeModified' && ['data-private-page','inert'].includes(message.params.name)) privacyAttributes.push({sessionId:message.sessionId,nodeId:message.params.nodeId,name:message.params.name,value:message.params.value});
        if (message.method === 'Fetch.requestPaused') pausedRequests.push({id:message.params.requestId,sessionId:message.sessionId});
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
    const check = (name, passed) => { checks.push({ pemeriksaan: name, lulus: !!passed }); if (!passed) throw new Error('Pemeriksaan gagal: ' + name); console.log('LULUS: ' + name); };
    const until = async (expression, sessionId) => {
        for (let attempt = 0; attempt < 120; attempt++) { if (await inspect(expression, sessionId)) return; await wait(100); }
        await writeFile(join(output, 'BROWSER_AFTER_FAILURE.json'), JSON.stringify({checks, errors, network, path: await inspect('location.pathname'), sessionPath: await inspect('location.pathname',sessionId), portalDiagnostic:await inspect('({inert:document.body.inert,hidden:document.documentElement.dataset.privatePage,button:document.querySelector(".page-actions button")?.getBoundingClientRect().toJSON(),viewport:{w:innerWidth,h:innerHeight}})',sessionId)}, null, 2) + '\n');
        throw new Error('Keadaan belum tercapai: ' + expression);
    };
    const key = async (key, code = key, modifiers = 0) => {
        const windowsVirtualKeyCode = { a: 65, Enter: 13, End: 35, Backspace: 8, Escape: 27, Tab: 9 }[key];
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
    const origin='http://nusacore.test';
    const password=(await readFile(resolve('.env'),'utf8')).match(/^NUSACORE_DEMO_PASSWORD=(.+)$/m)?.[1]?.trim().replace(/^['"]|['"]$/g,'');
    if(!password)throw new Error('Rahasia demo tidak tersedia.');
    await send('Emulation.setDeviceMetricsOverride',{width:1440,height:980,deviceScaleFactor:1,mobile:false});
    await send('Page.navigate',{url:origin+'/login'});
    await until('document.readyState === "complete" && !!document.querySelector(".login-fields") && !document.querySelector(".login-fields").disabled');
    await fill('#email','demo@nusacore.test');await fill('#password',password);await click('button.primary-button');
    await until('location.pathname === "/dashboard" && !!document.querySelector(".workspace-topbar")');
    const second=await send('Target.createTarget',{url:origin+'/account/tokens'});
    const {sessionId:sid}=await send('Target.attachToTarget',{targetId:second.targetId,flatten:true});
    await send('Page.enable',{},sid);await send('Runtime.enable',{},sid);await send('Network.enable',{},sid);
    await until('!!document.querySelector(".page-actions button") && !document.querySelector("#app").hasAttribute("data-page")',sid);
    const clickOther=async selector=>{
        const point=await inspect('(() => {const r=document.querySelector('+JSON.stringify(selector)+').getBoundingClientRect();return {x:r.x+r.width/2,y:r.y+r.height/2};})()',sid);
        await send('Input.dispatchMouseEvent',{type:'mousePressed',button:'left',clickCount:1,...point},sid);
        await send('Input.dispatchMouseEvent',{type:'mouseReleased',button:'left',clickCount:1,...point},sid);
        await wait(150);
    };
    await send('Page.bringToFront',{},sid);
    await until('Object.keys(document.querySelector(".page-actions button")).some(key=>key.startsWith("__reactProps"))',sid);
    await clickOther('.page-actions button');await until('!!document.querySelector("#token-name")',sid);await wait(200);
    await clickOther('#token-name');await send('Input.insertText',{text:'Draf tab kedua'},sid);
    await until('document.querySelector(".form-sheet-footer")?.textContent.includes("Ada perubahan")',sid);
    check('Tab kedua memiliki draf dalam panel portal sebelum keluar',await inspect('document.querySelector("#token-name").value === "Draf tab kedua" && document.querySelector(".nusa-form-sheet").getClientRects().length > 0',sid));
    await send('DOM.enable',{},sid);
    const dom=await send('DOM.getDocument',{depth:2},sid);
    const html=dom.root.children.find(node=>node.nodeName==='HTML');
    const bodyNode=html.children.find(node=>node.nodeName==='BODY');
    const bodyRule=await inspect('(() => {const scan=rules=>[...rules].some(rule=>rule.selectorText?.includes("data-private-page") && rule.selectorText.includes("body") && rule.style?.display==="none" && rule.style.getPropertyPriority("display")==="important" || rule.cssRules && scan(rule.cssRules));return [...document.styleSheets].some(sheet=>scan(sheet.cssRules));})()',sid);
    check('Aturan CSS menutup seluruh body termasuk portal tersedia',bodyRule);
    await send('Fetch.enable',{patterns:[{urlPattern:origin+'/login',requestStage:'Request'}]},sid);
    await send('Page.bringToFront');await click('.account-menu-trigger');await until('!!document.querySelector(".shell-menu")');await key('End');await key('Enter');
    for(let attempt=0;attempt<100&&!pausedRequests.some(row=>row.sessionId===sid);attempt++)await wait(50);
    if(!pausedRequests.some(row=>row.sessionId===sid))throw new Error('Navigasi login tab kedua belum tertahan.');
    await wait(1500);
    check('Sebelum navigasi tertahan selesai, penanda tutup body dan inert sudah diterapkan',privacyAttributes.some(row=>row.sessionId===sid && row.nodeId===html.nodeId && row.name==='data-private-page' && row.value==='hidden') && privacyAttributes.some(row=>row.sessionId===sid && row.nodeId===bodyNode.nodeId && row.name==='inert'));
    for(const row of pausedRequests.filter(row=>row.sessionId===sid))await send('Fetch.continueRequest',{requestId:row.id},sid);
    await send('Fetch.disable',{},sid);
    await until('location.pathname === "/login" && !!document.querySelector("#email") && !document.body.inert',sid);
    check('Tab kedua mencapai login tanpa dialog draf atau sisa panel privat',await inspect('!document.querySelector(".application-shell,.nusa-form-sheet") && getComputedStyle(document.body).display !== "none"',sid)&&dialogs.length===0);
    await until('location.pathname === "/login" && !!document.querySelector("#email") && !document.body.inert');
    check('Login akhir SSR dan tanpa galat JavaScript/CSP/500',await inspect('document.querySelector("#app").dataset.serverRendered === "true"')&&errors.length===0&&!network.some(row=>row.status>=500));
    await writeFile(join(output,'BROWSER_PORTAL.json'),JSON.stringify({hasil:'LULUS',checks,errors,network,dialogs,privacyAttributes,catatan:'Kasus tambahan portal di luar #app; aturan CSS aktual dan kejadian DOM hidden/inert diamati sebelum navigasi, bukan evaluasi JS di konteks yang sudah dibongkar. Tab kedua berdraf dan permintaan login ditahan 1.500 ms melalui Fetch CDP tanpa membaca header/body; tidak mengulang ikon/seluruh riwayat yang tidak berubah.'},null,2)+'\n');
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
