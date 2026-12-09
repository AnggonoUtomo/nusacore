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
        await writeFile(join(output, 'BROWSER_AFTER_FAILURE.json'), JSON.stringify({checks, errors, network, path: await inspect('location.pathname')}, null, 2) + '\n');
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
    const origin = 'http://nusacore.test';
    const privateEnv = await readFile(resolve('.env'), 'utf8');
    const password = privateEnv.match(/^NUSACORE_DEMO_PASSWORD=(.+)$/m)?.[1]?.trim().replace(/^['"]|['"]$/g, '');
    if (!password) throw new Error('Rahasia demo lokal tidak tersedia.');
    await send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 980, deviceScaleFactor: 1, mobile: false });
    await send('Page.navigate', { url: origin + '/login' });
    await until('document.readyState === "complete" && !!document.querySelector(".login-fields") && !document.querySelector(".login-fields").disabled');
    await fill('#email','demo@nusacore.test'); await fill('#password',password); await click('button.primary-button');
    await until('location.pathname === "/dashboard" && !!document.querySelector(".workspace-topbar")');
    check('HTTP lokal tidak menyimpan props privat dalam history.state', await inspect('!!history.state?.nusaPrivate && !history.state?.page && !JSON.stringify(history.state).includes("props")'));
    check('Salinan props SSR dibersihkan dari DOM sesudah bootstrap', await inspect('!document.querySelector("#app").hasAttribute("data-page")'));
    const initialTheme = await inspect('document.documentElement.dataset.theme');
    const initialCollapsed = await inspect('document.querySelector(".application-shell").dataset.collapsed === "true"');
    const iconColors=[];
    const visit = async (path,kind) => {
        await click(`.sidebar-link[href$="${path}"]`);
        await until('location.pathname === '+JSON.stringify(path)+' && document.querySelector(".page-title-group .workspace-icon")?.dataset.kind === '+JSON.stringify(kind));
        const colors=await inspect('(() => {const el=document.querySelector(".page-title-group .workspace-icon");const s=getComputedStyle(el);return {kind:el.dataset.kind,color:s.color,background:s.backgroundColor,overflow:document.documentElement.scrollWidth>innerWidth};})()');
        iconColors.push(colors); check('Ikon kepala ruang kerja '+kind+' dan tata letak',!colors.overflow);
    };
    await visit('/account/profile','user'); await visit('/account/notifications','bell'); await visit('/account/tokens','key'); await visit('/dashboard','home');
    check('Empat ruang kerja mempunyai warna ikon berbeda',new Set(iconColors.map(row=>row.color)).size===4);
    await shot('ikon-terang.png');
    await key('k','KeyK',2); await until('!!document.querySelector(".command-dialog")');
    check('Palet memakai empat ikon ruang kerja dan panduan berwarna',await inspect('new Set([...document.querySelectorAll(".command-results .workspace-icon")].map(el=>getComputedStyle(el).color)).size === 5'));
    await key('Escape'); await until('!document.querySelector(".command-dialog")');
    if (initialCollapsed) await click('[aria-label="Bentangkan bilah samping"]');
    await click('[aria-label="Lipat bilah samping"]');
    check('Navigasi terlipat mempertahankan ikon dan warna',await inspect('document.querySelector(".application-shell").dataset.collapsed === "true" && document.querySelectorAll(".desktop-sidebar .workspace-icon").length === 4'));
    await click('[aria-label="Bentangkan bilah samping"]');
    // Riwayat dan draf saat masih masuk memakai data memori yang sama.
    await visit('/account/tokens','key');
    await click('.page-actions button'); await until('!!document.querySelector("#token-name")'); await wait(200);
    await fill('#token-name','Draf riwayat aman');
    let entries = await send('Page.getNavigationHistory');
    const currentId=entries.entries[entries.currentIndex].id;
    await send('Page.navigateToHistoryEntry',{entryId:entries.entries[entries.currentIndex-1].id});
    await until('location.pathname === "/dashboard" && !document.querySelector(".nusa-form-sheet")');
    await send('Page.navigateToHistoryEntry',{entryId:currentId});
    await until('location.pathname === "/account/tokens" && !!document.querySelector("#token-name")');
    check('Kembali/Maju saat masuk tetap memulihkan draf tanpa props persisten',await inspect('document.querySelector("#token-name").value === "Draf riwayat aman" && !history.state.page'));
    await key('Escape'); await until('!!document.querySelector(".nusa-confirm-dialog")');
    await click('.nusa-confirm-dialog .primary-button'); await until('!document.querySelector(".nusa-form-sheet")');
    if(initialTheme==='dark') await click('[aria-label="Gunakan tema terang"]');
    await until('document.documentElement.dataset.theme === "light"'); await wait(600);
    await click('[aria-label="Gunakan tema gelap"]'); await until('document.documentElement.dataset.theme === "dark"'); await wait(600);
    await send('Emulation.setDeviceMetricsOverride',{width:320,height:800,deviceScaleFactor:1,mobile:false});
    await click('[aria-label="Buka navigasi"]'); await until('!!document.querySelector(".mobile-sidebar")');
    check('Navigasi seluler gelap memiliki ikon berwarna tanpa luapan',await inspect('document.querySelectorAll(".mobile-sidebar .workspace-icon").length === 4 && document.documentElement.scrollWidth <= innerWidth'));
    await shot('ikon-gelap-seluler.png'); await key('Escape');
    await send('Emulation.setDeviceMetricsOverride',{width:1440,height:980,deviceScaleFactor:1,mobile:false});
    if(initialTheme==='light') await click('[aria-label="Gunakan tema terang"]');
    if(initialCollapsed) await click('[aria-label="Lipat bilah samping"]');
    await wait(700);
    // Dokumen privat kedua, lalu Back lintas dokumen (termasuk kemungkinan bfcache).
    await send('Page.navigate',{url:origin+'/account/profile'});
    await until('document.readyState === "complete" && !!document.querySelector(".workspace-topbar") && !document.querySelector("#app").hasAttribute("data-page")');
    await send('Page.navigate',{url:origin+'/account/notifications'});
    await until('document.readyState === "complete" && location.pathname === "/account/notifications" && !!document.querySelector(".workspace-topbar") && !document.querySelector("#app").hasAttribute("data-page")');
    entries=await send('Page.getNavigationHistory');
    await send('Page.navigateToHistoryEntry',{entryId:entries.entries[entries.currentIndex-1].id});
    await until('document.readyState === "complete" && location.pathname === "/account/profile" && !!document.querySelector(".workspace-topbar") && getComputedStyle(document.querySelector("#app")).visibility !== "hidden"');
    check('Kembali lintas dokumen memvalidasi ulang halaman privat',true);
    const second = await send('Target.createTarget',{url:origin+'/account/notifications'});
    const attached = await send('Target.attachToTarget',{targetId:second.targetId,flatten:true});
    const otherSession=attached.sessionId;
    await send('Page.enable',{},otherSession); await send('Runtime.enable',{},otherSession);
    await until('!!document.querySelector(".workspace-topbar") && !document.querySelector("#app").hasAttribute("data-page")',otherSession);
    check('Tab kedua berada pada halaman privat sebelum logout',true);
    entries=await send('Page.getNavigationHistory');
    const oldEntries=entries.entries.slice(0,entries.currentIndex).filter(row=>new URL(row.url).pathname.startsWith('/account/')||new URL(row.url).pathname==='/dashboard').slice(-3).map(row=>row.id);
    await click('.account-menu-trigger'); await until('!!document.querySelector(".shell-menu")');
    await key('End'); await key('Enter');
    await until('document.readyState === "complete" && location.pathname === "/login" && !!document.querySelector("#email") && !document.querySelector(".application-shell")');
    check('Logout mengakhiri tampilan privat dan membuka login segar',true);
    await until('location.pathname === "/login" && !!document.querySelector("#email") && !document.querySelector(".application-shell")',otherSession);
    check('Tab kedua ikut menutup informasi privat setelah logout',true);
    const visiblePrivate='!!document.querySelector(".application-shell") && getComputedStyle(document.querySelector("#app")).visibility !== "hidden"';
    for (const id of [...oldEntries].reverse()) {
        await send('Page.navigateToHistoryEntry',{entryId:id});
        let exposed=false;
        for(let tick=0;tick<15;tick++){ exposed ||= await inspect(visiblePrivate); await wait(30); }
        await until('location.pathname === "/login" && !!document.querySelector("#email") && !document.querySelector(".application-shell")');
        check('Entri privat lama '+id+' tidak menampilkan isi saat Back/Maju',!exposed);
    }
    await send('Page.navigate',{url:origin+'/account/profile'});
    await until('document.readyState === "complete" && location.pathname === "/login" && !!document.querySelector("#email")');
    check('Permintaan server segar sesudah logout tetap ditolak',await inspect('!document.querySelector(".application-shell")'));
    check('Tanpa galat JavaScript/hidrasi/CSP',errors.length===0);
    check('Tanpa respons 500',!network.some(row=>row.status>=500));
    await writeFile(join(output,'BROWSER_AFTER.json'),JSON.stringify({hasil:'LULUS',checks,iconColors,errors,network,catatan:'Browser HTTP lokal; HTTPS dibuktikan flag server melalui PHP, bukan klaim pengujian sertifikat produksi. Riwayat menyimpan penanda tanpa props privat; pemeriksaan tidak menyalin kuki/kredensial/isi permintaan.'},null,2)+'\n');
    console.log(JSON.stringify({hasil:'LULUS',pemeriksaan:checks.length,kesalahan:errors.length}));
    await send('Page.bringToFront');
    await shot('keluar-riwayat-aman.png');
    await send('Browser.close');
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
