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




const scenario=process.argv[2]??'users'; if(!['users','finish','panels','privacy'].includes(scenario))throw new Error('Skenario tidak terdaftar.');
const origin='http://nusacore.test';
const password=(await readFile(resolve('.env'),'utf8')).match(/^NUSACORE_DEMO_PASSWORD=(.+)$/m)?.[1]?.trim().replace(/^['"]|['"]$/g,'');if(!password)throw new Error('Rahasia demo tidak tersedia.');
const ready=async()=>until(`!!document.querySelector('.user-guide-trigger')&&!!document.querySelector('h1')&&!document.querySelector('#app').hasAttribute('data-page')&&!!history.state?.nusaPrivate`);
const navigate=async path=>{const before=loads;await send('Page.navigate',{url:origin+path});for(let i=0;i<120&&loads<=before;i++)await wait(100);if(loads<=before)throw new Error('Dokumen baru belum selesai dimuat.');await ready();};
const openGuide=async()=>{await click('h1');await key('?','Slash',8);await until(`!!document.querySelector('.user-guide-panel')`);};
const closeGuide=async()=>{await key('Escape');await until(`!document.querySelector('.user-guide-panel')`);};
const byText=async(selector,text)=>{const point=await inspect(`(()=>{const e=[...document.querySelectorAll(${JSON.stringify(selector)})].find(e=>e.textContent.trim()===${JSON.stringify(text)});if(!e)return null;const r=e.getBoundingClientRect();return{x:r.x+r.width/2,y:r.y+r.height/2}})()`);if(!point)throw new Error('Kontrol tidak ditemukan: '+text);await send('Input.dispatchMouseEvent',{type:'mousePressed',button:'left',clickCount:1,...point});await send('Input.dispatchMouseEvent',{type:'mouseReleased',button:'left',clickCount:1,...point});};
await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1100,deviceScaleFactor:1,mobile:false});await send('Network.setCacheDisabled',{cacheDisabled:true});
await send('Page.navigate',{url:origin+'/login'});await until(`!!document.querySelector('.login-fields')&&!document.querySelector('.login-fields').disabled`);await fill('#email','demo@nusacore.test');await fill('#password',password);await click('button.primary-button');await until(`location.pathname==='/dashboard'`);await ready();
await click('h1');await key('g','KeyG');await key('u','KeyU');await until(`location.pathname==='/system/users'`);await ready();

if(scenario==='privacy'){
 await click('.account-menu-trigger');await until(`!!document.querySelector('[role=menu]')`);await byText('[role=menuitem]','Keluar');await until(`location.pathname==='/login'`);
 check('Logout menutup ruang kerja pengguna dan seluruh formulir',await inspect(`!document.querySelector('.user-stat-grid,.nusa-form-sheet')&&!sessionStorage.getItem('nusa:private-history')`));
 const history=await send('Page.getNavigationHistory');const previous=history.entries[history.currentIndex-1];if(!previous)throw new Error('Riwayat sebelum logout tidak tersedia.');await send('Page.navigateToHistoryEntry',{entryId:previous.id});await wait(700);
 check('Kembali setelah logout tidak menampilkan tabel atau identitas pengguna',await inspect(`!document.querySelector('.user-stat-grid,.user-table-identity,.profile-identity,.nusa-form-sheet')`));
 check('Privasi tanpa galat JavaScript',errors.length===0);
 await writeFile(join(output,'BROWSER_PRIVACY.json'),JSON.stringify({hasil:'LULUS',checks,errors,network},null,2)+'\n');await send('Browser.close');
}else{
const email='uji.browser.task013@nusacore.test';
if(scenario==='users'){
check('Navigasi G → U membuka ruang kerja pengguna',await inspect(`document.querySelector('h1').textContent==='Pengguna'&&!!document.querySelector('.workspace-icon[data-kind=users]')`));
await navigate('/system/users');check('Tabel pengguna dan kartu ringkasan memakai SSR',await inspect(`document.querySelector('#app').dataset.serverRendered==='true'&&document.querySelectorAll('.user-stat-grid > section').length===4&&document.querySelector('[data-table-id="system.users"]')!==null`));
await click('h1');await key('/','Slash');check('Pintasan / memfokuskan pencarian pengguna',await inspect(`document.activeElement.hasAttribute('data-workspace-search')`));
await key('Escape');await click('h1');await key('n','KeyN');await until(`!!document.querySelector('#user-name')`);
await fill('#user-name','Uji Browser TASK-013');await fill('#user-email','surel-tidak-sah');
const initialPassword='Aman!'+crypto.randomUUID();await fill('#user-password',initialPassword);await click('.nusa-form-sheet button[type=submit]');await until(`document.querySelector('#user-email').getAttribute('aria-invalid')==='true'`);check('Validasi formulir berbahasa Indonesia mempertahankan isian',await inspect(`document.querySelector('#user-name').value==='Uji Browser TASK-013'&&document.querySelector('#user-email-error').textContent.includes('surel')`));
await fill('#user-email',email);
const {root}=await send('DOM.getDocument');const {nodeId}=await send('DOM.querySelector',{nodeId:root.nodeId,selector:'#user-avatar'});await send('DOM.setFileInputFiles',{nodeId,files:[resolve('public/guides/profil.png')]});
await click('.nusa-form-sheet button[type=submit]');await until(`!document.querySelector('.nusa-form-sheet')&&!!document.querySelector('.table-result')`);
check('Pengguna baru tersimpan dan kata sandi keluar dari DOM/riwayat',await inspect(`!document.querySelector('#user-password')&&!JSON.stringify(history.state).includes(${JSON.stringify(initialPassword)})&&[...document.querySelectorAll('.user-email')].some(e=>e.textContent===${JSON.stringify(email)})`));
const userHref=await inspect(`(()=>{const tr=[...document.querySelectorAll('tr[data-row-id]')].find(e=>e.textContent.includes(${JSON.stringify(email)}));return tr?.querySelector('.user-table-identity')?.getAttribute('href')})()`);
if(!userHref)throw new Error('Pengguna baru belum ada dalam tabel.');await writeFile(join(output,'BROWSER_FIXTURE.json'),JSON.stringify({path:new URL(userHref).pathname,email},null,2)+'\n');
await navigate(new URL(userHref).pathname);check('Detail pengguna dan avatar privat memakai SSR',await inspect(`document.querySelector('#app').dataset.serverRendered==='true'&&document.querySelector('.profile-identity img')?.complete&&document.querySelector('.profile-identity img')?.naturalWidth>0&&document.querySelector('.profile-identity img').getAttribute('src').includes('/avatar/')`));
await click('h1');await key('e','KeyE');await until(`!!document.querySelector('#user-name')`);await fill('#user-name','Uji Browser Diperbarui');await key('Escape');await until(`!!document.querySelector('[role=alertdialog]')`);await byText('[role=alertdialog] button','Batal');await until(`!document.querySelector('[role=alertdialog]')`);check('Batal membuang perubahan mempertahankan draf',await inspect(`document.querySelector('#user-name').value==='Uji Browser Diperbarui'`));
await click('.nusa-form-sheet button[type=submit]');await until(`!document.querySelector('.nusa-form-sheet')&&document.querySelector('.profile-identity h2').textContent==='Uji Browser Diperbarui'`);check('Perubahan identitas tersimpan pada detail',true);
await click('h1');await key('e','KeyE');await until(`!!document.querySelector('#user-name')`);check('Formulir berikutnya memakai data/versi terbaru',await inspect(`document.querySelector('#user-name').value==='Uji Browser Diperbarui'`));await key('Escape');await until(`!document.querySelector('.nusa-form-sheet')`);
await click('button[aria-label="Hapus sementara Uji Browser Diperbarui"]');await until(`!!document.querySelector('[role=alertdialog]')`);await byText('[role=alertdialog] button','Ya, hapus sementara');await until(`!document.querySelector('[role=alertdialog]')&&document.querySelector('.profile-identity').textContent.includes('Terhapus')`);check('Hapus sementara menghentikan avatar dan menawarkan pemulihan',await inspect(`!document.querySelector('.profile-identity img')&&!!document.querySelector('button[aria-label="Pulihkan Uji Browser Diperbarui"]')`));
await click('button[aria-label="Pulihkan Uji Browser Diperbarui"]');await until(`!!document.querySelector('[role=alertdialog]')`);await byText('[role=alertdialog] button','Ya, pulihkan pengguna');await until(`!document.querySelector('[role=alertdialog]')&&!!document.querySelector('.profile-identity img')`);check('Pemulihan mempertahankan identitas dan avatar',true);
await click('h1');await key('e','KeyE');await until(`!!document.querySelector('#user-name')`);await click('input[type=checkbox]');await click('.nusa-form-sheet button[type=submit]');await until(`!document.querySelector('.nusa-form-sheet')&&!document.querySelector('.profile-identity img')`);await click('h1');await key('e','KeyE');await until(`!!document.querySelector('#user-active')`);await click('#user-active');await key('ArrowDown');await key('Enter');await click('.nusa-form-sheet button[type=submit]');await until(`!document.querySelector('.nusa-form-sheet')&&document.querySelector('.profile-identity').textContent.includes('Nonaktif')`);check('Akun perlengkapan dinonaktifkan dan avatarnya dihapus melalui Web',await inspect(`!document.querySelector('.profile-identity img')`));
}
const fixture=JSON.parse(await readFile(join(output,'BROWSER_FIXTURE.json'),'utf8'));
if(scenario==='finish'){
 await navigate(fixture.path);await click('h1');await key('e','KeyE');await until(`!!document.querySelector('#user-name')`);
 if(await inspect(`!!document.querySelector('.check-label input[type=checkbox]')`)){await click('.check-label input[type=checkbox]');await click('.nusa-form-sheet button[type=submit]');await until(`!document.querySelector('.nusa-form-sheet')&&!document.querySelector('.profile-identity img')`);await click('h1');await key('e','KeyE');await until(`!!document.querySelector('#user-active')`);}
 await click('#user-active');await key('ArrowDown');await key('Enter');await click('.nusa-form-sheet button[type=submit]');await until(`!document.querySelector('.nusa-form-sheet')&&document.querySelector('.profile-identity').textContent.includes('Nonaktif')`);check('Avatar dilepas lalu akun perlengkapan dinonaktifkan melalui Web',true);
}

if(scenario!=='panels'){
await navigate('/system/users');await send('Page.bringToFront');await shot('pengguna-terang.png');
// Ilustrasi berasal dari aplikasi nyata; tidak ada token atau kata sandi pada DOM.
let capture=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});await writeFile(resolve('public/guides/pengguna.png'),Buffer.from(capture.data,'base64'));
await navigate(fixture.path);capture=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});await writeFile(resolve('public/guides/pengguna-detail.png'),Buffer.from(capture.data,'base64'));
await openGuide();await until(`document.querySelector('.guide-screenshot img')?.naturalWidth>0`);check('Panduan detail pengguna menampilkan ilustrasi dan langkah berizin',await inspect(`document.querySelectorAll('.guide-steps > li').length===4&&!!document.querySelector('.guide-example')`));await closeGuide();
await navigate('/account/profile');await click('h1');await key('e','KeyE');await until(`!!document.querySelector('#user-name')`);await fill('#user-name','Raka Pratama Pengujian');await click('.nusa-form-sheet button[type=submit]');await until(`!document.querySelector('.nusa-form-sheet')&&document.querySelector('.profile-identity h2').textContent==='Raka Pratama Pengujian'`);check('Profil sendiri dapat diperbarui tanpa mengubah status/peran',true);
await click('h1');await key('e','KeyE');await until(`!!document.querySelector('#user-name')`);check('Profil tidak menawarkan status atau kata sandi',await inspect(`!document.querySelector('#user-active,#user-password')`));await fill('#user-name','Raka Pratama');await click('.nusa-form-sheet button[type=submit]');await until(`!document.querySelector('.nusa-form-sheet')&&document.querySelector('.profile-identity h2').textContent==='Raka Pratama'`);
capture=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});await writeFile(resolve('public/guides/profil.png'),Buffer.from(capture.data,'base64'));
await navigate('/system/users');await openGuide();await until(`document.querySelector('.guide-screenshot img')?.naturalWidth>0`);check('Panduan daftar memakai N dan G → U dari registri',await inspect(`[...document.querySelectorAll('.guide-shortcuts dt')].some(e=>e.textContent==='N')&&document.querySelectorAll('.guide-steps > li').length===5`));await closeGuide();
}
await click('h1');await key('k','KeyK',2);await until(`!!document.querySelector('.command-dialog')`);check('Palet menawarkan ruang kerja dan tindakan pengguna',await inspect(`document.querySelector('.command-dialog').textContent.includes('Buat pengguna')&&document.querySelector('.command-dialog').textContent.includes('Pengguna')`));await key('Escape');
await click('.theme-toggle');await until(`document.documentElement.dataset.theme==='dark'`);await wait(400);await shot('pengguna-gelap.png');
await send('Emulation.setDeviceMetricsOverride',{width:320,height:850,deviceScaleFactor:1,mobile:false});await navigate('/system/users');check('320 piksel membatasi gulir tabel di dalam wadah',await inspect(`document.documentElement.scrollWidth<=innerWidth&&document.querySelector('.table-scroll').scrollWidth>document.querySelector('.table-scroll').clientWidth`));await shot('pengguna-320.png');
await click('h1');await key('n','KeyN');await until(`!!document.querySelector('.nusa-form-sheet')`);check('Formulir 320 piksel tetap di dalam layar',await inspect(`document.querySelector('.nusa-form-sheet').getBoundingClientRect().right<=innerWidth&&document.querySelector('.nusa-form-sheet').getBoundingClientRect().width<=innerWidth`));await key('Escape');await until(`!document.querySelector('.nusa-form-sheet')`);
await openGuide();check('Panduan pengguna 320 piksel tidak meluapkan layar',await inspect(`document.documentElement.scrollWidth<=innerWidth`));await closeGuide();
await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1100,deviceScaleFactor:1,mobile:false});await navigate('/system/users');await click('.theme-toggle');await until(`document.documentElement.dataset.theme==='light'`);await wait(450);
check('Tidak ada galat JS/CSP/hidrasi atau server 500',errors.length===0&&!network.some(n=>n.status>=500));await writeFile(join(output,'BROWSER_'+scenario.toUpperCase()+'.json'),JSON.stringify({hasil:'LULUS',checks,errors,network,catatan:'Akun perlengkapan .test ditinggalkan nonaktif; audit dipertahankan. Tidak ada rahasia pada bukti.'},null,2)+'\n');await send('Browser.close');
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
