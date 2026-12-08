import { spawn } from 'node:child_process';
import { mkdtemp, writeFile } from 'node:fs/promises';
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
    await send('Page.enable'); await send('Runtime.enable'); await send('Network.enable');
    const fallback = process.argv.includes('--fallback');
    const cases = fallback ? [['fallback', 1360, 900, false, 'light']] : [['desktop', 1360, 900, false, 'light'], ['seluler', 390, 844, true, 'light'], ['seluler-gelap', 390, 844, true, 'dark']];
    const results = [];
    for (const [name, width, height, mobile, color] of cases) {
        await send('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile });
        await send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-color-scheme', value: color }] });
        await send('Page.navigate', { url: 'http://nusacore.test/' });
        let ready = false;
        for (let attempt = 0; attempt < 100; attempt++) {
            if (await inspect('document.readyState === "complete" && !!document.querySelector("button")')) { ready = true; break; }
            await wait(100);
        }
        if (!ready) throw new Error('Halaman tidak siap: ' + name);
        await wait(250);
        const before = await inspect(`({ title: document.title, lang: document.documentElement.lang, viewport: [innerWidth, innerHeight], overflow: document.documentElement.scrollWidth > innerWidth, serverRendered: document.getElementById('app').dataset.serverRendered, expanded: document.querySelector('button').getAttribute('aria-expanded'), background: getComputedStyle(document.documentElement).backgroundColor })`);
        const point = await inspect(`(() => { const r=document.querySelector('button').getBoundingClientRect(); return {x:r.x+r.width/2,y:r.y+r.height/2}; })()`);
        await send('Input.dispatchMouseEvent', { type: 'mousePressed', button: 'left', clickCount: 1, ...point });
        await send('Input.dispatchMouseEvent', { type: 'mouseReleased', button: 'left', clickCount: 1, ...point });
        await wait(100);
        const expanded = await inspect(`document.querySelector('button').getAttribute('aria-expanded') === 'true' && !document.getElementById('about-nusacore').hidden`);
        const image = await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false });
        await writeFile(join(output, 'halaman-' + name + '.png'), Buffer.from(image.data, 'base64'));
        results.push({ name, ...before, interaction: expanded });
        if (before.overflow || before.lang !== 'id' || !expanded || (!fallback && before.serverRendered !== 'true')) throw new Error('Pemeriksaan halaman gagal: ' + name);
    }
    const result = { results, errors, network };
    await writeFile(join(output, fallback ? 'BROWSER_FALLBACK.json' : 'BROWSER_VERIFICATION.json'), JSON.stringify(result, null, 2) + '\n');
    console.log(JSON.stringify(result));
    if (errors.length) process.exitCode = 1;
    await send('Browser.close');
} finally {
    socket?.close();
    browser.kill();
}
