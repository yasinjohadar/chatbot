import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

interface Props {
    children: ReactNode;
}

/** Centered card used by every guest page (login, password reset, ...). */
export default function AuthLayout({ children }: Props) {
    const { flash } = usePage().props;

    return (
        <div className="container py-5 min-vh-100 d-flex align-items-center justify-content-center">
            <div className="card custom-card shadow-sm w-100" style={{ maxWidth: 440 }}>
                <div className="card-body p-4 p-md-5">
                    {flash.status && <div className="alert alert-success mb-3">{flash.status}</div>}
                    {children}
                </div>
            </div>
        </div>
    );
}

export function AuthHeading({ title, subtitle, icon = 'ri-shield-user-line' }: { title: string; subtitle?: string; icon?: string }) {
    return (
        <div className="text-center mb-4">
            <Head title={title} />
            <span className="rounded-circle bg-primary-transparent text-primary mb-3 d-inline-flex align-items-center justify-content-center" style={{ width: 56, height: 56, fontSize: 28 }}>
                <i className={icon} />
            </span>
            <h1 className="h4 fw-semibold mb-1">{title}</h1>
            {subtitle && <p className="text-muted mb-0">{subtitle}</p>}
        </div>
    );
}
