import { useForm } from '@inertiajs/react';
import Accordion from 'react-bootstrap/Accordion';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { cx } from '@/lib/format';

interface ProviderRow {
    slug: string;
    has_key: boolean;
    has_url: boolean;
    url: string;
}

interface Props {
    settings: {
        default: string;
        default_for_images: string;
        default_for_embeddings: string;
        default_for_audio: string;
        request_timeout: number;
        models: Record<string, string>;
    };
    providers: ProviderRow[];
    providerLabels: Record<string, string>;
    capabilityLabels: Record<string, string>;
    panelExists: boolean;
    panelPath: string;
}

const DEFAULT_FIELDS = [
    ['default', 'النص والمحادثة'],
    ['default_for_images', 'الصور'],
    ['default_for_embeddings', 'التضمينات'],
    ['default_for_audio', 'الصوت'],
] as const;

type ProviderInput = { key: string; url?: string };

export default function Settings({ settings, providers, providerLabels, capabilityLabels, panelExists, panelPath }: Props) {
    const form = useForm({
        default: settings.default,
        default_for_images: settings.default_for_images,
        default_for_embeddings: settings.default_for_embeddings,
        default_for_audio: settings.default_for_audio,
        request_timeout: String(settings.request_timeout),
        models: { ...settings.models } as Record<string, string>,
        providers: Object.fromEntries(providers.map((p) => [p.slug, p.has_url ? { key: '', url: p.url } : { key: '' }])) as Record<string, ProviderInput>,
    });
    const errors = form.errors as Record<string, string | undefined>;

    const setProvider = (slug: string, field: keyof ProviderInput, value: string) =>
        form.setData('providers', { ...form.data.providers, [slug]: { ...form.data.providers[slug], [field]: value } });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.put(route('admin.ai.settings.update'), {
            preserveScroll: true,
            // Clear typed API keys after a successful save (the page re-renders with "مفتاح محفوظ").
            onSuccess: () => form.setData('providers', Object.fromEntries(Object.entries(form.data.providers).map(([slug, p]) => [slug, { ...p, key: '' }]))),
        });
    };

    const feedback = (name: string) => errors[name] && <div className="invalid-feedback d-block">{errors[name]}</div>;

    return (
        <>
            <PageHeader
                title="إعدادات الذكاء الاصطناعي"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'الذكاء الاصطناعي' }, { label: 'الإعدادات' }]}
                subtitle={
                    <>
                        تُحفظ الإعدادات في <code>storage/app/ai-panel.php</code> (وليس في ملف <code>.env</code>)
                    </>
                }
                actions={
                    <AppLink to="admin.ai.models.index" className="btn btn-link text-primary fw-bold text-decoration-none p-0">
                        <i className="ri-cpu-line me-1 fs-18" /> إدارة الموديلات
                    </AppLink>
                }
            />

            {!panelExists && (
                <div className="alert alert-info mb-4">
                    <i className="ri-information-line me-1" />
                    سيتم إنشاء ملف <code>storage/app/ai-panel.php</code> عند أول حفظ.
                </div>
            )}

            <form onSubmit={submit}>
                <div className="row g-4">
                    <div className="col-xl-8">
                        <div className="card custom-card form-card mb-4">
                            <div className="card-header">
                                <h6 className="mb-0 fw-semibold fs-15">
                                    <i className="ri-cloud-line me-1 text-primary" /> المزودون الافتراضيون
                                </h6>
                            </div>
                            <div className="card-body">
                                <div className="row g-3">
                                    {DEFAULT_FIELDS.map(([field, label]) => (
                                        <div className="col-md-6" key={field}>
                                            <label className="form-label fw-semibold">{label}</label>
                                            <select
                                                name={field}
                                                className={cx('form-select form-input-enhanced', errors[field] && 'is-invalid')}
                                                required
                                                value={form.data[field]}
                                                onChange={(e) => form.setData(field, e.target.value)}
                                            >
                                                {providers.map((p) => (
                                                    <option key={p.slug} value={p.slug}>
                                                        {providerLabels[p.slug] ?? p.slug}
                                                    </option>
                                                ))}
                                            </select>
                                            {feedback(field)}
                                        </div>
                                    ))}

                                    <div className="col-md-6">
                                        <label className="form-label fw-semibold">مهلة الطلب (ثانية)</label>
                                        <input
                                            type="number"
                                            name="request_timeout"
                                            className={cx('form-control form-input-enhanced', errors.request_timeout && 'is-invalid')}
                                            min={30}
                                            max={600}
                                            value={form.data.request_timeout}
                                            onChange={(e) => form.setData('request_timeout', e.target.value)}
                                            required
                                        />
                                        {feedback('request_timeout')}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div className="card custom-card form-card mb-4">
                            <div className="card-header">
                                <h6 className="mb-0 fw-semibold fs-15">
                                    <i className="ri-cpu-line me-1 text-primary" /> موديلات افتراضية (سريعة)
                                </h6>
                                <p className="text-muted fs-12 mb-0 mt-1">
                                    للتحكم الدقيق استخدم <AppLink to="admin.ai.models.index">سجل الموديلات</AppLink>
                                </p>
                            </div>
                            <div className="card-body">
                                <div className="row g-3">
                                    {Object.entries(capabilityLabels).map(([key, label]) => (
                                        <div className="col-md-6" key={key}>
                                            <label className="form-label fw-semibold">{label}</label>
                                            <input
                                                type="text"
                                                name={`models[${key}]`}
                                                className={cx('form-control form-input-enhanced', errors[`models.${key}`] && 'is-invalid')}
                                                value={form.data.models[key] ?? ''}
                                                onChange={(e) => form.setData('models', { ...form.data.models, [key]: e.target.value })}
                                                required
                                            />
                                            {feedback(`models.${key}`)}
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </div>

                        <div className="card custom-card form-card mb-4">
                            <div className="card-header">
                                <h6 className="mb-0 fw-semibold fs-15">
                                    <i className="ri-key-2-line me-1 text-primary" /> مفاتيح API للمزودين
                                </h6>
                            </div>
                            <div className="card-body">
                                <p className="text-muted fs-13 mb-3">اترك الحقل فارغاً للإبقاء على المفتاح المحفوظ. المفاتيح تُخزَّن مشفّرة في ملف الإعدادات.</p>
                                <Accordion id="providersAccordion">
                                    {providers.map((p) => (
                                        <Accordion.Item eventKey={p.slug} key={p.slug}>
                                            <Accordion.Header>
                                                {providerLabels[p.slug] ?? p.slug}
                                                {p.has_key && <span className="badge-soft badge-soft-success ms-2">مفتاح محفوظ</span>}
                                            </Accordion.Header>
                                            <Accordion.Body>
                                                <div className="mb-3">
                                                    <label className="form-label fw-semibold">مفتاح API</label>
                                                    <input
                                                        type="password"
                                                        name={`providers[${p.slug}][key]`}
                                                        className={cx('form-control form-input-enhanced', errors[`providers.${p.slug}.key`] && 'is-invalid')}
                                                        autoComplete="new-password"
                                                        placeholder={p.has_key ? '•••••••• (محفوظ — اتركه فارغاً للإبقاء)' : 'أدخل المفتاح'}
                                                        value={form.data.providers[p.slug]?.key ?? ''}
                                                        onChange={(e) => setProvider(p.slug, 'key', e.target.value)}
                                                    />
                                                    {feedback(`providers.${p.slug}.key`)}
                                                </div>
                                                {p.has_url && (
                                                    <div className="mb-0">
                                                        <label className="form-label fw-semibold">عنوان API (اختياري)</label>
                                                        <input
                                                            type="text"
                                                            name={`providers[${p.slug}][url]`}
                                                            className={cx('form-control form-input-enhanced', errors[`providers.${p.slug}.url`] && 'is-invalid')}
                                                            value={form.data.providers[p.slug]?.url ?? ''}
                                                            onChange={(e) => setProvider(p.slug, 'url', e.target.value)}
                                                        />
                                                        {feedback(`providers.${p.slug}.url`)}
                                                    </div>
                                                )}
                                            </Accordion.Body>
                                        </Accordion.Item>
                                    ))}
                                </Accordion>
                            </div>
                        </div>

                        <button type="submit" className="btn btn-primary btn-lg px-4" disabled={form.processing}>
                            <i className="ri-save-line me-1" /> حفظ الإعدادات
                        </button>
                    </div>

                    <div className="col-xl-4">
                        <div className="card custom-card form-card border-info">
                            <div className="card-body">
                                <h6 className="mb-3 fw-bold">
                                    <i className="ri-file-code-line me-1 text-info" /> ملف الإعدادات
                                </h6>
                                <p className="fs-13 text-muted mb-2">المسار:</p>
                                <code className="d-block mb-3 small">{panelPath}</code>
                                <ul className="fs-13 text-muted mb-0 ps-3">
                                    <li className="mb-2">
                                        لا حاجة لتعديل <code>.env</code> لمفاتيح AI
                                    </li>
                                    <li className="mb-2">أضف الموديلات من صفحة «إدارة الموديلات»</li>
                                    <li>يمكن استيراد موديلات جاهزة من الكتالوج</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </>
    );
}
