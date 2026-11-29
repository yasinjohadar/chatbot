import { router } from '@inertiajs/react';
import type { RequestPayload } from '@inertiajs/core';
import { useState } from 'react';

type Method = 'delete' | 'post' | 'patch' | 'put';

/**
 * State for "confirm, then send a request" flows (delete, toggle, ...).
 * `target` is the row being confirmed; null when the dialog is closed.
 */
export function useConfirmAction<T>() {
    const [target, setTarget] = useState<T | null>(null);
    const [processing, setProcessing] = useState(false);

    const run = (method: Method, url: string, data: RequestPayload = {}) => {
        router.visit(url, {
            method,
            data,
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setTarget(null);
            },
        });
    };

    return { target, open: setTarget, close: () => setTarget(null), processing, run };
}
