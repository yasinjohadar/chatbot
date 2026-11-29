import { useEffect, useState } from 'react';
import { closeMobileSidebar, onResizeSidebar, toggleSidebar } from '@/lib/theme';

/** Current <html data-toggled> (set by the template-compatible helpers in lib/theme). */
export function useSidebar() {
    const html = document.documentElement;
    const [state, setState] = useState(() => html.getAttribute('data-toggled') ?? '');

    useEffect(() => {
        const observer = new MutationObserver(() => setState(html.getAttribute('data-toggled') ?? ''));
        observer.observe(html, { attributes: true, attributeFilter: ['data-toggled'] });
        const stopResize = onResizeSidebar();
        return () => {
            observer.disconnect();
            stopResize();
        };
    }, [html]);

    return { toggle: toggleSidebar, closeMobile: closeMobileSidebar, mobileOpen: state === 'open' };
}
