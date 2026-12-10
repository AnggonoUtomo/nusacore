export type PermissionRule = { permission?: string; anyOf?: readonly string[]; allOf?: readonly string[] };

// Beberapa aturan digabung dengan DAN; daftar kosong eksplisit menolak akses.
export function allowsPermissions(permissions: readonly string[], rule: PermissionRule): boolean {
    const has = (permission: string) => permission.length > 0 && permissions.includes(permission);
    return (rule.permission === undefined || has(rule.permission))
        && (rule.anyOf === undefined || rule.anyOf.length > 0 && rule.anyOf.some(has))
        && (rule.allOf === undefined || rule.allOf.length > 0 && rule.allOf.every(has));
}
