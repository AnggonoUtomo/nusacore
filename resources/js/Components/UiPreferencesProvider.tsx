import { router, usePage } from '@inertiajs/react';
import { createContext, useContext, useEffect, useState, useSyncExternalStore, type ReactNode } from 'react';
import { useRoute } from 'ziggy-js';
import { UiPreferenceStore } from '../Support/UiPreferenceStore';
import type { FoundationPageProps, UiPreferences } from '../Types';

const StoresContext = createContext<Map<string, UiPreferenceStore> | null>(null);

export function UiPreferencesProvider({ children }: { children: ReactNode }) {
    // Provider dibuat per aplikasi/per permintaan SSR, tanpa keadaan global lintas pengguna.
    const [stores] = useState(() => new Map<string, UiPreferenceStore>());
    useEffect(() => router.on('navigate', event => {
        const actor = (event.detail.page.props.auth as FoundationPageProps['auth'] | undefined)?.user?.id;
        for (const [id, store] of stores) {
            if (id !== actor) { store.dispose(); stores.delete(id); }
        }
    }), [stores]);
    return <StoresContext.Provider value={stores}>{children}</StoresContext.Provider>;
}

export function useUiPreferences() {
    const { ui, auth, ziggy, impersonation } = usePage<FoundationPageProps>().props;
    const stores = useContext(StoresContext);
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    if (!stores || !auth.user) throw new Error('Preferensi memerlukan akun dan penyedia keadaan yang sah.');
    const actorId = auth.user.id;
    let store = stores.get(actorId);
    if (!store) {
        store = new UiPreferenceStore(ui.preferences, (change: Partial<UiPreferences>, signal: AbortSignal) => new Promise<void>((resolve, reject) => {
            if (impersonation) { resolve(); return; }
            let cancel: (() => void) | undefined;
            const abort = () => cancel?.();
            const failed = () => reject(new Error('Preferensi belum tersimpan.'));
            router.patch(route('preferences.update'), change, {
                async: true, only: ['ui'], preserveScroll: true, preserveState: true, preserveUrl: true, showProgress: false,
                onCancelToken: token => { cancel = token.cancel; if (signal.aborted) cancel(); else signal.addEventListener('abort', abort, { once: true }); },
                onSuccess: page => { if ((page.props.auth as FoundationPageProps['auth'] | undefined)?.user?.id === actorId) resolve(); else failed(); },
                onError: failed, onCancel: failed,
                onHttpException: () => { failed(); return false; },
                onNetworkError: () => { failed(); return false; },
                onFinish: () => signal.removeEventListener('abort', abort),
            });
        }));
        stores.set(actorId, store);
    }
    const snapshot = useSyncExternalStore(store.subscribe, store.getSnapshot, store.getServerSnapshot);
    useEffect(() => { if (!impersonation) store.syncServer(ui.preferences); }, [store, ui.preferences, impersonation]);
    return { ...snapshot, update: store.update, retry: store.retry };
}
