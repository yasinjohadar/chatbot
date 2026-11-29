import type { CSSProperties } from 'react';
import AppLink from '@/Components/ui/AppLink';
import { HttpError } from '@/lib/http';
import { cx } from '@/lib/format';

export interface EvoStat {
    variant: 'green' | 'orange' | 'cyan';
    icon: string;
    label: string;
    value: string | number;
    sub: string;
}

/** Row of `admin-stats-card` tiles used on the Evolution pages. */
export function EvoStatCards({ cards, truncate = false }: { cards: EvoStat[]; truncate?: boolean }) {
    return (
        <div className="row g-3 mb-4">
            {cards.map((card, index) => (
                <div key={card.label} className="col-xl-4 col-md-6 dashboard-stagger-item" style={{ '--stagger-delay': `${index * 70}ms` } as CSSProperties}>
                    <div className={`card admin-stats-card admin-stats-card--${card.variant}`}>
                        <div className="card-body d-flex align-items-center gap-3">
                            <div className="admin-stats-card__icon-wrap">
                                <i className={`${card.icon} admin-stats-card__icon`} />
                            </div>
                            <div className="admin-stats-card__content flex-fill min-w-0">
                                <p className="admin-stats-card__label mb-1">{card.label}</p>
                                <h3 className={cx('admin-stats-card__value mb-1 fs-5', truncate && 'text-truncate')}>{card.value}</h3>
                                <p className="admin-stats-card__sub mb-0">{card.sub}</p>
                            </div>
                        </div>
                    </div>
                </div>
            ))}
        </div>
    );
}

export type InlineAlertType = 'success' | 'danger' | 'warning' | 'info';
export interface InlineAlertState {
    message: string;
    type: InlineAlertType;
}

/** React version of window.evoShowInlineAlert(). */
export function InlineAlert({ alert, className }: { alert: InlineAlertState | null; className?: string }) {
    if (!alert) {
        return <div className={cx('d-none', className)} />;
    }
    const icon = alert.type === 'success' ? 'checkbox-circle' : alert.type === 'danger' ? 'error-warning' : 'information';

    return (
        <div className={cx(`alert evo-inline-result alert-${alert.type} shadow-sm border-0`, className)}>
            <div className="d-flex align-items-center gap-2">
                <i className={`ri-${icon}-line fs-18`} />
                <span>{alert.message}</span>
            </div>
        </div>
    );
}

/** Result of a "test connection" JSON call, mapped exactly like the old inline script. */
export function testResultAlert(result: { success?: boolean; message?: string }): InlineAlertState {
    return { message: result.message || 'تم', type: result.success ? 'success' : 'danger' };
}

export function testErrorAlert(e: unknown): InlineAlertState {
    if (e instanceof HttpError) {
        const data = (e.data ?? {}) as { message?: string; success?: boolean; errors?: Record<string, string[]> };
        if (data.message) {
            return testResultAlert(data);
        }
        const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
        return { message: firstError || 'خطأ ' + e.status, type: 'danger' };
    }
    return { message: 'خطأ: ' + (e instanceof Error ? e.message : String(e)), type: 'danger' };
}

const ADVANCED = ['buttons', 'list', 'poll', 'location', 'contact', 'sticker', 'status'];

/** Port of partials/send-nav.blade.php. */
export function SendNav({ current, instanceName }: { current: string; instanceName?: string }) {
    const tabs = [
        { key: 'text', route: 'admin.evolution-api.send.text', label: 'نص', icon: 'ri-chat-1-line' },
        { key: 'media', route: 'admin.evolution-api.send.media', label: 'وسائط', icon: 'ri-image-line' },
    ];

    return (
        <div className="card custom-card border-0 shadow-sm mb-4">
            <div className="card-body py-3">
                <div className="d-flex flex-wrap gap-2">
                    {tabs.map((t) => (
                        <AppLink key={t.key} to={t.route} className={`btn btn-sm ${current === t.key ? 'btn-success' : 'btn-outline-secondary'}`}>
                            <i className={`${t.icon} me-1`} />
                            {t.label}
                        </AppLink>
                    ))}
                    <span className="align-self-center text-muted small mx-1">|</span>
                    {ADVANCED.map((t) => (
                        <AppLink key={t} to="admin.evolution-api.send.advanced" params={t} className={`btn btn-sm ${current === t ? 'btn-success' : 'btn-outline-secondary'}`}>
                            {t}
                        </AppLink>
                    ))}
                </div>
                {instanceName && (
                    <p className="text-muted small mb-0 mt-2">
                        <i className="ri-smartphone-line" /> Instance: <strong>{instanceName}</strong>
                    </p>
                )}
            </div>
        </div>
    );
}

/** Inline validation error under a field (the Blade evo pages listed them in the flash area). */
export function FieldError({ message }: { message?: string }) {
    return message ? <div className="text-danger small mt-1">{message}</div> : null;
}

/** WhatsApp message status → [badge-soft colour, Arabic label]. */
export const MESSAGE_STATUS: Record<string, [string, string]> = {
    sent: ['success', 'مرسل'],
    delivered: ['info', 'مستلم'],
    read: ['primary', 'مقروء'],
    failed: ['danger', 'فشل'],
    queued: ['warning', 'في الانتظار'],
};

export function MessageStatusBadge({ status }: { status: string }) {
    const [color, label] = MESSAGE_STATUS[status] ?? MESSAGE_STATUS.queued;
    return <span className={`badge-soft badge-soft-${color}`}>{label}</span>;
}

export function DirectionBadge({ direction }: { direction: string }) {
    return direction === 'inbound' ? <span className="badge-soft badge-soft-info">واردة</span> : <span className="badge-soft badge-soft-primary">صادرة</span>;
}
