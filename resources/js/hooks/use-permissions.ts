import { usePage } from '@inertiajs/react';

export function usePermissions() {
    const { auth } = usePage().props;
    const roles = auth?.roles ?? [];
    const permissions = auth?.permissions ?? [];

    const can = (permission: string): boolean =>
        permissions.includes(permission);

    const canAny = (list: string[]): boolean =>
        list.some((permission) => permissions.includes(permission));

    const hasRole = (role: string): boolean => roles.includes(role);

    return { roles, permissions, can, canAny, hasRole };
}
