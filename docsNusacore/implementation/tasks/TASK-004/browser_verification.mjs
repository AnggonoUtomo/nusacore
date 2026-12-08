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
    const inspect = async expression => (await send('Runtime.evaluate', { expression, returnByValue: true })).result.value;
    await send('Page.enable'); await send('Runtime.enable'); await send('Network.enable'); await send('Log.enable');
    const checks = [];
    const check = (name, passed) => { checks.push({ pemeriksaan: name, lulus: !!passed }); if (!passed) throw new Error('Pemeriksaan gagal: ' + name); console.log('LULUS: ' + name); };
    const until = async expression => {
        for (let attempt = 0; attempt < 100; attempt++) {
            if (await inspect(expression)) return;
            await wait(100);
        }
        throw new Error('Keadaan halaman tidak tercapai.');
    };
    const click = async selector => {
        let point = await inspect(`(() => { const el=document.querySelector(${JSON.stringify(selector)}); if(!el) return null; const r=el.getBoundingClientRect(); return {x:r.x+r.width/2,y:r.y+r.height/2}; })()`);
        if (!point) throw new Error('Elemen tidak ditemukan: ' + selector);
        const viewportHeight = await inspect('innerHeight');
        if (point.y < 0 || point.y > viewportHeight - 30) {
            await send('Input.dispatchMouseEvent', { type: 'mouseWheel', x: 100, y: viewportHeight / 2, deltaX: 0, deltaY: point.y - viewportHeight / 2 });
            await wait(150);
            point = await inspect(`(() => { const r=document.querySelector(${JSON.stringify(selector)}).getBoundingClientRect(); return {x:r.x+r.width/2,y:r.y+r.height/2}; })()`);
        }
        await send('Input.dispatchMouseEvent', { type: 'mousePressed', button: 'left', clickCount: 1, ...point });
        await send('Input.dispatchMouseEvent', { type: 'mouseReleased', button: 'left', clickCount: 1, ...point });
    };
    const fill = async (selector, value) => {
        await click(selector);
        await send('Input.dispatchKeyEvent', { type: 'keyDown', key: 'a', code: 'KeyA', windowsVirtualKeyCode: 65, modifiers: 2 });
        await send('Input.dispatchKeyEvent', { type: 'keyUp', key: 'a', code: 'KeyA', windowsVirtualKeyCode: 65, modifiers: 2 });
        await send('Input.insertText', { text: value });
    };
    const shot = async filename => {
        check('Tangkapan tanpa rahasia: ' + filename, await inspect('!document.querySelector("#issued-token") && !document.querySelector("#password")?.value'));
        const metrics = await send('Page.getLayoutMetrics');
        const capture = await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: true, clip: { x: 0, y: 0, width: metrics.cssContentSize.width, height: metrics.cssContentSize.height, scale: 1 } });
        await writeFile(join(output, filename), Buffer.from(capture.data, 'base64'));
    };
    const envText = await readFile(resolve('.env'), 'utf8');
    const password = envText.match(/^NUSACORE_DEMO_PASSWORD=(.+)$/m)?.[1]?.trim();
    if (!password) throw new Error('Rahasia demo lokal belum tersedia.');
    const email = 'demo@nusacore.test';
    const origin = 'http://nusacore.test';
    const loginHtml = await (await fetch(origin + '/login')).text();
    check('HTML halaman masuk dirender server', loginHtml.includes('data-server-rendered="true"') && loginHtml.includes('Masuk ke NusaCore'));

    for (const [name, width, height, mobile, color] of [['desktop', 1360, 900, false, 'light'], ['seluler', 390, 844, true, 'light'], ['seluler-gelap', 390, 844, true, 'dark']]) {
        await send('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile });
        await send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-color-scheme', value: color }] });
        await send('Page.navigate', { url: origin + '/login' });
        await until('document.readyState === "complete" && !!document.querySelector("#email")');
        await wait(150);
        check('Tanpa luapan horizontal: ' + name, await inspect('document.documentElement.scrollWidth <= innerWidth'));
        check('Bahasa dan hidrasi: ' + name, await inspect('document.documentElement.lang === "id" && document.getElementById("app").dataset.serverRendered === "true"'));
        await shot('masuk-' + name + '.png');
    }
    await send('Emulation.setDeviceMetricsOverride', { width: 1360, height: 900, deviceScaleFactor: 1, mobile: false });
    await send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-color-scheme', value: 'light' }] });
    await send('Page.navigate', { url: origin + '/login' });
    await until('document.readyState === "complete" && !!document.querySelector("#email")');
    await fill('#email', email);
    await fill('#password', 'Kata-sandi-salah123!');
    await click('button.primary-button');
    await until('!!document.querySelector("#email-error") && !document.querySelector("#password").value');
    check('Kesalahan masuk generik dan kata sandi dibersihkan', await inspect('document.querySelector("#email-error").textContent === "Surel atau kata sandi tidak sesuai."'));
    await fill('#password', password);
    await click('input[name="remember"]');
    await click('button.primary-button');
    await until('location.pathname === "/dashboard" && document.querySelector("h1")?.textContent.includes("Raka Pratama")');
    check('Masuk melalui formulir Web', true);
    const cookies = (await send('Network.getCookies', { urls: [origin] })).cookies;
    const cookieHeader = cookies.map(item => item.name + '=' + item.value).join('; ');
    const remember = cookies.find(item => item.name.startsWith('remember_web_'));
    check('Kuki ingat saya dibatasi 14 hari dan HttpOnly', remember?.httpOnly && remember?.sameSite === 'Lax' && Math.abs(remember.expires - Date.now()/1000 - 14*86400) < 10);
    const protectedHtml = await fetch(origin + '/dashboard', { headers: { Cookie: cookieHeader } });
    const protectedText = await protectedHtml.text();
    check('Beranda terlindungi memakai SSR dan no-store', protectedText.includes('data-server-rendered="true"') && protectedText.includes('Raka Pratama') && protectedHtml.headers.get('cache-control')?.includes('no-store'));
    const cookieApi = await fetch(origin + '/api/v1/me', { headers: { Cookie: cookieHeader, Accept: 'application/json' } });
    check('API menolak kuki Web yang sah', cookieApi.status === 401);
    const csrfAttempt = await fetch(origin + '/account/tokens', { method: 'POST', headers: { Cookie: cookieHeader, Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ name: 'Tanpa CSRF' }) });
    check('Mutasi Web tanpa CSRF ditolak', csrfAttempt.status === 419);
    await click('a[href="' + origin + '/account/tokens"]');
    await until('location.pathname === "/account/tokens" && !!document.querySelector("#token-name")');
    check('Daftar token awal kosong', await inspect('!!document.querySelector(".empty-state")'));
    await shot('token-desktop-kosong.png');
    await fill('#token-name', 'Verifikasi peramban');
    await click('.token-form button.primary-button');
    await until('!!document.querySelector("#issued-token")');
    check('Penerbitan membawa pengguna ke pemberitahuan rahasia', await inspect('document.querySelector("#secret-heading").getBoundingClientRect().top >= 0 && document.querySelector("#secret-heading").getBoundingClientRect().bottom < innerHeight'));
    let plainToken = await inspect('document.querySelector("#issued-token").value');
    check('Rahasia sekali ditampilkan setelah penerbitan', typeof plainToken === 'string' && plainToken.includes('|'));
    const profile = await fetch(origin + '/api/v1/me', { headers: { Authorization: 'Bearer ' + plainToken, Accept: 'application/json' } });
    const profileData = await profile.json();
    check('Token hasil Web dapat membaca identitas lewat API', profile.status === 200 && profileData.data.email === email && !('password' in profileData.data));
    check('Flash rahasia tidak masuk riwayat Inertia', await inspect('!JSON.stringify(history.state).includes(document.querySelector("#issued-token").value)'));
    await click('.secret-notice button');
    await until('!document.querySelector("#issued-token")');
    await shot('token-desktop.png');
    await send('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 1, mobile: true });
    await send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-color-scheme', value: 'dark' }] });
    await send('Page.navigate', { url: origin + '/account/tokens' });
    await until('document.readyState === "complete" && !!document.querySelector(".tokens")');
    check('Muat ulang tidak memperlihatkan rahasia kembali', await inspect('!document.querySelector("#issued-token")'));
    check('Token seluler tanpa luapan dan SSR aktif', await inspect('document.documentElement.scrollWidth <= innerWidth && document.getElementById("app").dataset.serverRendered === "true"'));
    await shot('token-seluler-gelap.png');
    await send('Emulation.setDeviceMetricsOverride', { width: 1360, height: 900, deviceScaleFactor: 1, mobile: false });
    await send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-color-scheme', value: 'light' }] });
    await click('.danger-text');
    await until('!!document.querySelector(".revoke-confirm")');
    await click('.revoke-confirm .text-button');
    check('Pencabutan dapat dibatalkan', await inspect('!document.querySelector(".revoke-confirm") && !!document.querySelector(".tokens")'));
    await click('.danger-text');
    await click('.danger-button');
    await until('!!document.querySelector(".empty-state") && !!document.querySelector(".notice")');
    const revoked = await fetch(origin + '/api/v1/me', { headers: { Authorization: 'Bearer ' + plainToken, Accept: 'application/json' } });
    check('Token yang dicabut langsung ditolak API', revoked.status === 401);
    plainToken = null;
    await click('.identity-header nav form button');
    await until('location.pathname === "/login" && !!document.querySelector("#email")');
    const oldSession = await fetch(origin + '/dashboard', { headers: { Cookie: cookieHeader }, redirect: 'manual' });
    check('Kuki sesi lama ditolak setelah keluar', oldSession.status === 302 && oldSession.headers.get('location')?.endsWith('/login'));
    check('Tidak ada pengecualian atau peringatan konsol selama alur', errors.length === 0);
    const result = { hasil: 'LULUS', checks, errors, network: network.filter(item => ![419, 422].includes(item.status)) };
    await writeFile(join(output, 'BROWSER_VERIFICATION.json'), JSON.stringify(result, null, 2) + '\n');
    console.log(JSON.stringify({ hasil: result.hasil, pemeriksaan: checks.length, kesalahan: errors.length }));
    await send('Browser.close');
} finally {
    socket?.close();
    browser.kill();
}
