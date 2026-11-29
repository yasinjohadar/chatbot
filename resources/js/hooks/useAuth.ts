import { usePage } from '@inertiajs/react';

/** Current user plus a `can()` helper backed by the shared permission list (mirrors @can). */
export function useAuth() {
    const { auth } = usePage().props;
    const can = (permission?: string | null) => !permission || auth.permissions.includes(permission);

    return { user: auth.user, permissions: auth.permissions, can };
}
