import type { route as routeFn } from 'ziggy-js';
import type { SharedProps } from './index';

declare global {
    /** Ziggy route helper, injected by the @routes Blade directive. */
    var route: typeof routeFn;
}

declare module '@inertiajs/core' {
    interface PageProps extends SharedProps {}
}
