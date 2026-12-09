import { router } from '@inertiajs/react';
import { isPrivateMarker, privateActor, PrivateHistoryVault } from './PrivateHistoryVault';

type PrivacyPage = { props?: { auth?: { user?: { id: string } | null; loginUrl?: string } }; clearHistory?: boolean };

export default function installPrivateHistory() {
    const root = document.getElementById('app');
    const script = document.querySelector<HTMLScriptElement>('script[data-page="app"]');
    const initial: PrivacyPage = JSON.parse(root?.dataset.page ?? script?.textContent ?? '{}');
    let actor = initial.props?.auth?.user?.id ?? null;
    let hadPrivatePage = !!actor;
    let replaying = false;
    let leaving = false;
    const vault = new PrivateHistoryVault();
    const memoryHistory = location.protocol !== 'https:';
    const channel = typeof BroadcastChannel === 'undefined' ? null : new BroadcastChannel('nusacore-session');
    const loginUrl = new URL(initial.props?.auth?.loginUrl ?? location.href, location.origin);
    if (loginUrl.origin !== location.origin) throw new Error('Tujuan masuk harus berada pada aplikasi yang sama.');

    const hide = () => {
        document.documentElement.dataset.privatePage = 'hidden';
        document.body.inert = true;
    };
    const leave = (url: string) => {
        if (leaving) return;
        leaving = true;
        document.dispatchEvent(new Event('nusacore:session-ended'));
        hide(); vault.clear(); router.cancelAll(); router.flushAll();
        location.replace(url);
    };

    if (memoryHistory) {
        const push = history.pushState.bind(history);
        const replace = history.replaceState.bind(history);
        history.pushState = (state, unused, url) => push(privateActor(state) ? vault.store(state) : state, unused, url);
        history.replaceState = (state, unused, url) => replace(privateActor(state) ? vault.store(state, history.state) : state, unused, url);
    }

    // Daftarkan sebelum router.init agar entri privat tidak sempat dipulihkan ke UI.
    window.addEventListener('popstate', event => {
        if (replaying) return;
        if (isPrivateMarker(event.state)) {
            const restored = vault.restore(event.state);
            event.stopImmediatePropagation();
            if (!restored || !actor || privateActor(restored) !== actor) { leave(location.href); return; }
            replaying = true;
            try { window.dispatchEvent(new PopStateEvent('popstate', { state: restored })); }
            finally { replaying = false; }
        } else if (privateActor(event.state)) {
            // Entri polos dari bundel lama tidak dipercaya, termasuk pada HTTPS.
            event.stopImmediatePropagation(); leave(location.href);
        }
    }, true);

    router.on('navigate', event => {
        const page = event.detail.page as PrivacyPage;
        const nextActor = page.props?.auth?.user?.id ?? null;
        if (actor && actor !== nextActor) {
            vault.clear();
            channel?.postMessage('logout');
            if (!nextActor) {
                actor = null;
                leave(loginUrl.href);
                return;
            }
            leave(location.href);
            return;
        }
        actor = nextActor;
        hadPrivatePage ||= !!actor;
    });
    channel?.addEventListener('message', event => { if (event.data === 'logout' && actor) leave(loginUrl.href); });
    if (!actor && initial.clearHistory) channel?.postMessage('logout');

    window.addEventListener('pagehide', () => {
        if (hadPrivatePage) { hide(); vault.clear(); }
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted && hadPrivatePage) {
            event.stopImmediatePropagation();
            leaving = false;
            leave(location.href);
        }
    }, true);

    // Hapus salinan props SSR dari DOM setelah Inertia selesai membacanya.
    return () => { root?.removeAttribute('data-page'); script?.remove(); };
}
