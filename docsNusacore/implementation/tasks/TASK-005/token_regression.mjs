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
        console.log(JSON.stringify({ keadaan: await inspect('({path:location.pathname,title:document.title,alert:document.querySelector("#email-error")?.textContent,emailEmpty:!document.querySelector("#email")?.value,passwordEmpty:!document.querySelector("#password")?.value})'), network, errors }));
        throw new Error('Keadaan belum tercapai: ' + expression);
    };
    const key = async (key, code = key, modifiers = 0) => {
        await send('Input.dispatchKeyEvent', { type: 'keyDown', key, code, modifiers });
        await send('Input.dispatchKeyEvent', { type: 'keyUp', key, code, modifiers: 0 });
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
    await wait(300);
    await fill('#email', 'demo@nusacore.test'); await fill('#password', password); await click('button.primary-button');
    await until('location.pathname === "/dashboard" && !!document.querySelector(".workspace-topbar")');
    check('Masuk dan kerangka terlindungi berfungsi', true);
    check('Dasbor SSR dan tanpa luapan', await inspect('document.getElementById("app").dataset.serverRendered === "true" && document.documentElement.scrollWidth <= innerWidth'));
    const cookies = (await send('Network.getCookies', { urls: [origin] })).cookies;
    const cookieHeader = cookies.map(item => item.name + '=' + item.value).join('; ');
    for (const path of ['/dashboard', '/account/profile', '/account/notifications', '/account/tokens']) {
        const response = await fetch(origin + path, { headers: { Cookie: cookieHeader } });
        const html = await response.text();
        check('HTML SSR halaman ' + path, response.status === 200 && html.includes('data-server-rendered="true"') && html.includes('workspace-topbar'));
    }
    await click('button[aria-label^="Notifikasi,"]');
    await until('!!document.querySelector(".notifications-popover")');
    check('Pusat notifikasi bilah atas menampilkan data akun', await inspect('document.querySelectorAll(".notification-preview li").length === 2 && !!document.querySelector(".notification-footer-link")'));
    await key('Escape');
    await send('Emulation.setDeviceMetricsOverride', { width: 1280, height: 360, deviceScaleFactor: 1, mobile: false });
    await wait(250);
    await send('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Control', code: 'ControlLeft', windowsVirtualKeyCode: 17, modifiers: 0 });
    await send('Input.dispatchMouseEvent', { type: 'mouseMoved', x: 120, y: 200 });
    await send('Input.dispatchMouseEvent', { type: 'mouseWheel', x: 120, y: 200, deltaX: 0, deltaY: 250, modifiers: 0 });
    await wait(300);
    if (!await inspect('document.querySelector(".sidebar-scroll").scrollTop > 0')) {
        await send('Input.synthesizeScrollGesture', { x: 120, y: 200, yDistance: -250, gestureSourceType: 'mouse', speed: 600 });
        await wait(300);
    }
    if (!await inspect('document.querySelector(".sidebar-scroll").scrollTop > 0')) {
        for (let index=0; index<9; index++) { await key('Tab'); await wait(40); }
    }
    check('Bilah samping bergulir mandiri dengan kepala tetap', await inspect('document.querySelector(".sidebar-scroll").scrollTop > 0 && Math.abs(document.querySelector(".sidebar-brand").getBoundingClientRect().top) < 1 && getComputedStyle(document.querySelector(".sidebar-scroll")).scrollbarWidth === "none"'));
    await send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 980, deviceScaleFactor: 1, mobile: false });
    await click('button[aria-label="Atur tampilan"]');
    await until('!!document.querySelector(".appearance-popover")');
    const originalAccent = await inspect('document.documentElement.dataset.accent');
    await click('[data-accent-choice="' + originalAccent + '"]');
    await key('ArrowRight');
    await until('document.documentElement.dataset.accent !== ' + JSON.stringify(originalAccent) + ' && !document.querySelector(".accent-fieldset").disabled');
    check('Pilihan aksen dapat diubah dengan tombol panah', await inspect('!!document.querySelector(".appearance-popover")'));
    await click('[data-accent-choice="' + originalAccent + '"]');
    await until('document.documentElement.dataset.accent === ' + JSON.stringify(originalAccent) + ' && !document.querySelector(".accent-fieldset").disabled');
    await click('.theme-options button:last-child');
    await until('document.documentElement.dataset.theme === "dark" && !document.querySelector(".accent-fieldset").disabled');
    await key('Escape');
    await click('.desktop-sidebar a[href="' + origin + '/account/tokens"]');
    await until('location.pathname === "/account/tokens" && !!document.querySelector("#token-name")');
    await fill('#token-name', 'Verifikasi kerangka');
    await click('.token-form button.primary-button');
    await until('!!document.querySelector("#issued-token")');
    let secret = await inspect('document.querySelector("#issued-token").value');
    check('Rahasia token tetap sekali dan di luar riwayat', await inspect('!JSON.stringify(history.state).includes(document.querySelector("#issued-token").value)'));
    const api = await fetch(origin + '/api/v1/me', { headers: { Authorization: 'Bearer ' + secret, Accept: 'application/json' } });
    check('Token dari kerangka baru dapat digunakan', api.status === 200);
    await click('.secret-notice button');
    await until('!document.querySelector("#issued-token")');
    await click('.danger-text');
    await until('!!document.querySelector(".revoke-confirm")');
    check('Konfirmasi pencabutan mengikuti tema akun', await inspect('getComputedStyle(document.querySelector(".revoke-confirm")).backgroundColor === "rgb(68, 35, 48)"'));
    await shot('token-konfirmasi-gelap.png');
    await click('.revoke-confirm .text-button');
    check('Pembatalan pencabutan tetap tersedia', await inspect('!document.querySelector(".revoke-confirm")'));
    await click('.danger-text'); await click('.danger-button');
    await until('!!document.querySelector(".empty-state")');
    const revoked = await fetch(origin + '/api/v1/me', { headers: { Authorization: 'Bearer ' + secret, Accept: 'application/json' } });
    secret = null;
    check('Pencabutan dari kerangka baru langsung berlaku', revoked.status === 401);
    await click('button[aria-label="Atur tampilan"]');
    await until('!!document.querySelector(".appearance-popover")');
    await click('.theme-options button:first-child');
    await until('document.documentElement.dataset.theme === "light" && !document.querySelector(".accent-fieldset").disabled');
    await key('Escape');
    await click('.account-menu-trigger');
    await until('!!document.querySelector(".shell-menu")');
    await key('End'); await key('Enter');
    await until('location.pathname === "/login"');
    check('Tidak ada galat konsol atau pelanggaran CSP', errors.length === 0);
    const result = { hasil: 'LULUS', checks, errors, network };
    await writeFile(join(output, 'TOKEN_REGRESSION.json'), JSON.stringify(result, null, 2) + '\n');
    console.log(JSON.stringify({ hasil: result.hasil, pemeriksaan: checks.length, kesalahan: errors.length }));
    await send('Browser.close');
} finally {
    socket?.close(); browser.kill();
}
