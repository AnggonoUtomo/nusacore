export type AuditLogEntry = { id: string; created_at: string; original_actor: string; effective_actor: string; actors_differ: boolean; event: string; module: string; subject: string; source: string; critical: boolean; impersonation: boolean };
export type AuditLogDetail = AuditLogEntry & { subject_id: string | null; session_id: string | null; changes: { label: string; before: string; after: string }[] };
export const auditTime = (value: string) => new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Jakarta' }).format(new Date(value));
