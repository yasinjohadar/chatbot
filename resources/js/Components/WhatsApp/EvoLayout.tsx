import { Head, usePage } from '@inertiajs/react';
import { useEffect, useState, type ReactNode } from 'react';
import AppLink from '@/Components/ui/AppLink';
import { cx } from '@/lib/format';

/** Styles that the Blade evolution-api layout pushed into the page head. */
const EVO_CSS = `
.evo-flash-alert { border-right: 4px solid currentColor; animation: evoFlashIn .35s ease; }
@keyframes evoFlashIn { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: translateY(0); } }
.evo-nav-pills .nav-link.active { box-shadow: 0 .25rem .5rem rgba(25,135,84,.25); }
.evo-stat-card { transition: transform .2s ease, box-shadow .2s ease; }
.evo-stat-card:hover { transform: translateY(-2px); box-shadow: 0 .5rem 1rem rgba(0,0,0,.08)!important; }
.evo-inline-result { border-right: 4px solid; animation: evoFlashIn .3s ease; }
`;

const TABS = [
    { route: 'admin.evolution-api.settings.index', pattern: 'admin.evolution-api.settings.*', label: 'الإعدادات', icon: 'ri-settings-3-line' },
    { route: 'admin.evolution-api.instances.index', pattern: 'admin.evolution-api.instances.*', label: 'Instances', icon: 'ri-smartphone-line' },
    { route: 'admin.evolution-api.send.text', pattern: 'admin.evolution-api.send.*', label: 'إرسال', icon: 'ri-send-plane-line' },
    { route: 'admin.evolution-api.messages.index', pattern: 'admin.evolution-api.messages.*', label: 'سجل الرسائل', icon: 'ri-mail-line' },
    { route: 'admin.evolution-api.webhook.index', pattern: 'admin.evolution-api.webhook.*', label: 'Webhook', icon: 'ri-webhook-line' },
];

interface Props {
    pageTitle: string;
    title: string;
    subtitle?: string;
    breadcrumb?: string;
    headerActions?: ReactNode;
    children: ReactNode;
}

type Tone = 'success' | 'danger' | 'warning' | 'info';
const FLASH: { key: 'success' | 'error' | 'warning' | 'info'; tone: Tone; icon: string; title: string }[] = [
    { key: 'success', tone: 'success', icon: 'ri-checkbox-circle-line', title: 'تم بنجاح' },
    { key: 'error', tone: 'danger', icon: 'ri-wifi-off-line', title: 'حدث خطأ' },
    { key: 'warning', tone: 'warning', icon: 'ri-alert-line', title: 'تنبيه' },
    { key: 'info', tone: 'info', icon: 'ri-information-line', title: 'معلومة' },
];

function EvoAlert({ tone, icon, title, onClose, children }: { tone: Tone; icon: string; title: string; onClose: () => void; children: ReactNode }) {
    return (
        <div className={`alert alert-${tone} alert-dismissible fade show shadow-sm border-0 evo-flash-alert`} role="alert">
            <div className="d-flex align-items-start gap-2">
                <span className={`avatar avatar-sm bg-${tone}-transparent rounded-circle flex-shrink-0`}>
                    <i className={`${icon} fs-18 text-${tone}`} />
                </span>
                <div className="flex-grow-1">
                    <strong className="d-block mb-1">{title}</strong>
                    {children}
                </div>
                <button type="button" className="btn-close" aria-label="Close" onClick={onClose} />
            </div>
        </div>
    );
}

/** Port of evolution-api/partials/flash.blade.php (the admin layout skips its own alerts on Evolution pages). */
function EvoFlash() {
    const { flash, errors } = usePage().props;
    const [hidden, setHidden] = useState<string[]>([]);
    useEffect(() => setHidden([]), [flash, errors]);
    const errorList = Object.values(errors);

    return (
        <div id="evo-flash-area" className="evo-flash-area mb-3">
            {FLASH.filter((f) => flash[f.key] && !hidden.includes(f.key)).map((f) => (
                <EvoAlert key={f.key} tone={f.tone} icon={f.icon} title={f.title} onClose={() => setHidden([...hidden, f.key])}>
                    <span>{flash[f.key]}</span>
                    {f.key === 'error' && (
                        <span className="text-muted small d-block mt-2">
                            راجع{' '}
                            <AppLink to="admin.evolution-api.settings.index" className="alert-link">
                                إعدادات الاتصال
                            </AppLink>{' '}
                            ثم حاول مرة أخرى.
                        </span>
                    )}
                </EvoAlert>
            ))}
            {errorList.length > 0 && !hidden.includes('errors') && (
                <EvoAlert tone="danger" icon="ri-close-circle-line" title="يرجى تصحيح الأخطاء التالية" onClose={() => setHidden([...hidden, 'errors'])}>
                    <ul className="mb-0 ps-3">
                        {errorList.map((e) => (
                            <li key={e}>{e}</li>
                        ))}
                    </ul>
                </EvoAlert>
            )}
        </div>
    );
}

/** Port of admin/pages/evolution-api/layout.blade.php (flash area + hero header + tab nav). */
export default function EvoLayout({ pageTitle, title, subtitle = 'ربط المنصة مع Evolution API للواتساب', breadcrumb, headerActions, children }: Props) {

    return (
        <>
            <Head title={pageTitle} />
            <style>{EVO_CSS}</style>

            <EvoFlash />

            <div className="my-4 page-header-breadcrumb">
                <nav>
                    <ol className="breadcrumb mb-0">
                        <li className="breadcrumb-item">
                            <AppLink to="admin.dashboard">لوحة التحكم</AppLink>
                        </li>
                        <li className="breadcrumb-item">
                            <AppLink to="admin.evolution-api.settings.index">Evolution API</AppLink>
                        </li>
                        {breadcrumb && <li className="breadcrumb-item active">{breadcrumb}</li>}
                    </ol>
                </nav>
            </div>

            <div className="group-show-hero dashboard-fade-in mb-4">
                <div className="row align-items-start g-3">
                    <div className="col-lg-8">
                        <span className="group-show-hero__eyebrow">
                            <i className="ri-whatsapp-line me-1" />
                            Evolution API
                        </span>
                        <h2 className="group-show-hero__title mb-2">{title}</h2>
                        <p className="group-show-hero__desc mb-0">{subtitle}</p>
                    </div>
                    {headerActions && (
                        <div className="col-lg-4">
                            <div className="group-show-actions group-show-actions--single">{headerActions}</div>
                        </div>
                    )}
                </div>
            </div>

            <div className="card custom-card border-0 shadow-sm mb-4">
                <div className="card-body py-3 px-3">
                    <ul className="nav nav-pills nav-fill flex-wrap gap-1 evo-nav-pills" role="tablist">
                        {TABS.map((tab) => {
                            const active = route().current(tab.pattern);
                            return (
                                <li key={tab.route} className="nav-item" role="presentation">
                                    <AppLink to={tab.route} className={cx('nav-link rounded-pill px-3 py-2', active ? 'active bg-success' : 'text-muted')}>
                                        <i className={`${tab.icon} me-1`} />
                                        {tab.label}
                                    </AppLink>
                                </li>
                            );
                        })}
                    </ul>
                </div>
            </div>

            <div className="dashboard-fade-in">{children}</div>
        </>
    );
}
