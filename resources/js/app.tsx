import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import type { ComponentType, ReactNode } from 'react';
import AdminLayout from '@/Layouts/AdminLayout';
import AuthLayout from '@/Layouts/AuthLayout';

type PageModule = { default: ComponentType & { layout?: (page: ReactNode) => ReactNode } };

// One lazy chunk per page: users only download the code of the pages they open.
const pages = import.meta.glob<PageModule>('./Pages/**/*.tsx');

createInertiaApp({
    title: (title) => (title ? `${title} | لوحة التحكم` : 'لوحة التحكم'),
    resolve: async (name) => {
        const module = await pages[`./Pages/${name}.tsx`]();
        const Layout = name.startsWith('Auth/') ? AuthLayout : AdminLayout;
        // Persistent layout: header/sidebar are not re-mounted between visits.
        module.default.layout ??= (page) => <Layout>{page}</Layout>;
        return module;
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
    progress: { color: '#4f46e5', delay: 150 },
});
