import type { UiPreferences } from '../Types';

type Snapshot = { preferences: UiPreferences; saving: boolean; error: string };
type Save = (change: Partial<UiPreferences>, signal: AbortSignal) => Promise<void>;
const keys = ['theme', 'accent', 'sidebar_collapsed'] as const;
const equal = (a: UiPreferences, b: UiPreferences) => keys.every(key => a[key] === b[key]);

/** Satu antrean per akun; tampilan langsung berubah, penulisan tetap berurutan. */
export class UiPreferenceStore {
    private confirmed: UiPreferences;
    private snapshot: Snapshot;
    private initialSnapshot: Snapshot;
    private save: Save;
    private listeners = new Set<() => void>();
    private timer: ReturnType<typeof setTimeout> | undefined;
    private active: AbortController | undefined;
    private retryTarget: UiPreferences | undefined;
    private disposed = false;

    constructor(initial: UiPreferences, save: Save) {
        this.confirmed = { ...initial };
        this.snapshot = this.initialSnapshot = { preferences: { ...initial }, saving: false, error: '' };
        this.save = save;
    }

    getSnapshot = () => this.snapshot;
    getServerSnapshot = () => this.initialSnapshot;
    subscribe = (listener: () => void) => { this.listeners.add(listener); return () => { this.listeners.delete(listener); }; };

    private publish(snapshot: Snapshot) {
        this.snapshot = snapshot;
        this.listeners.forEach(listener => listener());
    }

    update = (change: Partial<UiPreferences>) => {
        if (this.disposed) return;
        this.retryTarget = undefined;
        this.publish({ preferences: { ...this.snapshot.preferences, ...change }, saving: true, error: '' });
        if (this.active) return;
        clearTimeout(this.timer);
        this.timer = setTimeout(this.flush, 150);
    };

    flush = () => {
        clearTimeout(this.timer);
        this.timer = undefined;
        if (this.disposed || this.active) return;
        const change: Partial<UiPreferences> = {};
        for (const key of keys) {
            if (this.confirmed[key] !== this.snapshot.preferences[key]) Object.assign(change, { [key]: this.snapshot.preferences[key] });
        }
        if (!Object.keys(change).length) {
            this.publish({ ...this.snapshot, saving: false });
            return;
        }
        const active = this.active = new AbortController();
        void this.persist(change, active);
    };

    private async persist(change: Partial<UiPreferences>, active: AbortController) {
        try {
            await this.save(change, active.signal);
            if (this.disposed) return;
            this.confirmed = { ...this.confirmed, ...change };
            this.active = undefined;
            if (!equal(this.confirmed, this.snapshot.preferences)) this.flush();
            else this.publish({ ...this.snapshot, saving: false });
        } catch {
            if (this.disposed) return;
            this.active = undefined;
            this.retryTarget = { ...this.snapshot.preferences };
            this.publish({ preferences: { ...this.confirmed }, saving: false, error: 'Pilihan belum tersimpan. Tampilan dikembalikan ke pilihan tersimpan.' });
        }
    }

    retry = () => { if (this.retryTarget) this.update(this.retryTarget); };

    syncServer(preferences: UiPreferences) {
        if (this.disposed || this.active || this.timer || this.snapshot.error || equal(preferences, this.snapshot.preferences)) return;
        this.confirmed = { ...preferences };
        this.publish({ preferences: { ...preferences }, saving: false, error: '' });
    }

    dispose() {
        this.disposed = true;
        clearTimeout(this.timer);
        this.active?.abort();
        this.listeners.clear();
    }
}
