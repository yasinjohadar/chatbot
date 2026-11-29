import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AppLink from '@/Components/ui/AppLink';
import { useAuth } from '@/hooks/useAuth';
import { menu, type MenuItem } from '@/lib/navigation';
import { cx } from '@/lib/format';
import { sidebarPointer } from '@/lib/theme';

/* Markup ported 1:1 from resources/views/admin/layouts/main-sidebar.blade.php. */

const isActive = (item: MenuItem): boolean =>
    item.route ? (item.active ?? [item.route]).some((p) => route().current(p)) : !!item.children?.some(isActive);

function MenuNode({ item, depth }: { item: MenuItem; depth: number }) {
    const { url } = usePage();
    const active = isActive(item);
    const [open, setOpen] = useState(active);

    // Open the branch containing the current page after each navigation.
    useEffect(() => {
        if (active) setOpen(true);
    }, [url, active]);

    const icon = depth === 0 && item.icon && (
        <span className={cx('side-menu__icon side-menu__icon--boxed', item.tone && `side-menu__icon--${item.tone}`)}>
            <i className={item.icon} />
        </span>
    );
    const label = depth === 0 ? <span className="side-menu__label">{item.label}</span> : item.label;

    if (item.children) {
        return (
            <li className={cx('slide has-sub', open && 'open', active && 'active')}>
                <a href="#" className={cx('side-menu__item', depth === 0 && active && 'active')} onClick={(e) => (e.preventDefault(), setOpen(!open))}>
                    {icon}
                    {label}
                    <i className="ri-arrow-left-s-line side-menu__angle" />
                </a>
                <MenuList items={item.children} depth={depth + 1} open={open} />
            </li>
        );
    }

    return (
        <li className={cx('slide', active && 'active')}>
            <AppLink to={item.route} className={cx('side-menu__item', depth === 0 && active && 'active')}>
                {icon}
                {label}
            </AppLink>
        </li>
    );
}

function MenuList({ items, depth, open = true }: { items: MenuItem[]; depth: number; open?: boolean }) {
    const { can } = useAuth();

    return (
        <ul className={depth === 0 ? 'main-menu' : `slide-menu child${depth}`} style={depth === 0 ? undefined : { display: open ? 'block' : 'none' }}>
            {items
                .filter((i) => can(i.permission))
                .map((item) => (
                    <MenuNode key={item.label} item={item} depth={depth} />
                ))}
        </ul>
    );
}

const Logo = ({ className, w, size, fill, text }: { className: string; w: number; size: number; fill: string; text: string }) => (
    <svg className={className} width={w} height="40" viewBox={`0 0 ${w} 40`} xmlns="http://www.w3.org/2000/svg">
        <text x={w / 2} y={w === 40 ? 25 : 26} fontFamily="Arial, sans-serif" fontSize={size} fontWeight="700" fill={fill} textAnchor="middle">
            {text}
        </text>
    </svg>
);

const Arrow = ({ d }: { d: string }) => (
    <svg xmlns="http://www.w3.org/2000/svg" fill="#7b8191" width="24" height="24" viewBox="0 0 24 24">
        <path d={d} />
    </svg>
);

export default function Sidebar() {
    return (
        <aside
            className="app-sidebar sticky sidebar-premium"
            id="sidebar"
            onMouseEnter={() => sidebarPointer('enter')}
            onMouseLeave={() => sidebarPointer('leave')}
            onClick={() => sidebarPointer('click')}
        >
            <div className="main-sidebar-header">
                <AppLink to="admin.dashboard" className="header-logo">
                    <Logo className="desktop-logo" w={120} size={16} fill="#1e293b" text="لوحة التحكم" />
                    <Logo className="toggle-logo" w={40} size={12} fill="#2563eb" text="LD" />
                    <Logo className="desktop-white" w={120} size={16} fill="#f8fafc" text="لوحة التحكم" />
                    <Logo className="toggle-white" w={40} size={12} fill="#f8fafc" text="LD" />
                </AppLink>
            </div>

            <div className="main-sidebar" id="sidebar-scroll">
                <nav className="main-menu-container nav nav-pills flex-column sub-open">
                    <div className="slide-left" id="slide-left">
                        <Arrow d="M13.293 6.293 7.586 12l5.707 5.707 1.414-1.414L10.414 12l4.293-4.293z" />
                    </div>
                    <MenuList items={menu} depth={0} />
                    <div className="slide-right" id="slide-right">
                        <Arrow d="M10.707 17.707 16.414 12l-5.707-5.707-1.414 1.414L13.586 12l-4.293 4.293z" />
                    </div>
                </nav>
            </div>
        </aside>
    );
}
