type PrivateState = { page?: { props?: { auth?: { user?: { id?: string } | null } } } };
type Marker = { nusaPrivate: string };

export const privateActor = (state: unknown): string | null => (state as PrivateState | null)?.page?.props?.auth?.user?.id ?? null;
export const isPrivateMarker = (state: unknown): state is Marker => typeof (state as Marker | null)?.nusaPrivate === 'string';

// Adaptor HTTP: history.state hanya memuat penanda, tanpa props atau draf privat.
export class PrivateHistoryVault {
    private entries = new Map<string, unknown>();
    constructor(private limit = 100) {}

    store(state: unknown, previous?: unknown): Marker {
        const key = isPrivateMarker(previous) && this.entries.has(previous.nusaPrivate) ? previous.nusaPrivate : Array.from(crypto.getRandomValues(new Uint8Array(16)), byte => byte.toString(16).padStart(2, '0')).join('');
        this.entries.delete(key);
        this.entries.set(key, structuredClone(state));
        while (this.entries.size > this.limit) this.entries.delete(this.entries.keys().next().value!);
        return { nusaPrivate: key };
    }

    restore(marker: unknown): unknown | null {
        return isPrivateMarker(marker) && this.entries.has(marker.nusaPrivate) ? structuredClone(this.entries.get(marker.nusaPrivate)) : null;
    }

    clear() { this.entries.clear(); }
}
