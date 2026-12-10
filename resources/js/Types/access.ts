export type PermissionOption = { id: string; name: string; label: string; group: string; module: string | null; registered: boolean; grantable?: boolean; reasons?: string[] };
export type AccessRole = { id: string; name: string; guard_name: string; created_at: string; permissions_count: number; users_count: number; protected: boolean; permission_ids: string[]; version: string; can: { update: boolean; delete: boolean } };
export type RoleAssignment = { user_id: string; name: string; version: string; role_ids: string[]; options: { id: string; name: string; protected: boolean; grantable: boolean }[] };

export type AccessPreviewData = { mode: 'role' | 'user'; target: string; options: { id: string; name: string }[]; permissions: PermissionOption[]; active: boolean; canPreviewUsers: boolean; search: string; menus: string[]; actions: string[]; note: string };
