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
    await send('Emulation.setScriptExecutionDisabled', { value: true });
    await send('Page.navigate', { url: origin + '/login' });
    await until('document.readyState === "complete" && !!document.querySelector("#email")');
    check('Sebelum JavaScript aktif, formulir POST dan kontrol terkunci', await inspect('document.querySelector("form").method === "post" && document.querySelector(".login-fields").disabled && document.querySelector("button.primary-button").disabled'));
    await send('Emulation.setScriptExecutionDisabled', { value: false });
    await send('Page.navigate', { url: origin + '/login' });
    await until('document.readyState === "complete" && !!document.querySelector("#email") && !document.querySelector(".login-fields").disabled');
    check('Bidang halaman masuk memakai label/wajib dan SSR', await inspect('document.querySelector("#app").dataset.serverRendered === "true" && !!document.querySelector("label[for=email]") && document.querySelector("#email").required'));
    await fill('#email', 'demo@nusacore.test'); await fill('#password', password); await click('button.primary-button');
    await until('location.pathname === "/dashboard" && !!document.querySelector(".workspace-topbar")');
    await click('.sidebar-link[href$="/account/tokens"]');
    await until('location.pathname === "/account/tokens" && !!document.querySelector(".page-actions button")');
    const open = async () => { await click('.page-actions button'); await until('!!document.querySelector(".nusa-form-sheet")'); await wait(200); };
    await open();
    check('Panel terkendali dan fokus awal nama', await inspect('document.activeElement.id === "token-name" && document.querySelector(".nusa-form-sheet").getAttribute("data-mode") === "create"'));
    await key('Tab', 'Tab', 1);
    check('Shift+Tab tetap di dalam panel', await inspect('!!document.activeElement.closest(".nusa-form-sheet")'));
    await key('Escape'); await until('!document.querySelector(".nusa-form-sheet")');
    await until('document.activeElement === document.querySelector(".page-actions button")');
    check('Tutup isian awal tanpa peringatan dan fokus kembali', await inspect('document.activeElement === document.querySelector(".page-actions button")'));
    await open(); await click('.form-sheet-footer button[type=submit]');
    await until('!!document.querySelector("#token-name-error")');
    check('Validasi server nama terhubung dan fokus ke bidang gagal', await inspect('document.activeElement.id === "token-name" && document.querySelector("#token-name").getAttribute("aria-describedby").includes("token-name-error")'));
    await fill('#token-name', 'Uji formulir TASK-008');
    await click('#token-abilities'); await click('.form-sheet-footer button[type=submit]');
    await until('!!document.querySelector("#token-abilities-error")');
    check('Validasi kemampuan kosong dan fokus kelompok', await inspect('document.activeElement.id === "token-abilities" && document.querySelector("#token-abilities").getAttribute("aria-invalid") === "true"'));
    await click('#token-abilities'); await key('Escape');
    await until('!!document.querySelector("[role=alertdialog]")');
    check('Escape meminta konfirmasi dan fokus Batal', await inspect('document.activeElement.textContent === "Batal"'));
    await key('Escape'); await until('!document.querySelector("[role=alertdialog]")');
    check('Pembatalan konfirmasi mempertahankan isian', await inspect('document.querySelector("#token-name").value === "Uji formulir TASK-008" && !!document.activeElement.closest(".nusa-form-sheet")'));
    await click('[aria-label="Tutup formulir"]'); await until('!!document.querySelector("[role=alertdialog]")');
    await click('.nusa-confirm-dialog .secondary-button');
    await click('.form-sheet-footer .secondary-button'); await until('!!document.querySelector("[role=alertdialog]")');
    await click('.nusa-confirm-dialog .secondary-button');
    check('Tombol tutup dan Batal sama-sama melindungi isian', await inspect('document.querySelector("#token-name").value === "Uji formulir TASK-008"'));
    // Klik latar dengan masukan native.
    await send('Input.dispatchMouseEvent', { type: 'mousePressed', button: 'left', clickCount: 1, x: 700, y: 400 });
    await send('Input.dispatchMouseEvent', { type: 'mouseReleased', button: 'left', clickCount: 1, x: 700, y: 400 });
    await until('!!document.querySelector("[role=alertdialog]")');
    await click('.nusa-confirm-dialog .secondary-button');
    check('Klik latar juga memerlukan konfirmasi', true);
    await send('Network.emulateNetworkConditions', { offline: true, latency: 0, downloadThroughput: -1, uploadThroughput: -1 });
    await click('.form-sheet-footer button[type=submit]');
    await until('!!document.querySelector(".form-submit-error") && !document.querySelector(".nusa-form-sheet").matches("[aria-busy=true]")');
    check('Gagal jaringan mempertahankan isian dan menyediakan coba lagi', await inspect('document.querySelector("#token-name").value === "Uji formulir TASK-008" && !document.querySelector(".form-sheet-footer button[type=submit]").disabled'));
    await send('Network.emulateNetworkConditions', { offline: false, latency: 1500, downloadThroughput: 500000, uploadThroughput: 500000 });
    await click('.form-sheet-footer button[type=submit]');
    await until('document.querySelector(".nusa-form-sheet")?.matches("[aria-busy=true]")');
    check('Pengiriman mengunci bidang/tindakan dan menjaga fokus', await inspect('document.querySelector(".form-sheet-fields").disabled && [...document.querySelectorAll(".form-sheet-footer button")].every(e=>e.disabled) && !!document.activeElement.closest(".nusa-form-sheet")'));
    await key('Escape');
    check('Escape tidak menutup pengiriman', await inspect('!!document.querySelector(".nusa-form-sheet") && !document.querySelector("[role=alertdialog]")'));
    await until('!!document.querySelector("#issued-token") && !document.querySelector(".nusa-form-sheet")');
    await send('Network.emulateNetworkConditions', { offline: false, latency: 0, downloadThroughput: -1, uploadThroughput: -1 });
    check('Sukses menutup panel dan menampilkan satu token tersimpan', await inspect('document.querySelectorAll(".tokens > li").length === 1 && !!document.querySelector("#issued-token")'));
    await click('.secret-notice button'); await until('!document.querySelector("#issued-token")');
    await open();
    check('Draf dan galat dibersihkan setelah sukses', await inspect('document.querySelector("#token-name").value === "" && !document.querySelector(".field-error")'));
    await fill('#token-name', 'Draf riwayat');
    const history = await send('Page.getNavigationHistory');
    await send('Page.navigateToHistoryEntry', { entryId: history.entries[history.currentIndex - 1].id });
    await until('location.pathname === "/dashboard"');
    const back = await send('Page.getNavigationHistory');
    await send('Page.navigateToHistoryEntry', { entryId: back.entries[back.currentIndex + 1].id });
    await until('location.pathname === "/account/tokens" && !!document.querySelector("#token-name")');
    check('Kembali/Maju memulihkan panel serta draf tanpa rahasia token', await inspect('document.querySelector("#token-name").value === "Draf riwayat" && !document.querySelector("#issued-token")'));
    // Muat ulang ditolak melalui beforeunload; tidak memodifikasi DOM atau riwayat.
    const dialogCount = dialogs.length;
    await send('Page.reload'); await wait(700);
    check('Muat ulang meminta beforeunload dan pembatalan menjaga draf', dialogs.length > dialogCount && dialogs.at(-1) === 'beforeunload' && await inspect('document.querySelector("#token-name")?.value === "Draf riwayat"'));
    await key('Escape'); await until('!!document.querySelector("[role=alertdialog]")');
    await click('.nusa-confirm-dialog .primary-button'); await until('!document.querySelector(".nusa-form-sheet")');
    await open();
    check('Buang perubahan mengembalikan nilai awal', await inspect('document.querySelector("#token-name").value === "" && document.querySelector("#duration").value === "7"'));
    await shot('panel-terang.png');
    for (const width of [320, 768, 1440]) {
        await send('Emulation.setDeviceMetricsOverride', { width, height: 800, deviceScaleFactor: 1, mobile: false });
        check('Panel responsif tanpa luapan pada ' + width, await inspect('document.documentElement.scrollWidth <= innerWidth && document.querySelector(".nusa-form-sheet").getBoundingClientRect().right <= innerWidth && document.querySelector(".form-sheet-footer").getBoundingClientRect().bottom <= innerHeight'));
    }
    await key('Escape'); await until('!document.querySelector(".nusa-form-sheet")');
    await click('[aria-label="Gunakan tema gelap"]'); await until('document.documentElement.dataset.theme === "dark"'); await wait(800);
    await open(); await send('Emulation.setDeviceMetricsOverride', { width: 320, height: 640, deviceScaleFactor: 1, mobile: false });
    check('Mode gelap dan isi menggulir dengan tindakan tetap terlihat', await inspect('document.querySelector(".form-sheet-body").scrollHeight > document.querySelector(".form-sheet-body").clientHeight && document.querySelector(".form-sheet-footer").getBoundingClientRect().bottom <= innerHeight && getComputedStyle(document.querySelector(".nusa-form-sheet")).backgroundColor !== "rgb(255, 255, 255)"'));
    await shot('panel-gelap-seluler.png');
    await key('Escape'); await until('!document.querySelector(".nusa-form-sheet")');
    await send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 980, deviceScaleFactor: 1, mobile: false });
    await click('[aria-label="Gunakan tema terang"]'); await until('document.documentElement.dataset.theme === "light"'); await wait(800);
    await click('.tokens button.danger-text'); await until('!!document.querySelector("[role=alertdialog]")');
    await click('.nusa-confirm-dialog .danger-button'); await until('!document.querySelector(".tokens > li")');
    check('Token uji dicabut melalui dialog dan fokus kembali aman', await inspect('document.activeElement.id === "token-list-heading"'));
    await send('Page.reload'); await until('document.readyState === "complete" && !!document.querySelector(".page-actions button")');
    check('Muat ulang akhir SSR tanpa token rahasia atau draf terbuka', await inspect('document.querySelector("#app").dataset.serverRendered === "true" && !document.querySelector("#issued-token,.nusa-form-sheet")'));
    check('Tanpa galat JavaScript/hidrasi/CSP', errors.length === 0);
    await writeFile(join(output, 'BROWSER_VERIFICATION.json'), JSON.stringify({hasil:'LULUS',metode:'Chrome terisolasi/CDP, masukan native; offline sengaja, tanpa pembacaan rahasia/kuki atau mutasi DOM.',checks,errors,network,dialogs},null,2)+'\n');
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
