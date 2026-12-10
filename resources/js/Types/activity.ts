export type ActivityEntry = { id: string; title: string; occurred_at: string; source: string;
    original_actor: { name: string; self: boolean }; effective_actor: { name: string; self: boolean };
    actors_differ: boolean; impersonation: boolean; changes: { label: string; before?: string; after: string }[] };
export type ActivityPayload = { state: 'ready' | 'forbidden'; data: ActivityEntry[]; has_more: boolean };
