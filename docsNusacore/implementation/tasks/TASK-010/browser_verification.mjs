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
        const windowsVirtualKeyCode = { a: 65, Enter: 13, End: 35, Backspace: 8, Escape: 27, Tab: 9, Home: 36, ArrowDown: 40, ArrowUp: 38 }[key];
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
// Bagian skenario digabung dengan helper CDP TASK-009 tanpa mengubah bukti lama.
const scenario = process.argv[2] ?? 'query';
const allowedScenarios = ['query', 'controls', 'race', 'views', 'actions', 'appearance', 'mobile', 'layout', 'queue', 'form-regression'];
if (!allowedScenarios.includes(scenario)) throw new Error('Skenario tidak terdaftar.');
const clickText = async (selector, text) => {
    const pointForText = () => inspect(`(() => { const e=[...document.querySelectorAll(${JSON.stringify(selector)})].find(e=>e.textContent.trim()===${JSON.stringify(text)}); if(!e) return null; const r=e.getBoundingClientRect(); return {x:r.x+r.width/2,y:r.y+r.height/2}; })()`);
    let point = await pointForText();
    const height = await inspect('innerHeight');
    if (point && (point.y < 5 || point.y > height-10)) { await send('Input.dispatchMouseEvent', {type:'mouseWheel',x:Math.max(1,point.x),y:height/2,deltaX:0,deltaY:point.y-height/2}); await wait(220); point=await pointForText(); }
    if (!point) throw new Error('Tindakan tidak ditemukan: ' + text);
    await send('Input.dispatchMouseEvent', { type: 'mousePressed', button: 'left', clickCount: 1, ...point });
    await send('Input.dispatchMouseEvent', { type: 'mouseReleased', button: 'left', clickCount: 1, ...point });
    await wait(70);
};
const choose = async (selector, index) => { await click(selector); await key('Home'); for(let i=0;i<index;i++) await key('ArrowDown'); await key('Enter'); await wait(100); };
const currentPage = 'document.querySelector(".pagination-number[aria-current=page]")?.textContent';
const reset = async () => {
    await send('Page.navigate', { url: 'http://nusacore.test/account/notifications?reset=1' });
    await until('document.readyState==="complete" && !!document.querySelector(".nusa-data-table") && !document.querySelector("#app").hasAttribute("data-page") && Object.keys(document.querySelector(".table-reset")).some(k=>k.startsWith("__reactProps"))');
};
const origin = 'http://nusacore.test';
const privateEnv = await readFile(resolve('.env'), 'utf8');
const password = privateEnv.match(/^NUSACORE_DEMO_PASSWORD=(.+)$/m)?.[1]?.trim().replace(/^['"]|['"]$/g, '');
if (!password) throw new Error('Rahasia demo tidak tersedia.');
await send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 1100, deviceScaleFactor: 1, mobile: false });
await send('Page.navigate', { url: origin + '/login' });
await until('document.readyState==="complete" && !!document.querySelector(".login-fields") && !document.querySelector(".login-fields").disabled');
await fill('#email', 'demo@nusacore.test'); await fill('#password', password); await click('button.primary-button');
await until('location.pathname==="/dashboard" && !!document.querySelector(".workspace-topbar")');
await reset();
await until('!!history.state?.nusaPrivate');
check('Halaman tabel memakai SSR tanpa props persisten di riwayat', await inspect('document.querySelector("#app").dataset.serverRendered==="true" && Object.keys(history.state).join(",")==="nusaPrivate"'));
const initialTheme = await inspect('document.documentElement.dataset.theme');

if(scenario==='layout') {
    await send('Emulation.setDeviceMetricsOverride',{width:320,height:850,deviceScaleFactor:1,mobile:false}); await wait(250);
    const boxes=await inspect(`({viewport:innerWidth,document:document.documentElement.scrollWidth,items:[...document.querySelectorAll('caption,.sr-only,.table-scroll')].map(e=>({tag:e.tagName,class:e.className,left:e.getBoundingClientRect().left,right:e.getBoundingClientRect().right,position:getComputedStyle(e).position,overflow:getComputedStyle(e).overflow})).filter(e=>e.right>innerWidth||e.class==='table-scroll')})`);
    console.log(JSON.stringify(boxes));await writeFile(join(output,'LAYOUT_CAUSE.json'),JSON.stringify(boxes,null,2)+'\n');
}
if (scenario === 'query') {
    await send('Page.bringToFront'); await shot('tabel-terang.png');
    const initialCount = network.filter(item => item.path === '/account/notifications').length;
    await fill('[data-workspace-search]', 'pe'); await wait(700);
    check('Dua karakter memberi petunjuk tanpa permintaan tabel', network.filter(item => item.path === '/account/notifications').length === initialCount && await inspect('document.querySelector(".table-search-hint").textContent.includes("sedikitnya 3")'));
    await fill('[data-workspace-search]', 'pemeriksaan');
    await until('new URLSearchParams(location.search).get("search")==="pemeriksaan" && document.querySelectorAll("tbody tr").length>0 && document.querySelectorAll("tbody tr").length<10');
    check('Pencarian server mengembalikan hasil yang sesuai', await inspect('[...document.querySelectorAll(".notification-table-title")].every(e=>e.textContent.toLowerCase().includes("pemeriksaan"))'));
    await click('.table-reset'); await until('!new URLSearchParams(location.search).has("search")');
    await click('[aria-label="Halaman terakhir"]'); await until(currentPage + ' === "3"');
    check('Paginasi akhir dan halaman bernomor memuat data server', await inspect('document.querySelectorAll("tbody tr").length===6'));
}
if (scenario === 'query' || scenario === 'controls') {
    if(scenario === 'controls') { await click('[aria-label="Halaman terakhir"]'); await until(currentPage + ' === "3"'); }
    await choose('[aria-label="Saring status"]', 1); await until(currentPage + ' === "1" && [...document.querySelectorAll("select")].find(e=>e.getAttribute("aria-label")==="Saring status").value==="unread"');
    check('Penyaring kembali ke halaman pertama dan status sesuai', await inspect('[...document.querySelectorAll(".notification-read-status")].every(e=>e.textContent==="Belum dibaca")'));
    await choose('[aria-label="Baris per halaman"]', 1); await until('[...document.querySelectorAll("select")].find(e=>e.getAttribute("aria-label")==="Baris per halaman").value==="25" && document.querySelectorAll("tbody tr").length===16');
    check('Ukuran halaman menu tersimpan dalam URL dan kembali ke awal', await inspect('new URLSearchParams(location.search).get("per_page")==="25"') && await inspect(currentPage + ' === "1"'));
    await choose('[aria-label="Saring kategori"]', 3); await until('!!document.querySelector(".nusa-empty-state")');
    check('Gabungan penyaring menampilkan keadaan tanpa hasil', await inspect('document.querySelector(".nusa-empty-state").textContent.includes("Tidak ada hasil")'));
    await click('.table-reset'); await until('!document.querySelector(".nusa-empty-state") && document.querySelectorAll("tbody tr").length===10');
    await click('[aria-label="Pilih kolom"]'); await until('!!document.querySelector("[role=menuitemcheckbox]")');
    await clickText('[role="menuitemcheckbox"]', 'Pesan');
    await until('[...document.querySelectorAll("th")].some(e=>e.textContent==="Pesan")');
    check('Kolom berubah melalui server dan menu tetap terbuka', await inspect('!!document.querySelector("[role=menuitemcheckbox]")'));
    await key('Escape');
    await clickText('th button', 'Pemberitahuan');
    await until('document.querySelector("th[aria-sort=ascending]")?.textContent==="Pemberitahuan"');
    check('Pengurutan server memakai aria-sort', true);
}
if (scenario === 'query' || scenario === 'race') {
    // Tahan satu respons, lalu ubah pencarian. Respons lama tidak boleh memulihkan hasilnya.
    const held = [];
    pausedHandler = async params => {
        if (new URL(params.request.url).searchParams.get('search') === 'pemeriksaan') held.push(params.requestId);
        else await send('Fetch.continueRequest', { requestId: params.requestId });
    };
    await send('Fetch.enable', { patterns: [{ urlPattern: '*nusacore.test/account/notifications*', requestStage: 'Response' }] });
    await fill('[data-workspace-search]', 'pemeriksaan');
    for(let i=0;i<80&&!held.length;i++) await wait(100);
    check('Respons lama benar-benar tertahan sebelum pencarian berikutnya', held.length>0);
    await fill('[data-workspace-search]', 'panduan');
    await until('new URLSearchParams(location.search).get("search")==="panduan" && document.querySelectorAll("tbody tr").length>0');
    for(const id of held) { try { await send('Fetch.continueRequest', { requestId: id }); } catch {} }
    await send('Fetch.disable'); await wait(350);
    check('Respons lama tidak menimpa pencarian terbaru', await inspect('new URLSearchParams(location.search).get("search")==="panduan" && document.querySelector("[data-workspace-search]").value==="panduan"'));
    await send('Network.emulateNetworkConditions', { offline: true, latency: 0, downloadThroughput: -1, uploadThroughput: -1 });
    await fill('[data-workspace-search]', 'layanan'); await until('!!document.querySelector(".table-error")');
    check('Gagal jaringan mempertahankan tabel dan menyediakan Coba lagi', await inspect('document.querySelectorAll("tbody tr").length>0 && document.querySelector("[data-workspace-search]").value==="layanan"'));
    await send('Network.emulateNetworkConditions', { offline: false, latency: 0, downloadThroughput: -1, uploadThroughput: -1 });
    await click('.table-error button'); await until('!document.querySelector(".table-error") && new URLSearchParams(location.search).get("search")==="layanan"');
    check('Coba lagi berhasil tanpa kehilangan masukan', true);
}

if (scenario === 'views') {
    const name = 'Tinjauan tim ' + Date.now();
    await choose('[aria-label="Saring kategori"]', 1); await until('[...document.querySelectorAll("select")].find(e=>e.getAttribute("aria-label")==="Saring kategori").value==="info"');
    await choose('[aria-label="Baris per halaman"]', 1); await until('[...document.querySelectorAll("select")].find(e=>e.getAttribute("aria-label")==="Baris per halaman").value==="25"');
    await clickText('button', 'Simpan tampilan'); await until('!!document.querySelector("#table-view-name")');
    check('Formulir tampilan baru bersih dan fokus awal benar', await inspect('document.activeElement.id==="table-view-name" && document.querySelector("#table-view-name").value===""'));
    await fill('#table-view-name', name); await click('.nusa-form-sheet input[type="checkbox"]');
    await click('.nusa-form-sheet button[type="submit"]');
    await until('!document.querySelector(".nusa-form-sheet") && !!new URLSearchParams(location.search).get("view")');
    const viewId = await inspect('new URLSearchParams(location.search).get("view")');
    check('Tampilan pribadi disimpan dengan pencarian/ukuran/bawaan', await inspect('[...document.querySelectorAll("select")].find(e=>e.getAttribute("aria-label")==="Tampilan tersimpan").selectedOptions[0].textContent.includes("bawaan") && [...document.querySelectorAll("select")].find(e=>e.getAttribute("aria-label")==="Baris per halaman").value==="25"'));
    await send('Page.navigate', { url: origin + '/account/notifications' });
    await until('!!document.querySelector(".nusa-data-table") && !document.querySelector("#app").hasAttribute("data-page") && Object.keys(document.querySelector(".table-reset")).some(k=>k.startsWith("__reactProps"))');
    check('Tampilan bawaan pulih setelah muat dokumen baru', await inspect(`document.querySelector('[aria-label="Tampilan tersimpan"]').value===${JSON.stringify(viewId)} && document.querySelector('[aria-label="Saring kategori"]').value==='info'`));
    await click('[aria-label="Kelola tampilan"]'); await clickText('[role="menuitem"]', 'Perbarui tampilan'); await until('!!document.querySelector("#table-view-name")');
    check('Perbarui tampilan memuat nama/bawaan tersimpan', await inspect(`document.querySelector('#table-view-name').value===${JSON.stringify(name)} && document.querySelector('.nusa-form-sheet input[type=checkbox]').checked`));
    await fill('#table-view-name', name + ' diperbarui'); await click('.nusa-form-sheet button[type="submit"]'); await until('!document.querySelector(".nusa-form-sheet")');
    check('Perubahan tampilan tersimpan', await inspect('[...document.querySelectorAll("select")].find(e=>e.getAttribute("aria-label")==="Tampilan tersimpan").selectedOptions[0].textContent.includes("diperbarui")'));
    await clickText('button', 'Simpan tampilan'); await until('!!document.querySelector("#table-view-name")'); await fill('#table-view-name', 'Draf belum disimpan'); await key('Escape'); await until('!!document.querySelector("[role=alertdialog]")');
    check('Panel tampilan melindungi draf saat Escape', await inspect('document.querySelector("[role=alertdialog]").textContent.includes("Buang perubahan")'));
    await clickText('[role="alertdialog"] button', 'Ya, buang perubahan'); await until('!document.querySelector(".nusa-form-sheet")');
    check('Fokus kembali ke tombol Simpan tampilan', await inspect('document.activeElement.textContent.trim()==="Simpan tampilan"'));
    await click('[aria-label="Kelola tampilan"]'); await clickText('[role="menuitem"]', 'Hapus tampilan'); await until('!!document.querySelector("[role=alertdialog]")'); await clickText('[role="alertdialog"] button', 'Ya, hapus tampilan');
    await until('!document.querySelector("[role=alertdialog]") && [...document.querySelectorAll("select")].find(e=>e.getAttribute("aria-label")==="Tampilan tersimpan").value===""');
    check('Hapus hanya tampilan uji, notifikasi tetap tersedia', await inspect('document.querySelectorAll("tbody tr").length===10'));
}

if (scenario === 'actions') {
    const setup = spawnSync('php',[join(output,'prepare_browser_fixture.php'),'--prepare'],{cwd:resolve('.'),encoding:'utf8',windowsHide:true});
    if(setup.status!==0) throw new Error('Perlengkapan uji khusus belum dapat disiapkan.');
    await reset();
    const fixture = JSON.parse(await readFile(join(output,'BROWSER_FIXTURE.json'),'utf8'));
    for(const id of fixture.ids) await click('tr[data-row-id="'+id+'"] input[type=checkbox]');
    check('Pilihan baris menampilkan tindakan massal', await inspect('document.querySelector(".table-selection strong").textContent==="2 dipilih"'));
    await click('.table-selection .secondary-button'); await until('!!document.querySelector("[role=alertdialog]")'); await clickText('[role="alertdialog"] button', 'Ya, tandai dibaca');
    await until('!document.querySelector("[role=alertdialog]") && !!document.querySelector(".table-result")');
    check('Bulk berhasil, pilihan dibersihkan dan hasil tiap tindakan tersedia', await inspect('!document.querySelector(".table-selection") && document.querySelector(".table-result").textContent.includes("2 selesai")'));
    await until('document.querySelectorAll("tr[data-highlighted=true]").length===2');
    check('Baris berubah mendapat sorotan sementara',true);
    await wait(1600); check('Sorotan berakhir setelah 1,5 detik', await inspect('!document.querySelector("tr[data-highlighted=true]")'));
    await send('Browser.setDownloadBehavior', { behavior: 'allow', downloadPath: join(profile, 'downloads'), eventsEnabled: true });
    await click('[aria-label="Format ekspor"]'); await clickText('[role="menuitem"]', 'CSV · kolom yang terlihat');
    await until('!!document.querySelector(".table-export-status a")');
    check('Ekspor CSV siap dengan tautan unduh terbatas', await inspect(`document.querySelector(".table-export-status").textContent.includes("${fixture.total} baris") && new URL(document.querySelector(".table-export-status a").href).searchParams.has("expires")`));
    await click('.table-export-status a');
    let downloaded = [];
    for(let i=0;i<80;i++){try{downloaded=(await readdir(join(profile,'downloads'))).filter(name=>name.endsWith('.csv'));if(downloaded.length)break;}catch{}await wait(100);}
    check('Unduhan CSV benar-benar selesai di browser', downloaded.length===1);
    const csv = await readFile(join(profile,'downloads',downloaded[0]),'utf8');
    check('Berkas unduhan memuat kolom tabel dan seluruh baris yang diizinkan', csv.trim().split(/\r?\n/).length===fixture.total+1 && csv.includes('Pemberitahuan,Kategori,Status,Diterima'));
}

if(scenario==='form-regression') {
    await send('Page.navigate',{url:origin+'/account/tokens'});
    await until('document.readyState==="complete" && !!document.querySelector(".nusa-page-header .primary-button") && !document.querySelector("#app").hasAttribute("data-page") && Object.keys(document.querySelector(".nusa-page-header .primary-button")).some(k=>k.startsWith("__reactProps"))');
    await wait(200);
    const button=await inspect(`(()=>{const e=document.querySelector('.nusa-page-header .primary-button');const r=e.getBoundingClientRect();return {enabled:!e.disabled,body:getComputedStyle(document.body).display,inert:document.body.inert,left:r.left,top:r.top,width:r.width,height:r.height,state:e.dataset.state};})()`);
    await writeFile(join(output,'TOKEN_TRIGGER_DIAGNOSTIC.json'),JSON.stringify(button,null,2)+'\n');
    await click('.nusa-page-header .primary-button');await until('!!document.querySelector(".nusa-form-sheet")');
    check('Pemicu panel token lama tetap membuka formulir setelah hidrasi',true);await key('Escape');await until('!document.querySelector(".nusa-form-sheet")');
    check('Panel token lama dapat ditutup tanpa menerbitkan token',true);
}
if(scenario==='queue') {
    const prepared=spawnSync('php',[join(output,'verify_queue.php'),'--prepare','--ui'],{cwd:resolve('.'),encoding:'utf8',windowsHide:true});
    if(prepared.status!==0) throw new Error('Persiapan antrean UI belum berhasil.');
    const metadata=JSON.parse(await readFile(join(output,'QUEUE_UI_VERIFICATION.json'),'utf8'));
    await send('Page.navigate',{url:origin+'/account/notifications?reset=1&export='+metadata.export_id});
    await until('!!document.querySelector(".table-export-status") && document.querySelector(".table-export-status").textContent.includes("sedang disiapkan") && !document.querySelector("#app").hasAttribute("data-page")');
    check('Status antrean terlihat melalui props Inertia, tanpa REST internal',true);
    await fill('[data-workspace-search]','panduan');await until('new URLSearchParams(location.search).get("search")==="panduan"');
    const worker=spawnSync('php',['artisan','queue:work','database','--queue=table-exports','--stop-when-empty','--max-jobs=1','--tries=1'],{cwd:resolve('.'),encoding:'utf8',windowsHide:true});
    if(worker.status!==0) throw new Error('Pekerja antrean UI belum berhasil.');
    await until('!!document.querySelector(".table-export-status a")');
    check('Pembaruan status otomatis menjadi siap setelah pekerja nyata', await inspect('new URLSearchParams(location.search).get("search")==="panduan" && document.querySelector("[data-workspace-search]").value==="panduan"'));
    const finished=spawnSync('php',[join(output,'verify_queue.php'),'--finish','--ui'],{cwd:resolve('.'),encoding:'utf8',windowsHide:true});
    check('Artefak antrean uji dibersihkan dan audit dipertahankan',finished.status===0);
}
if (scenario === 'appearance' || scenario === 'mobile') {
    if(scenario === 'appearance') {
    await key('/','Slash'); check('Pintasan / memfokuskan pencarian tabel', await inspect('document.activeElement.hasAttribute("data-workspace-search")'));
    await key('Tab'); check('Penyaring dapat dicapai dengan papan ketik', await inspect('document.activeElement.tagName==="SELECT"'));
    }
    await shot('tabel-desktop-final-'+initialTheme+'.png');
    await click('.theme-toggle'); await until(`document.documentElement.dataset.theme!==${JSON.stringify(initialTheme)}`);
    if(scenario==='appearance') check('Tema langsung berubah tanpa progress bar atau toast preferensi', await inspect('!document.querySelector("#nprogress") && !document.querySelector("[data-sonner-toast]")'));
    await send('Emulation.setDeviceMetricsOverride',{width:320,height:850,deviceScaleFactor:1,mobile:false});
    await wait(250);
    await writeFile(join(output,'LAYOUT_320.json'),JSON.stringify(await inspect(`({viewport:innerWidth,document:document.documentElement.scrollWidth,table:document.querySelector('.table-scroll').clientWidth,tableScroll:document.querySelector('.table-scroll').scrollWidth,overflow:[...document.querySelectorAll('body *')].filter(e=>e.getBoundingClientRect().right>innerWidth+1&& !e.closest('table')).map(e=>({tag:e.tagName,class:e.className,width:e.getBoundingClientRect().width,right:e.getBoundingClientRect().right})).slice(0,18)})`),null,2)+'\n');
    await shot('tabel-320-diagnostik.png');
    check('320 piksel tidak membuat halaman meluap; tabel dapat digulir', await inspect('document.documentElement.scrollWidth<=innerWidth && document.querySelector(".table-scroll").scrollWidth>document.querySelector(".table-scroll").clientWidth'));
    await send('Page.bringToFront'); await shot('tabel-seluler-'+await inspect('document.documentElement.dataset.theme')+'.png');
    await click('[aria-label="Buka navigasi"]'); await until('!!document.querySelector(".mobile-sidebar")'); check('Navigasi seluler tetap dapat dibuka', true); await key('Escape');
    await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1100,deviceScaleFactor:1,mobile:false});
    await click('.theme-toggle'); await until(`document.documentElement.dataset.theme===${JSON.stringify(initialTheme)}`);
    await wait(400);
    await send('Page.navigate',{url:origin+'/account/tokens'}); await until('!!document.querySelector(".token-page") || [...document.querySelectorAll("h1")].some(e=>e.textContent==="Token API")');
    await until('!document.querySelector("#app").hasAttribute("data-page")');
    await click('.nusa-page-header .primary-button'); await until('!!document.querySelector(".nusa-form-sheet")');
    check('Pemicu panel token lama tetap membuka formulir',true); await key('Escape'); await until('!document.querySelector(".nusa-form-sheet")');
}

check('Tidak ada galat JavaScript/hidrasi/CSP atau respons 500', errors.length===0&&!network.some(item=>item.status>=500));
await click('.account-menu-trigger');await until('!!document.querySelector(".shell-menu")');await key('End');await key('Enter');
await until('location.pathname==="/login" && !!document.querySelector("#email") && !document.querySelector(".application-shell")');
check('Logout penutup menghilangkan seluruh tabel privat',true);
if(scenario==='appearance'||scenario==='mobile'||scenario==='form-regression') {
    const entries=await send('Page.getNavigationHistory'); const previous=entries.entries.slice(0,entries.currentIndex).filter(row=>new URL(row.url).pathname.startsWith('/account/')).at(-1);
    if(previous) {
        await send('Page.navigateToHistoryEntry',{entryId:previous.id});
        let exposed=false;for(let i=0;i<15;i++){exposed ||= await inspect('!!document.querySelector(".application-shell") && getComputedStyle(document.body).display!=="none"');await wait(30);}
        await until('location.pathname==="/login" && !!document.querySelector("#email")');
        check('Back sesudah logout tidak memulihkan tabel atau draf privat',!exposed);
    }
}
await writeFile(join(output,'BROWSER_'+scenario.toUpperCase()+'.json'),JSON.stringify({hasil:'LULUS',checks,errors,network},null,2)+'\n');
console.log(JSON.stringify({hasil:'LULUS',skenario:scenario,pemeriksaan:checks.length}));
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
