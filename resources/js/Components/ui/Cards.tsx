import type { ReactNode } from 'react';
import AppLink from './AppLink';
import { formatNumber } from '@/lib/format';

export type StatVariant = 'purple' | 'green' | 'cyan' | 'orange';

interface StatCardProps {
    variant?: StatVariant;
    icon: string;
    label: string;
    value: number | string;
    hint?: ReactNode;
    col?: string;
}

export function StatCard({ variant = 'purple', icon, label, value, hint, col = 'col-sm-6 col-xl-3' }: StatCardProps) {
    return (
        <div className={col}>
            <div className={`stat-card-gradient stat-card-gradient--${variant}`}>
                <div className="stat-card-gradient__icon">
                    <i className={icon} />
                </div>
                <div className="stat-card-gradient__body">
                    <div className="stat-card-gradient__label">{label}</div>
                    <div className="stat-card-gradient__value">{typeof value === 'number' ? formatNumber(value) : value}</div>
                    {hint && <div className="stat-card-gradient__hint">{hint}</div>}
                </div>
            </div>
        </div>
    );
}

/** Row of stat cards. */
export function StatGrid({ items }: { items: StatCardProps[] }) {
    return (
        <div className="row g-3 mb-4">
            {items.map((item) => (
                <StatCard key={item.label} {...item} />
            ))}
        </div>
    );
}

interface ShortcutCardProps {
    to: string;
    title: string;
    description: string;
    icon: string;
    iconColor?: string;
    badge?: ReactNode;
}

export function ShortcutCard({ to, title, description, icon, iconColor = 'primary', badge }: ShortcutCardProps) {
    return (
        <div className="col-lg-2 col-md-4 col-sm-6">
            <AppLink to={to} className="shortcut-card text-decoration-none">
                <div className={`shortcut-card__icon shortcut-card__icon--${iconColor}`}>
                    <i className={icon} />
                </div>
                <div className="shortcut-card__title">{title}</div>
                <div className="shortcut-card__desc">{description}</div>
                {badge && <span className="shortcut-card__badge">{badge}</span>}
            </AppLink>
        </div>
    );
}

/** `card custom-card form-card` with an icon title. */
export function FormCard({ title, icon, children, className = 'mb-4' }: { title?: string; icon?: string; children: ReactNode; className?: string }) {
    return (
        <div className={`card custom-card form-card ${className}`}>
            {title && (
                <div className="card-header">
                    <h6 className="mb-0 fw-semibold fs-15">
                        {icon && <i className={`${icon} me-1 text-primary`} />} {title}
                    </h6>
                </div>
            )}
            <div className="card-body">{children}</div>
        </div>
    );
}

export function EmptyState({ icon, title, text, action }: { icon: string; title: string; text?: string; action?: ReactNode }) {
    return (
        <div className="empty-state">
            <div className="empty-state-icon">
                <i className={icon} />
            </div>
            <h5 className="fw-bold mb-2">{title}</h5>
            {text && <p className="text-muted mb-3">{text}</p>}
            {action}
        </div>
    );
}
