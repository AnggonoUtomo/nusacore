// Rekaman pemeriksaan awal sebelum revisi 2; bukti UI terbaru ada di REVISION_BROWSER_VERIFICATION.json.
import { spawn } from 'node:child_process';
import { mkdtemp, readFile, writeFile } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join, resolve, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import net from 'node:net';

const output = dirname(fileURLToPath(import.meta.url));
const profile = await mkdtemp(join(tmpdir(), 'nusacore-browser-'));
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
    const network = [];
    socket.onmessage = ({ data }) => {
        const message = JSON.parse(data);
        if (message.id) {
            const item = pending.get(message.id);
            if (!item) return;
            clearTimeout(item.timer); pending.delete(message.id);
            message.error ? item.reject(new Error(JSON.stringify(message.error))) : item.resolve(message.result);
        }
        if (message.method === 'Runtime.exceptionThrown') errors.push('Pengecualian JavaScript');
        if (message.method === 'Runtime.consoleAPICalled' && ['error', 'warning'].includes(message.params.type)) errors.push('Pesan konsol ' + message.params.type);
        if (message.method === 'Log.entryAdded' && message.params.entry.source === 'security' && message.params.entry.level === 'error') errors.push('Pelanggaran kebijakan keamanan peramban');
        if (message.method === 'Network.responseReceived') {
            const { response, type } = message.params;
            if (response.url.startsWith('http://nusacore.test')) network.push({ path: new URL(response.url).pathname, status: response.status, type });
        }
    };
    const send = (method, params = {}) => new Promise((resolve, reject) => {
        const id = ++nextId;
        const timer = setTimeout(() => { pending.delete(id); reject(new Error('Batas waktu CDP: ' + method)); }, 15000);
        pending.set(id, { resolve, reject, timer }); socket.send(JSON.stringify({ id, method, params }));
    });
    const inspect = async expression => {
        const result = await send('Runtime.evaluate', { expression, returnByValue: true });
        if (result.exceptionDetails) throw new Error('Pemeriksaan DOM tidak sah: ' + expression);
        return result.result.value;
    };
    await send('Page.enable'); await send('Runtime.enable'); await send('Network.enable'); await send('Log.enable');
    const checks = [];
    const check = (name, passed) => { checks.push({ pemeriksaan: name, lulus: !!passed }); if (!passed) throw new Error('Pemeriksaan gagal: ' + name); console.log('LULUS: ' + name); };
    const until = async expression => {
        for (let attempt = 0; attempt < 120; attempt++) { if (await inspect(expression)) return; await wait(100); }
        throw new Error('Keadaan belum tercapai: ' + expression);
    };
    const key = async (key, code = key, modifiers = 0) => {
        await send('Input.dispatchKeyEvent', { type: 'keyDown', key, code, modifiers });
        await send('Input.dispatchKeyEvent', { type: 'keyUp', key, code, modifiers });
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
    };
    const fill = async (selector, value) => {
        await click(selector); await key('a', 'KeyA', 2); await send('Input.insertText', { text: value });
    };
    const shot = async filename => {
        check('Tangkapan tanpa rahasia: ' + filename, await inspect('!document.querySelector("#issued-token") && !document.querySelector("#password")?.value'));
        const capture = await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false });
        await writeFile(join(output, filename), Buffer.from(capture.data, 'base64'));
    };
    const origin = 'http://nusacore.test';
    const privateEnv = await readFile(resolve('.env'), 'utf8');
    const password = privateEnv.match(/^NUSACORE_DEMO_PASSWORD=(.+)$/m)?.[1]?.trim();
    if (!password) throw new Error('Rahasia demo lokal tidak tersedia.');
    await send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 980, deviceScaleFactor: 1, mobile: false });
    await send('Page.navigate', { url: origin + '/login' });
    await until('document.readyState === "complete" && !!document.querySelector("#email")');
    await fill('#email', 'demo@nusacore.test'); await fill('#password', password); await click('button.primary-button');
    await until('location.pathname === "/dashboard" && !!document.querySelector(".workspace-topbar")');
    check('Masuk dan kerangka terlindungi berfungsi', true);
    check('Dasbor SSR dan tanpa luapan', await inspect('document.getElementById("app").dataset.serverRendered === "true" && document.documentElement.scrollWidth <= innerWidth'));
    check('Navigasi sesuai rute yang tersedia', await inspect(`document.querySelectorAll('.desktop-sidebar .sidebar-link').length === 4 && !document.querySelector('a[href$="/users"]')`));
    await shot('dasbor-terbuka.png');

    await click('button[aria-label="Lipat bilah samping"]');
    await until('document.querySelector(".application-shell").dataset.collapsed === "true" && !document.querySelector(".desktop-collapse").disabled');
    const point = await pointOf('.desktop-sidebar a[aria-label="Token API"]');
    await send('Input.dispatchMouseEvent', { type: 'mouseMoved', ...point });
    await until('!!document.querySelector(".shell-tooltip")');
    check('Petunjuk bilah terlipat utuh dan melalui portal', await inspect('(() => { const el=document.querySelector(".shell-tooltip");const r=el.getBoundingClientRect();return !el.closest(".desktop-sidebar") && r.left >= 0 && r.right < innerWidth && r.width > 45; })()'));
    await shot('dasbor-terlipat.png');
    await send('Input.dispatchMouseEvent', { type: 'mouseMoved', x: 700, y: 400 });
    await click('button[aria-label="Bentangkan bilah samping"]');
    await until('document.querySelector(".application-shell").dataset.collapsed === "false" && !document.querySelector(".desktop-collapse").disabled');

    const accents = ['default', 'clean-default', 'grey', 'stone', 'forest', 'ruby', 'quartz', 'aurora', 'cooper', 'safron', 'plum'];
    const contrastResults = [];
    await click('button[aria-label="Atur tampilan"]');
    await until('!!document.querySelector(".appearance-popover")');
    for (const theme of ['light', 'dark']) {
        await click('.theme-options button:nth-child(' + (theme === 'light' ? 1 : 2) + ')');
        await until('document.documentElement.dataset.theme === ' + JSON.stringify(theme) + ' && !document.querySelector(".accent-fieldset").disabled');
        for (const accent of accents) {
            await click('[data-accent-choice="' + accent + '"]');
            await until('document.documentElement.dataset.accent === ' + JSON.stringify(accent) + ' && !document.querySelector(".accent-fieldset").disabled');
            check('Menu tetap terbuka dan aksen tersimpan: ' + theme + '/' + accent, await inspect(`!!document.querySelector('.appearance-popover') && document.querySelector('[data-accent-choice="${accent}"]').getAttribute('aria-checked') === 'true'`));
            const colors = await inspect('({ accent: getComputedStyle(document.documentElement).getPropertyValue("--app-accent").trim(), foreground: getComputedStyle(document.documentElement).getPropertyValue("--app-accent-foreground").trim() })');
            const rgb = hex => { const value=hex.replace('#',''); const full=value.length===3?value.split('').map(c=>c+c).join(''):value; return [0,2,4].map(i=>parseInt(full.slice(i,i+2),16)/255).map(v=>v<=.04045?v/12.92:((v+.055)/1.055)**2.4); };
            const luminance = color => { const [r,g,b]=rgb(color);return .2126*r+.7152*g+.0722*b; };
            const [a,b]=[luminance(colors.accent),luminance(colors.foreground)].sort((x,y)=>y-x);
            const ratio=(a+.05)/(b+.05);
            contrastResults.push({ theme, accent, ratio: Number(ratio.toFixed(2)) });
            check('Kontras teks tindakan minimal 4,5: ' + theme + '/' + accent, ratio >= 4.5);
        }
    }
    await key('Escape');
    await until('!document.querySelector(".appearance-popover")');
    check('Escape mengembalikan fokus pengaturan', await inspect('document.activeElement.getAttribute("aria-label") === "Atur tampilan"'));
    await shot('dasbor-gelap-plum.png');

    const cookies = (await send('Network.getCookies', { urls: [origin] })).cookies;
    const cookieHeader = cookies.map(item => item.name + '=' + item.value).join('; ');
    const initial = await fetch(origin + '/dashboard', { headers: { Cookie: cookieHeader } });
    const html = await initial.text();
    check('HTML awal mengikuti tema dan aksen tersimpan', html.includes('data-theme="dark"') && html.includes('data-accent="plum"') && html.includes('data-server-rendered="true"'));
    await send('Page.navigate', { url: origin + '/dashboard' });
    await until('document.readyState === "complete" && !!document.querySelector(".workspace-topbar")');
    check('Muat ulang mempertahankan pilihan', await inspect('document.documentElement.dataset.theme === "dark" && document.documentElement.dataset.accent === "plum"'));
    await click('.account-menu-trigger'); await until('!!document.querySelector(".shell-menu")');
    await click('.shell-menu a[href="' + origin + '/account/profile"]');
    await until('location.pathname === "/account/profile" && !!document.querySelector(".profile-grid")');
    check('Profil dan avatar inisial stabil', await inspect('document.querySelector(".profile-identity .nusa-avatar").textContent === "RP" && document.querySelector("h1").textContent === "Profil saya"'));
    await shot('profil-gelap.png');

    await click('.desktop-sidebar a[href="' + origin + '/account/tokens"]');
    await until('location.pathname === "/account/tokens" && !!document.querySelector("#token-name")');
    await send('Input.dispatchMouseEvent', { type: 'mouseWheel', x: 950, y: 650, deltaX: 0, deltaY: 600 });
    await wait(250);
    check('Bilah atas dan kepala samping melekat dengan efek kaca', await inspect('Math.abs(document.querySelector(".workspace-topbar").getBoundingClientRect().top) < 1 && Math.abs(document.querySelector(".sidebar-brand").getBoundingClientRect().top) < 1 && getComputedStyle(document.querySelector(".workspace-topbar")).backdropFilter.includes("blur")'));
    const noCsrf = await fetch(origin + '/account/preferences', { method: 'PATCH', headers: { Cookie: cookieHeader, Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ accent: 'ruby' }) });
    check('Preferensi Web tetap dilindungi CSRF', noCsrf.status === 419);
    const apiCookie = await fetch(origin + '/api/v1/me', { headers: { Cookie: cookieHeader, Accept: 'application/json' } });
    check('API tetap menolak kuki Web', apiCookie.status === 401);

    await send('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 1, mobile: true });
    await send('Page.navigate', { url: origin + '/dashboard' });
    await until('document.readyState === "complete" && !!document.querySelector(".mobile-navigation-trigger")');
    check('Tata letak seluler tanpa luapan', await inspect('document.documentElement.scrollWidth <= innerWidth'));
    await click('.mobile-navigation-trigger');
    await until('!!document.querySelector(".mobile-sidebar")');
    check('Panel seluler dapat diakses', await inspect('document.querySelector(".mobile-sidebar").getAttribute("role") === "dialog" && document.querySelector(".mobile-sidebar").contains(document.activeElement)'));
    await shot('navigasi-seluler-gelap.png');
    await key('Tab');
    check('Fokus papan ketik tetap dalam panel', await inspect('document.querySelector(".mobile-sidebar").contains(document.activeElement)'));
    await key('Escape');
    await until('!document.querySelector(".mobile-sidebar")');
    check('Panel tutup dan fokus kembali ke pemicu', await inspect('document.activeElement.classList.contains("mobile-navigation-trigger")'));
    await click('.mobile-navigation-trigger');
    await until('!!document.querySelector(".mobile-sidebar")');
    await click('.mobile-sidebar a[href="' + origin + '/account/notifications"]');
    await until('location.pathname === "/account/notifications" && !!document.querySelector(".notification-page")');
    check('Navigasi menutup panel seluler', await inspect('!document.querySelector(".mobile-sidebar")'));
    await shot('notifikasi-seluler-gelap.png');
    const unreadBefore = await inspect('document.querySelector(".notification-page-heading .shell-count").textContent');
    await click('.notification-rows li[data-unread=true] button');
    await until('document.querySelectorAll(".notification-rows li[data-unread=true]").length === 1');
    check('Tandai satu notifikasi memperbarui jumlah', unreadBefore.startsWith('2') && await inspect('document.querySelector(".notification-page-heading .shell-count").textContent.startsWith("1")'));
    await click('.page-actions button');
    await until('document.querySelectorAll(".notification-rows li[data-unread=true]").length === 0');
    check('Tandai semua konsisten dan tersimpan', await inspect('document.querySelector(".notification-page-heading .shell-count").textContent.startsWith("0") && !document.querySelector(".notification-dot")'));

    await click('button[aria-label="Atur tampilan"]');
    await until('!!document.querySelector(".appearance-popover")');
    await click('.theme-options button:first-child');
    await until('document.documentElement.dataset.theme === "light" && !document.querySelector(".accent-fieldset").disabled');
    await click('[data-accent-choice="default"]');
    await until('document.documentElement.dataset.accent === "default" && !document.querySelector(".accent-fieldset").disabled');
    await key('Escape');
    await shot('notifikasi-seluler-terang.png');
    await click('.account-menu-trigger');
    await until('!!document.querySelector(".shell-menu")');
    await key('End'); await key('Enter');
    await until('location.pathname === "/login" && !!document.querySelector("#email")');
    check('Keluar melalui menu akun dengan papan ketik', true);
    check('Tidak ada galat hidrasi, konsol atau pelanggaran CSP', errors.length === 0);
    const result = { hasil: 'LULUS', checks, contrast: contrastResults, errors, network };
    await writeFile(join(output, 'BROWSER_VERIFICATION.json'), JSON.stringify(result, null, 2) + '\n');
    console.log(JSON.stringify({ hasil: result.hasil, pemeriksaan: checks.length, kontras: contrastResults.length, kesalahan: errors.length }));
    await send('Browser.close');
} finally {
    socket?.close(); browser.kill();
}
