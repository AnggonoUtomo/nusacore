import assert from 'node:assert/strict';
import { test } from 'node:test';
import { UiPreferenceStore } from '../../resources/js/Support/UiPreferenceStore.ts';

const initial = { theme: 'light', accent: 'default', sidebar_collapsed: false };
const deferred = () => { let resolve, reject; const promise = new Promise((yes, no) => { resolve = yes; reject = no; }); return { promise, resolve, reject }; };
const settle = () => new Promise(resolve => setImmediate(resolve));

test('UI berubah sebelum jaringan dan masukan cepat digabung menjadi satu penyimpanan', async t => {
    t.mock.timers.enable({ apis: ['setTimeout'] });
    const calls = [];
    const store = new UiPreferenceStore(initial, async change => { calls.push(change); });
    store.update({ sidebar_collapsed: true });
    store.update({ theme: 'dark' });
    store.update({ accent: 'forest' });
    assert.deepEqual(store.getSnapshot().preferences, { theme: 'dark', accent: 'forest', sidebar_collapsed: true });
    assert.equal(calls.length, 0);
    t.mock.timers.tick(150);
    await settle();
    assert.equal(calls.length, 1);
    assert.deepEqual(calls[0], { theme: 'dark', accent: 'forest', sidebar_collapsed: true });
    assert.equal(store.getSnapshot().saving, false);
    store.dispose();
});

test('satu permintaan berjalan dan balasan lama tidak menimpa pilihan terbaru', async () => {
    const first = deferred(), second = deferred();
    const calls = [];
    const store = new UiPreferenceStore(initial, change => { calls.push(change); return calls.length === 1 ? first.promise : second.promise; });
    store.update({ theme: 'dark' }); store.flush();
    store.update({ theme: 'light', accent: 'plum', sidebar_collapsed: true }); store.flush();
    assert.equal(calls.length, 1);
    first.resolve(); await settle();
    assert.equal(calls.length, 2);
    assert.deepEqual(store.getSnapshot().preferences, { theme: 'light', accent: 'plum', sidebar_collapsed: true });
    assert.deepEqual(calls[1], { theme: 'light', accent: 'plum', sidebar_collapsed: true });
    second.resolve(); await settle();
    assert.equal(store.getSnapshot().saving, false);
    store.dispose();
});

test('kegagalan memulihkan data terkonfirmasi dan coba lagi memakai niat terbaru', async () => {
    const request = deferred(); const calls = [];
    const store = new UiPreferenceStore(initial, change => { calls.push(change); return calls.length === 1 ? request.promise : Promise.resolve(); });
    store.update({ theme: 'dark' }); store.flush();
    store.update({ accent: 'cooper' });
    request.reject(new Error('simulasi jaringan')); await settle();
    assert.deepEqual(store.getSnapshot().preferences, initial);
    assert.ok(store.getSnapshot().error);
    assert.equal(calls.length, 1);
    store.retry(); store.flush(); await settle();
    assert.deepEqual(store.getSnapshot().preferences, { ...initial, theme: 'dark', accent: 'cooper' });
    assert.equal(store.getSnapshot().error, '');
    assert.equal(store.getSnapshot().saving, false);
    store.dispose();
});

test('props lama diabaikan saat menyimpan; perubahan server saat diam tetap diterima', async () => {
    const request = deferred();
    const store = new UiPreferenceStore(initial, () => request.promise);
    store.update({ accent: 'ruby' }); store.flush();
    store.syncServer(initial);
    assert.equal(store.getSnapshot().preferences.accent, 'ruby');
    request.resolve(); await settle();
    store.syncServer({ ...initial, accent: 'aurora' });
    assert.equal(store.getSnapshot().preferences.accent, 'aurora');
    store.dispose();
});

test('pergantian akun membatalkan permintaan dan tidak mengirim antrean akun lama', async () => {
    const request = deferred(); let count = 0, signal;
    const store = new UiPreferenceStore(initial, (_, activeSignal) => { count++; signal = activeSignal; return request.promise; });
    store.update({ theme: 'dark' }); store.flush();
    store.update({ accent: 'plum' }); store.dispose();
    assert.equal(signal.aborted, true);
    request.resolve(); await settle();
    assert.equal(count, 1);
});

test('pilihan yang dikembalikan sebelum dikirim tidak menulis data yang sama', async () => {
    let count = 0;
    const store = new UiPreferenceStore(initial, async () => { count++; });
    store.update({ sidebar_collapsed: true }); store.update({ sidebar_collapsed: false }); store.flush();
    await settle();
    assert.equal(count, 0);
    assert.equal(store.getSnapshot().saving, false);
    store.dispose();
});
