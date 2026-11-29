import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import AppLink from './AppLink';

export interface Crumb {
    label: string;
    to?: string;
}

interface Props {
    title: string;
    subtitle?: ReactNode;
    breadcrumbs?: Crumb[];
    actions?: ReactNode;
    /** Browser tab title (defaults to `title`). */
    pageTitle?: string;
}

/** Page title + breadcrumbs + actions. Also sets the document <title>. */
export default function PageHeader({ title, subtitle, breadcrumbs, actions, pageTitle }: Props) {
    return (
        <>
            <Head title={pageTitle ?? title} />
            <div className="page-header-premium mb-4">
                {breadcrumbs && breadcrumbs.length > 0 && (
                    <nav className="page-breadcrumb mb-2" aria-label="breadcrumb">
                        <ol className="breadcrumb mb-0">
                            {breadcrumbs.map((crumb, i) =>
                                i === breadcrumbs.length - 1 || !crumb.to ? (
                                    <li key={i} className={`breadcrumb-item${i === breadcrumbs.length - 1 ? ' active' : ''}`}>
                                        {crumb.label}
                                    </li>
                                ) : (
                                    <li key={i} className="breadcrumb-item">
                                        <AppLink to={crumb.to}>{crumb.label}</AppLink>
                                    </li>
                                ),
                            )}
                        </ol>
                    </nav>
                )}
                <div className="d-md-flex d-block align-items-start justify-content-between gap-3">
                    <div>
                        <h4 className="page-title fw-bold fs-22 mb-1">{title}</h4>
                        {subtitle && <p className="text-muted fs-13 mb-0">{subtitle}</p>}
                    </div>
                    {actions && <div className="action-card flex-shrink-0">{actions}</div>}
                </div>
            </div>
        </>
    );
}
