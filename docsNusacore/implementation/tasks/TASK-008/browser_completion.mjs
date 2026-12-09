// Pemeriksaan formulir melalui masukan native; rahasia tidak dicetak atau disimpan.
import { spawn } from 'node:child_process';
import { mkdtemp, readFile, writeFile, rm, realpath, lstat } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join, resolve, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import net from 'node:net';

const output = dirname(fileURLToPath(import.meta.url));
const profile = await mkdtemp(join(tmpdir(), 'nusacore-forms-'));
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
        await writeFile(join(output, 'BROWSER_FAILURE.json'), JSON.stringify({checks, errors, network, path: await inspect('location.pathname')}, null, 2) + '\n');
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
    await fill('#email','uji-formulir@example.test'); await fill('#password','Masukan-uji-sengaja-salah'); await click('button.primary-button');
    await until('!!document.querySelector("#email-error") && !document.querySelector(".login-fields").disabled');
    check('Galat login menautkan bidang, memulihkan fokus dan menghapus kata sandi', await inspect('document.activeElement.id === "email" && document.querySelector("#email").getAttribute("aria-invalid") === "true" && !document.querySelector("#password").value'));
    await fill('#email','demo@nusacore.test'); await fill('#password',password); await click('button.primary-button');
    await until('location.pathname === "/dashboard" && !!document.querySelector(".workspace-topbar")');
    const initialTheme = await inspect('document.documentElement.dataset.theme');
    const opposite = initialTheme === 'dark' ? 'terang' : 'gelap';
    await click(`[aria-label="Gunakan tema ${opposite}"]`);
    await until('document.documentElement.dataset.theme !== ' + JSON.stringify(initialTheme));
    await until('!document.querySelector(".preference-error")'); await wait(1000);
    await click(`[aria-label="Gunakan tema ${initialTheme === 'dark' ? 'gelap' : 'terang'}"]`);
    await wait(1000);
    await send('Page.reload');
    await until('document.readyState === "complete" && !!document.querySelector(".workspace-topbar")');
    check('Preferensi tersimpan dan kembali ke tema awal tanpa galat', await inspect('document.documentElement.dataset.theme === ' + JSON.stringify(initialTheme) + ' && !document.querySelector(".preference-error")'));
    await click('.sidebar-link[href$="/account/tokens"]');
    await until('location.pathname === "/account/tokens" && !!document.querySelector(".page-actions button")');
    check('Tidak ada token uji tertinggal sebelum pemeriksaan penutup', await inspect('!document.querySelector(".tokens > li")'));
    await click('.page-actions button'); await until('!!document.querySelector("#token-name")'); await wait(200);
    await fill('#token-name','Uji penutup TASK-008'); await click('.form-sheet-footer button[type=submit]');
    await until('!!document.querySelector("#issued-token") && !document.querySelector(".nusa-form-sheet")');
    check('Satu penerbitan berhasil sesudah perbaikan lingkungan Apache', await inspect('document.querySelectorAll(".tokens > li").length === 1'));
    await click('.secret-notice button'); await until('!document.querySelector("#issued-token")');
    await click('.tokens button.danger-text'); await until('!!document.querySelector("[role=alertdialog]")');
    await click('.nusa-confirm-dialog .danger-button'); await until('!document.querySelector(".tokens > li")');
    await until('document.activeElement.id === "token-list-heading"');
    check('Pencabutan token uji dan pemulihan fokus lulus', true);
    await send('Page.reload');
    await until('document.readyState === "complete" && !!document.querySelector(".page-actions button")');
    check('HTML akhir SSR, tidak ada token rahasia/draf terbuka/token uji', await inspect('document.querySelector("#app").dataset.serverRendered === "true" && !document.querySelector("#issued-token,.nusa-form-sheet,.tokens > li")'));
    check('Tidak ada respons galat server dalam pemeriksaan penutup', !network.some(row => row.status >= 500));
    check('Tanpa galat JavaScript, hidrasi atau CSP', errors.length === 0);
    await shot('hasil-akhir.png');
    await writeFile(join(output, 'BROWSER_COMPLETION.json'), JSON.stringify({hasil:'LULUS',metode:'Chrome terisolasi/CDP; melanjutkan bagian gagal dan pengaruh perbaikan lingkungan tanpa mengulang 25 pemeriksaan formulir yang sudah lulus.',checks,errors,network},null,2)+'\n');
    console.log(JSON.stringify({hasil:'LULUS',pemeriksaan:checks.length,kesalahan:errors.length}));
    await send('Browser.close');
} finally {
    socket?.close(); browser.kill();
    await wait(500);
    // Hapus hanya profil sementara yang dibuat proses ini, setelah verifikasi jalur.
    const root = await realpath(tmpdir());
    const target = await realpath(profile);
    if (!(await lstat(profile)).isSymbolicLink() && target.toLowerCase().startsWith(join(root, 'nusacore-forms-').toLowerCase()) && target.toLowerCase() === resolve(profile).toLowerCase()) {
        await rm(profile, { recursive: true, force: true, maxRetries: 3, retryDelay: 300 });
    }
}
