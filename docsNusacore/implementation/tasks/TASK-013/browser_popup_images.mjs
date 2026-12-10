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
    let loads = 0;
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
        if (message.method === 'Page.loadEventFired') loads++;
        if (message.method === 'Fetch.requestPaused') void pausedHandler(message.params);
        if (message.method === 'Page.javascriptDialogOpening') { dialogs.push(message.params.type); void send('Page.handleJavaScriptDialog', { accept: dialogAccept }); }
        if (message.method === 'Runtime.exceptionThrown') errors.push('Pengecualian JavaScript');
        if (message.method === 'Runtime.consoleAPICalled' && ['error', 'warning'].includes(message.params.type)) errors.push('Pesan konsol ' + message.params.type);
        if (message.method === 'Log.entryAdded' && message.params.entry.source === 'security' && message.params.entry.level === 'error') errors.push('Pelanggaran kebijakan keamanan peramban');
        if (message.method === 'Network.responseReceived') {
            const { response, type } = message.params;
            if (response.url.startsWith('http://nusacore.test')) network.push({ path: new URL(response.url).pathname, status: response.status, mime: response.mimeType, type });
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
    const check = (name, passed) => { checks.push({ pemeriksaan: name, lulus: !!passed }); writeFileSync(join(output,'R2_BROWSER_'+scenario.toUpperCase()+'_PROGRESS.json'),JSON.stringify({checks,errors,network},null,2)+'\n'); if (!passed) throw new Error('Pemeriksaan gagal: ' + name); console.log('LULUS: ' + name); };
    const until = async (expression, sessionId) => {
        for (let attempt = 0; attempt < 120; attempt++) { if (await inspect(expression, sessionId)) return; await wait(100); }
        await writeFile(join(output, 'R2_BROWSER_'+scenario.toUpperCase()+'_FAILURE.json'), JSON.stringify({checks, errors, network, path: await inspect('location.pathname')}, null, 2) + '\n');
        throw new Error('Keadaan belum tercapai: ' + expression);
    };
    const key = async (key, code = key, modifiers = 0) => {
        const windowsVirtualKeyCode = { a: 65, k: 75, n: 78, u: 85, g: 71, d: 68, e: 69, '/': 191, '?': 191, Enter: 13, End: 35, Backspace: 8, Escape: 27, Tab: 9, Home: 36, ArrowDown: 40, ArrowUp: 38 }[key];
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
        check('Tangkapan tanpa rahasia: ' + filename, await inspect('!document.querySelector("#issued-token") && !document.querySelector("#password")?.value && !document.querySelector("#user-password")?.value'));
        const capture = await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false });
        await writeFile(join(output, filename), Buffer.from(capture.data, 'base64'));
    };





const scenario=process.argv[2]??'popup';const origin='http://nusacore.test';
const password=(await readFile(resolve('.env'),'utf8')).match(/^NUSACORE_DEMO_PASSWORD=(.+)$/m)?.[1]?.trim().replace(/^['"]|['"]$/g,'');if(!password)throw new Error('Rahasia demo tidak tersedia.');
const ready=async()=>until(`!!document.querySelector('.user-guide-trigger')&&!!document.querySelector('h1')&&!document.querySelector('#app').hasAttribute('data-page')&&!!history.state?.nusaPrivate`);
const navigate=async path=>{const before=loads;await send('Page.navigate',{url:origin+path});for(let i=0;i<120&&loads<=before;i++)await wait(100);if(loads<=before)throw new Error('Dokumen baru belum selesai dimuat.');await ready();};
const byText=async(selector,text)=>{const point=await inspect(`(()=>{const e=[...document.querySelectorAll(${JSON.stringify(selector)})].find(e=>e.textContent.trim()===${JSON.stringify(text)});if(!e)return null;const r=e.getBoundingClientRect();return{x:r.x+r.width/2,y:r.y+r.height/2}})()`);if(!point)throw new Error('Kontrol tidak ditemukan: '+text);await send('Input.dispatchMouseEvent',{type:'mousePressed',button:'left',clickCount:1,...point});await send('Input.dispatchMouseEvent',{type:'mouseReleased',button:'left',clickCount:1,...point});};
const upload=async path=>{const {root}=await send('DOM.getDocument');const {nodeId}=await send('DOM.querySelector',{nodeId:root.nodeId,selector:'#user-avatar'});await send('DOM.setFileInputFiles',{nodeId,files:[resolve(path)]});};
await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1100,deviceScaleFactor:1,mobile:false});await send('Network.setCacheDisabled',{cacheDisabled:true});
await send('Page.navigate',{url:origin+'/login'});await until(`!!document.querySelector('.login-fields')&&!document.querySelector('.login-fields').disabled`);await fill('#email','demo@nusacore.test');await fill('#password',password);await click('button.primary-button');await until(`location.pathname==='/dashboard'`);await ready();
await navigate('/system/users');

if(scenario==='visual'){
for(const [width,height,image] of [[1440,1100,'R2-popup-crop-final.png'],[320,850,'R2-popup-crop-320-final.png']]){
 await send('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:false});await navigate('/system/users');await click('h1');await key('n','KeyN');await until(`!!document.querySelector('#user-name')`);await upload('public/guides/profil.png');await until(`!!document.querySelector('.image-crop-canvas')`);await click('#user-avatar-zoom');await key('ArrowRight');
 check('Popup/crop akhir '+width+' piksel berada di layar',await inspect(`(()=>{const e=document.querySelector('.nusa-form-dialog'),r=e.getBoundingClientRect();return r.x>=0&&r.right<=innerWidth&&r.y>=0&&r.bottom<=innerHeight&&document.documentElement.scrollWidth<=innerWidth&&e.scrollWidth<=e.clientWidth})()`));await shot(image);await key('Escape');await until(`!!document.querySelector('[role=alertdialog]')`);await byText('[role=alertdialog] button','Ya, buang perubahan');await until(`!document.querySelector('.nusa-form-dialog')`);
}
check('Penyesuaian visual tanpa galat JS/CSP/hidrasi',errors.length===0&&!network.some(n=>n.status>=500));await writeFile(join(output,'R2_BROWSER_VISUAL.json'),JSON.stringify({hasil:'LULUS',checks,errors,network},null,2)+'\n');await send('Browser.close');
}else{
if(scenario==='popup'){
await click('h1');await key('n','KeyN');await until(`!!document.querySelector('#user-name')`);
check('Tambah pengguna memakai popup tengah dan tabel tetap menjadi latar',await inspect(`(()=>{const e=document.querySelector('.nusa-form-dialog[data-mode=create]');const r=e.getBoundingClientRect();return Math.abs(r.x+r.width/2-innerWidth/2)<2&&r.width<=720&&!!document.querySelector('[data-table-id="system.users"]')&&e.contains(document.activeElement)})()`));
await fill('#user-name','Uji Popup dan Gambar');await fill('#user-email','uji.popup.r2@nusacore.test');await key('Escape');await until(`!!document.querySelector('[role=alertdialog]')`);await byText('[role=alertdialog] button','Batal');await until(`!document.querySelector('[role=alertdialog]')`);check('Popup mempertahankan draf setelah pembatalan penutupan',await inspect(`document.querySelector('#user-name').value==='Uji Popup dan Gambar'`));
await upload('public/guides/profil.png');await until(`document.querySelector('.image-crop-canvas')?.width>0&&!document.querySelector('.nusa-form-dialog button[type=submit]').disabled`);
await click('#user-avatar-zoom');await key('ArrowRight');await click('#user-avatar-x');await key('End');await click('#user-avatar-y');await key('Home');
check('Crop dan pratinjau avatar berubah mengikuti pengaturan',await inspect(`Number(document.querySelector('#user-avatar-zoom').value)>1&&document.querySelector('#user-avatar-x').value==='100'&&document.querySelector('#user-avatar-y').value==='0'&&document.querySelector('.image-crop-canvas').width<=512&&!!document.querySelector('canvas[aria-label="Pratinjau avatar"]')`));
const expectedEdge=await inspect(`document.querySelector('.image-crop-canvas').width`);await shot('R2-popup-crop-terang.png');
const initialPassword='Aman!'+crypto.randomUUID();await fill('#user-password',initialPassword);await click('.nusa-form-dialog button[type=submit]');await until(`!document.querySelector('#user-name')&&!!document.querySelector('.table-result')`);
const fixture=await inspect(`(()=>{const tr=[...document.querySelectorAll('tr[data-row-id]')].find(e=>e.textContent.includes('uji.popup.r2@nusacore.test'));return{id:tr.dataset.rowId,path:new URL(tr.querySelector('.user-table-identity').href).pathname}})()`);fixture.expectedEdge=expectedEdge;await writeFile(join(output,'R2_BROWSER_FIXTURE.json'),JSON.stringify(fixture,null,2)+'\n');
check('Simpan dari popup membuat pengguna tanpa menyimpan kata sandi pada DOM/riwayat',await inspect(`!document.querySelector('#user-password')&&!JSON.stringify(history.state).includes(${JSON.stringify(initialPassword)})`));
await click(`[data-row-id="${fixture.id}"] a[aria-label^="Lihat"]`);await until(`!!document.querySelector('.nusa-form-dialog[data-mode=view]')`);
check('Lihat membuka popup detail di atas tabel',await inspect(`!!document.querySelector('.user-popup-identity')&&!!document.querySelector('[data-table-id="system.users"]')&&document.querySelector('.nusa-form-dialog[data-mode=view]').contains(document.activeElement)`));
await until(`document.querySelector('.user-popup-identity img')?.naturalWidth>0`);
check('Gambar tersimpan sebagai WebP privat dengan ukuran potongan yang ditinjau',await inspect(`document.querySelector('.user-popup-identity img').naturalWidth===${expectedEdge}&&document.querySelector('.user-popup-identity img').naturalHeight===${expectedEdge}`)&&network.some(n=>n.path.includes('/avatar/')&&n.status===200&&n.mime==='image/webp'));
await send('Page.bringToFront');await shot('R2-popup-detail.png');
await key('e','KeyE');await until(`!!document.querySelector('#user-name')`);check('E pada detail membuka popup edit dengan fokus terjaga',await inspect(`document.querySelectorAll('.nusa-form-dialog').length===2&&document.querySelector('.nusa-form-dialog[data-mode=edit]').contains(document.activeElement)`));
await fill('#user-name','Uji Popup Gambar Diperbarui');await click('.nusa-form-dialog[data-mode=edit] button[type=submit]');await until(`!document.querySelector('#user-name')&&document.querySelector('.user-popup-identity h3').textContent==='Uji Popup Gambar Diperbarui'`);check('Edit popup menyegarkan detail pengguna',true);
await key('Escape');await until(`!document.querySelector('.nusa-form-dialog')&&location.pathname==='/system/users'`);check('Tutup detail mengembalikan fokus ke tautan baris',await inspect(`document.activeElement?.getAttribute('aria-label')?.startsWith('Lihat ')===true`));
await navigate(fixture.path);await until(`!!document.querySelector('.nusa-form-dialog[data-mode=view]')`);check('URL detail langsung tetap memakai SSR tabel dan popup',await inspect(`document.querySelector('#app').dataset.serverRendered==='true'&&!!document.querySelector('.user-popup-identity')`));
await key('e','KeyE');await until(`!!document.querySelector('#user-avatar')`);await upload(join(output,'R2-rusak.png'));await until(`document.querySelector('.image-upload-field').textContent.includes('Gambar rusak')`);check('Gambar rusak ditolak dengan pesan dan Simpan dinonaktifkan',await inspect(`document.querySelector('.nusa-form-dialog[data-mode=edit] button[type=submit]').disabled`));await byText('.image-upload-field button','Batal unggah');await until(`!document.querySelector('.image-upload-field [role=alert]')`);await key('Escape');await until(`!document.querySelector('#user-name')`);await key('Escape');await until(`!document.querySelector('.nusa-form-dialog')`);
}
const fixture=JSON.parse(await readFile(join(output,'R2_BROWSER_FIXTURE.json'),'utf8'));
if(scenario!=='popup')await navigate('/system/users');
await navigate('/account/profile');await click('h1');await key('e','KeyE');await until(`!!document.querySelector('#user-name')`);await upload('public/guides/profil.png');await until(`!!document.querySelector('.image-crop-canvas')`);check('Profil memakai popup dan komponen crop/pratinjau yang sama',await inspect(`!!document.querySelector('.nusa-form-dialog[data-mode=edit]')&&!!document.querySelector('canvas[aria-label="Pratinjau avatar"]')&&!document.querySelector('#user-active')`));await key('Escape');await until(`!!document.querySelector('[role=alertdialog]')`);await byText('[role=alertdialog] button','Ya, buang perubahan');await until(`!document.querySelector('.nusa-form-dialog')`);
await navigate('/system/users');await click('.theme-toggle');await until(`document.documentElement.dataset.theme==='dark'`);await wait(400);await click('h1');await key('n','KeyN');await until(`!!document.querySelector('#user-name')`);await shot('R2-popup-gelap.png');await key('Escape');await until(`!document.querySelector('.nusa-form-dialog')`);
await send('Emulation.setDeviceMetricsOverride',{width:320,height:850,deviceScaleFactor:1,mobile:false});await navigate('/system/users');await click('h1');await key('n','KeyN');await until(`!!document.querySelector('#user-name')`);await upload('public/guides/profil.png');await until(`!!document.querySelector('.image-crop-canvas')`);
check('Popup dan crop 320 piksel berada dalam layar tanpa luapan',await inspect(`(()=>{const e=document.querySelector('.nusa-form-dialog'),r=e.getBoundingClientRect();return r.x>=0&&r.right<=innerWidth&&r.y>=0&&r.bottom<=innerHeight&&document.documentElement.scrollWidth<=innerWidth&&e.scrollWidth<=e.clientWidth})()`));await click('#user-avatar-zoom');await key('ArrowRight');await shot('R2-popup-crop-320.png');await key('Escape');await until(`!!document.querySelector('[role=alertdialog]')`);await byText('[role=alertdialog] button','Ya, buang perubahan');await until(`!document.querySelector('.nusa-form-dialog')`);
await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1100,deviceScaleFactor:1,mobile:false});await navigate(fixture.path);await until(`!!document.querySelector('.nusa-form-dialog[data-mode=view]')`);await key('e','KeyE');await until(`!!document.querySelector('#user-name')`);
// Lepaskan hanya avatar perlengkapan sendiri, kemudian nonaktifkan akunnya.
if(await inspect(`!!document.querySelector('.check-label input[type=checkbox]')`)){await click('.check-label input[type=checkbox]');await click('.nusa-form-dialog[data-mode=edit] button[type=submit]');await until(`!document.querySelector('#user-name')&&!document.querySelector('.user-popup-identity img')`);await key('e','KeyE');await until(`!!document.querySelector('#user-active')`);}
await click('#user-active');await key('ArrowDown');await key('Enter');await click('.nusa-form-dialog[data-mode=edit] button[type=submit]');await until(`!document.querySelector('#user-name')&&document.querySelector('.user-popup-identity').textContent.includes('Nonaktif')`);check('Perlengkapan uji ditinggalkan nonaktif tanpa avatar',true);
await key('Escape');await until(`!document.querySelector('.nusa-form-dialog')`);await click('.theme-toggle');await until(`document.documentElement.dataset.theme==='light'`);await wait(400);
check('Tidak ada galat JavaScript/CSP/hidrasi atau HTTP 500',errors.length===0&&!network.some(n=>n.status>=500));
await writeFile(join(output,'R2_BROWSER_'+scenario.toUpperCase()+'.json'),JSON.stringify({hasil:'LULUS',checks,errors,network,catatan:'Avatar/perlengkapan milik pengujian saja; sumber crop tidak dikirim sebagai arsip, profil demo tidak disimpan.'},null,2)+'\n');await send('Browser.close');
}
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
