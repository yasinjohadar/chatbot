import { Link } from '@inertiajs/react';
import type { CSSProperties, MouseEvent, ReactNode } from 'react';

interface Props {
    /** Ziggy route name (preferred). */
    to?: string;
    params?: Parameters<typeof route>[1];
    href?: string;
    className?: string;
    title?: string;
    style?: CSSProperties;
    onClick?: (event: MouseEvent) => void;
    children?: ReactNode;
}

/** Inertia <Link> to a named route (or a raw href). */
export default function AppLink({ to, params, href, ...rest }: Props) {
    const url: string = to ? route(to, params).toString() : (href ?? '#');

    return <Link href={url} {...rest} />;
}
