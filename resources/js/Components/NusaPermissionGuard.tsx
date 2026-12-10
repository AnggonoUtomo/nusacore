import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { allowsPermissions, type PermissionRule } from '../Support/Permissions';
import type { FoundationPageProps } from '../Types';

export function usePermission(rule: PermissionRule): boolean {
    const { auth } = usePage<FoundationPageProps>().props;
    return !!auth.user && allowsPermissions(auth.permissions, rule);
}

export default function NusaPermissionGuard({ children, fallback = null, ...rule }: PermissionRule & { children: ReactNode; fallback?: ReactNode }) {
    return usePermission(rule) ? children : fallback;
}
