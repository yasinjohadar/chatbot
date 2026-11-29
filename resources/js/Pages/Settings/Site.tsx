import { useForm } from '@inertiajs/react';
import { useEffect, useState, type ReactNode } from 'react';
import PageHeader from '@/Components/ui/PageHeader';
import type { FormLike } from '@/Components/ui/Form';
import { cx } from '@/lib/format';

interface Section {
    id: string;
    label: string;
    icon: string;
    description: string | null;
    keys: string[];
}

interface Props {
    settings: Record<string, string>;
    sections: Section[];
    activeSection: string;
}

interface FieldDef {
    name: string;
    label: ReactNode;
    type: string;
    placeholder: string;
    ltr?: boolean;
    hint?: string;
}

/** Fields of each section (were the Blade partials admin/settings/site/partials/{contact,social}). */
const SECTION_FIELDS: Record<string, FieldDef[]> = {
    contact: [
        { name: 'site_email', label: 'البريد الإلكتروني', type: 'email', placeholder: 'info@example.com', ltr: true },
        { name: 'site_phone', label: 'رقم الهاتف', type: 'text', placeholder: '+963 XXX XXX XXX', ltr: true },
        { name: 'site_whatsapp', label: 'رقم الواتساب', type: 'text', placeholder: '963912345678', ltr: true, hint: 'يُستخدم لزر واتساب في الموقع (wa.me)' },
        { name: 'site_address', label: 'العنوان', type: 'text', placeholder: 'سوريا' },
        { name: 'site_working_hours', label: 'ساعات العمل', type: 'text', placeholder: 'السبت - الخميس: 9:00 ص - 6:00 م' },
    ],
    social: [
        { name: 'facebook_url', label: <><i className="ri-facebook-circle-line me-1 text-primary" /> فيسبوك</>, type: 'url', placeholder: 'https://facebook.com/...', ltr: true },
        { name: 'youtube_url', label: <><i className="ri-youtube-line me-1 text-danger" /> يوتيوب</>, type: 'url', placeholder: 'https://youtube.com/...', ltr: true },
        { name: 'instagram_url', label: <><i className="ri-instagram-line me-1 text-danger" /> انستغرام</>, type: 'url', placeholder: 'https://instagram.com/...', ltr: true },
        { name: 'linkedin_url', label: <><i className="ri-linkedin-box-line me-1 text-info" /> لينكد إن</>, type: 'url', placeholder: 'https://linkedin.com/...', ltr: true },
        { name: 'github_url', label: <><i className="ri-github-line me-1" /> جيت هاب</>, type: 'url', placeholder: 'https://github.com/...', ltr: true },
        { name: 'telegram_url', label: <><i className="ri-telegram-line me-1 text-info" /> تليجرام</>, type: 'url', placeholder: 'https://t.me/...', ltr: true },
    ],
};

const STORAGE_KEY = 'admin_site_settings_tab';

function SectionCard({ form, fields }: { form: FormLike; fields: FieldDef[] }) {
    return (
        <div className="card custom-card form-card mb-0">
            <div className="card-body">
                {fields.map((f, i) => {
                    const error = form.errors[f.name];
                    return (
                        <div key={f.name} className={i === fields.length - 1 ? 'mb-0' : 'mb-3'}>
                            <label className="form-label fw-semibold">{f.label}</label>
                            <input
                                type={f.type}
                                name={f.name}
                                className={cx('form-control form-input-enhanced', error && 'is-invalid')}
                                value={form.data[f.name] ?? ''}
                                onChange={(e) => form.setData(f.name, e.target.value)}
                                placeholder={f.placeholder}
                                dir={f.ltr ? 'ltr' : undefined}
                            />
                            {f.hint && <small className="text-muted fs-12">{f.hint}</small>}
                            {error && <div className="invalid-feedback">{error}</div>}
                        </div>
                    );
                })}
            </div>
        </div>
    );
}

export default function Site({ settings, sections, activeSection }: Props) {
    const form = useForm({ ...settings, _active_section: activeSection });
    const [active, setActive] = useState(activeSection);

    // Like admin-ui.js initSettingsTabs: jump to the first section that has a validation error.
    useEffect(() => {
        const errorKeys = Object.keys(form.errors);
        if (errorKeys.length === 0) return;
        const withError = sections.find((s) => s.keys.some((k) => errorKeys.includes(k)));
        if (withError) setActive(withError.id);
    }, [form.errors, sections]);

    const activate = (id: string) => {
        setActive(id);
        try {
            localStorage.setItem(STORAGE_KEY, id);
        } catch {
            /* ignore */
        }
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.transform((data) => ({ ...data, _active_section: active }));
        form.put(route('admin.settings.site.update'), { preserveScroll: true, preserveState: true });
    };

    return (
        <>
            <PageHeader
                title="إعدادات الموقع"
                subtitle="إدارة معلومات التواصل وروابط السوشيال ميديا المعروضة في الموقع"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'الإعدادات' }, { label: 'إعدادات الموقع' }]}
            />

            <div className="settings-layout row g-4" id="siteSettingsTabs">
                <div className="col-lg-3">
                    <div className="settings-nav-wrap">
                        <nav className="settings-nav" id="settingsNav" aria-label="أقسام إعدادات الموقع">
                            {sections.map((s) => (
                                <button
                                    key={s.id}
                                    type="button"
                                    className={cx('settings-nav__item', active === s.id && 'is-active')}
                                    id={`settings-nav-${s.id}`}
                                    data-section={s.id}
                                    aria-selected={active === s.id}
                                    onClick={() => activate(s.id)}
                                >
                                    <span className="settings-nav__icon">
                                        <i className={s.icon} />
                                    </span>
                                    <span className="settings-nav__label">{s.label}</span>
                                </button>
                            ))}
                        </nav>
                    </div>
                </div>

                <div className="col-lg-9">
                    <form onSubmit={submit} id="siteSettingsForm">
                        {sections.map((s) => (
                            <div key={s.id} className={cx('settings-panel', active === s.id && 'is-active')} data-section={s.id} role="tabpanel" aria-labelledby={`settings-nav-${s.id}`}>
                                <div className="settings-panel__header mb-3">
                                    <h5 className="settings-panel__title mb-1">
                                        <i className={`${s.icon} me-1 text-primary`} /> {s.label}
                                    </h5>
                                    {s.description && <p className="settings-panel__desc mb-0">{s.description}</p>}
                                </div>
                                <SectionCard form={form} fields={SECTION_FIELDS[s.id] ?? []} />
                            </div>
                        ))}

                        <div className="settings-actions">
                            <button type="submit" className="btn btn-primary px-4" disabled={form.processing}>
                                <i className="ri-save-line me-1" /> حفظ التغييرات
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </>
    );
}
