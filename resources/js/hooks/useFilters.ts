import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

type Filters = Record<string, string>;

/**
 * Server-side list filters synced to the query string.
 * Text fields are debounced; selects apply immediately.
 */
export function useFilters<T extends Filters>(routeName: string, initial: T, debounceMs = 400) {
    const [values, setValues] = useState<T>(initial);
    const timer = useRef<ReturnType<typeof setTimeout>>(undefined);

    useEffect(() => () => clearTimeout(timer.current), []);

    const apply = (next: T) => {
        const query = Object.fromEntries(Object.entries(next).filter(([, v]) => v !== '' && v != null));
        router.get(route(routeName), query, { preserveState: true, preserveScroll: true, replace: true });
    };

    const set = (key: keyof T, value: string, debounce = false) => {
        const next = { ...values, [key]: value };
        setValues(next);
        clearTimeout(timer.current);
        if (debounce) {
            timer.current = setTimeout(() => apply(next), debounceMs);
        } else {
            apply(next);
        }
    };

    const reset = () => {
        const cleared = Object.fromEntries(Object.keys(values).map((k) => [k, ''])) as T;
        setValues(cleared);
        apply(cleared);
    };

    return { values, set, reset, isFiltered: Object.values(values).some((v) => v !== '') };
}
