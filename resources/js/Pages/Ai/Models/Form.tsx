import { useForm } from '@inertiajs/react';
import { useRef, useState } from 'react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import TestConnectionModal, { useAiConnectionTest } from '@/Components/Ai/TestConnectionModal';
import { cx } from '@/lib/format';

interface CatalogItem {
    name: string;
    model_key: string;
    capabilities?: string[];
    prices?: Partial<Record<PriceField, number>>;
}

type PriceField = 'price_input' | 'price_output' | 'price_cache_read' | 'price_cache_write';

const PRICE_FIELDS: { key: PriceField; label: string }[] = [
    { key: 'price_input', label: 'المدخلات' },
    { key: 'price_output', label: 'المخرجات' },
    { key: 'price_cache_read', label: 'قراءة الكاش' },
    { key: 'price_cache_write', label: 'كتابة الكاش' },
];

interface Entry {
    id: string;
    name: string;
    provider: string;
    model_key: string;
    capabilities: string[];
    is_default: string[];
    is_active: boolean;
    price_input?: number | null;
    price_output?: number | null;
    price_cache_read?: number | null;
    price_cache_write?: number | null;
}

interface Props {
    mode: 'catalog' | 'custom' | 'edit';
    entry?: Entry;
    supportedProviders: string[];
    providerLabels: Record<string, string>;
    capabilityLabels: Record<string, string>;
    catalog: Record<string, CatalogItem[]>;
    providerHasKey: Record<string, boolean>;
}

/** Create (catalog / custom) and edit share this page — port of admin/ai/models/{create,edit,_form,_scripts}. */
export default function Form({ mode, entry, supportedProviders, providerLabels, capabilityLabels, catalog, providerHasKey }: Props) {
    const isEdit = mode === 'edit';
    const isCustomOnly = mode === 'custom';
    const isCatalogPage = mode === 'catalog';

    const form = useForm({
        add_mode: isCustomOnly ? 'custom' : 'catalog',
        name: entry?.name ?? '',
        provider: entry?.provider ?? 'openai',
        provider_api_key: '',
        model_key: entry?.model_key ?? '',
        is_active: entry?.is_active ?? true,
        capabilities: entry?.capabilities ?? ([] as string[]),
        is_default: entry?.is_default ?? ([] as string[]),
        price_input: entry?.price_input != null ? String(entry.price_input) : '',
        price_output: entry?.price_output != null ? String(entry.price_output) : '',
        price_cache_read: entry?.price_cache_read != null ? String(entry.price_cache_read) : '',
        price_cache_write: entry?.price_cache_write != null ? String(entry.price_cache_write) : '',
    });
    const connection = useAiConnectionTest();

    // Catalog page: the API id is filled from the catalog and locked until "manual edit" is ticked.
    const [override, setOverride] = useState(false);
    const nameAutoFilled = useRef(false);
    const locked = isCatalogPage && !override;

    const items = catalog[form.data.provider] ?? [];
    const selectedCatalogKey = items.some((i) => i.model_key === form.data.model_key) ? form.data.model_key : '';

    const applyCatalogSelection = (modelKey: string) => {
        const item = items.find((i) => i.model_key === modelKey);
        if (!item) return;

        const autoName = !form.data.name || nameAutoFilled.current;
        if (autoName) nameAutoFilled.current = true;

        form.setData((data) => ({
            ...data,
            model_key: item.model_key,
            name: autoName ? item.name : data.name,
            capabilities: Object.keys(capabilityLabels).filter((cap) => (item.capabilities ?? []).includes(cap)),
            ...Object.fromEntries(PRICE_FIELDS.map(({ key }) => [key, item.prices?.[key] != null ? String(item.prices[key]) : ''])),
        }));
    };

    const toggle = (field: 'capabilities' | 'is_default', key: string) =>
        form.setData(field, form.data[field].includes(key) ? form.data[field].filter((k) => k !== key) : [...form.data[field], key]);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (isEdit && entry) {
            form.transform(({ add_mode: _ignored, ...data }) => data);
            form.put(route('admin.ai.models.update', entry.id));
        } else {
            form.post(route('admin.ai.models.store'));
        }
    };

    const testFromForm = () =>
        connection.test({
            provider: form.data.provider,
            modelKey: form.data.model_key,
            modelName: form.data.name,
            providerKey: form.data.provider_api_key || null,
        });

    const hasKey = !!providerHasKey[form.data.provider];
    const errorList = Object.values(form.errors).filter(Boolean);

    const title = isEdit ? `تعديل: ${entry?.name ?? ''}` : isCustomOnly ? 'إضافة موديل مخصص' : 'إضافة موديل من الكتالوج';
    const pageTitle = isEdit ? 'تعديل موديل AI' : isCustomOnly ? 'إضافة موديل مخصص' : 'إضافة موديل AI';

    let modelKeyHelp: string;
    if (isCustomOnly) {
        modelKeyHelp = 'أدخل المعرّف بالضبط كما في لوحة المزود (مثال: anthropic/claude-3.5-sonnet على OpenRouter).';
    } else if (isCatalogPage) {
        modelKeyHelp = locked ? 'يُملأ تلقائياً من الكتالوج. فعّل «تعديل يدوي» لتغييره.' : 'أدخل أو عدّل معرّف API يدوياً.';
    } else {
        modelKeyHelp = 'المعرّف الذي يرسل للـ API — يُملأ من الكتالوج أو أدخله يدوياً.';
    }

    return (
        <>
            <PageHeader
                title={title}
                pageTitle={pageTitle}
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'الذكاء الاصطناعي', to: 'admin.ai.models.index' }, { label: isEdit ? 'تعديل' : 'إضافة' }]}
                subtitle={
                    isEdit ? (
                        'تحديث إعدادات الموديل وقدراته'
                    ) : isCustomOnly ? (
                        'أدخل اسم الموديل ومعرّف API يدوياً كما في لوحة المزود'
                    ) : (
                        <>
                            اختر من الكتالوج أو{' '}
                            <AppLink to="admin.ai.models.create" params={{ mode: 'custom' }}>
                                أضف موديلاً مخصصاً
                            </AppLink>
                        </>
                    )
                }
                actions={
                    <AppLink to="admin.ai.models.index" className="btn btn-light border btn-wave">
                        <i className="ri-arrow-right-line me-1" /> رجوع
                    </AppLink>
                }
            />

            <div className="row g-4">
                <div className="col-lg-8">
                    <div className="card custom-card form-card">
                        <div className="card-header">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-cpu-line me-1 text-primary" /> بيانات الموديل
                            </h6>
                        </div>
                        <div className="card-body">
                            <form onSubmit={submit} id="ai-model-form">
                                {errorList.length > 0 && (
                                    <div className="alert alert-danger">
                                        <ul className="mb-0 ps-3">
                                            {errorList.map((error, i) => (
                                                <li key={i}>{error}</li>
                                            ))}
                                        </ul>
                                    </div>
                                )}

                                {isCustomOnly && (
                                    <div className="alert alert-warning mb-4">
                                        <i className="ri-sparkling-line me-1" />
                                        <strong>موديل مخصص:</strong> أدخل <strong>اسم الموديل</strong> و<strong>معرّف API</strong> كما يظهر في وثائق المزود (OpenRouter، Ollama، Azure، إلخ).
                                        <AppLink to="admin.ai.models.create" params={{ mode: 'catalog' }} className="alert-link d-block mt-2">
                                            أو اختر من الكتالوج الجاهز
                                        </AppLink>
                                    </div>
                                )}

                                {isCatalogPage && (
                                    <>
                                        <ul className="nav nav-tabs mb-4" id="modelAddTabs" role="tablist">
                                            <li className="nav-item" role="presentation">
                                                <button type="button" className={cx('nav-link', form.data.add_mode === 'catalog' && 'active')} id="tab-catalog" data-add-mode="catalog" role="tab">
                                                    <i className="ri-list-check me-1" /> من الكتالوج
                                                </button>
                                            </li>
                                            <li className="nav-item" role="presentation">
                                                <AppLink to="admin.ai.models.create" params={{ mode: 'custom' }} className="nav-link">
                                                    <i className="ri-edit-box-line me-1" /> موديل مخصص
                                                </AppLink>
                                            </li>
                                        </ul>

                                        <div id="catalog-mode-hint" className="alert alert-info mb-4">
                                            <i className="ri-information-line me-1" />
                                            اختر المزود ثم الموديل من القائمة. يمكنك تعديل <strong>اسم الموديل</strong> قبل الحفظ.
                                            <AppLink to="admin.ai.models.create" params={{ mode: 'custom' }} className="alert-link ms-1">
                                                الموديل غير موجود؟ أضفه يدوياً
                                            </AppLink>
                                        </div>
                                    </>
                                )}

                                <div className="row g-3">
                                    <div className="col-12">
                                        <label htmlFor="model-name" className="form-label fw-semibold">
                                            اسم الموديل <span className="text-danger">*</span>
                                        </label>
                                        <input
                                            type="text"
                                            name="name"
                                            id="model-name"
                                            className="form-control form-control-lg"
                                            required
                                            value={form.data.name}
                                            onChange={(e) => {
                                                if (e.target.value.trim() !== '') nameAutoFilled.current = false;
                                                form.setData('name', e.target.value);
                                            }}
                                            placeholder="مثال: Claude للمقالات، أو GPT-4o Mini للشات"
                                        />
                                        <div className="form-text">اسم وصفي يظهر في لوحة التحكم — يمكن أن يختلف عن معرّف API.</div>
                                    </div>

                                    <div className="col-md-6">
                                        <label htmlFor="ai-model-provider" className="form-label fw-semibold">
                                            المزود <span className="text-danger">*</span>
                                        </label>
                                        <select name="provider" id="ai-model-provider" className="form-select" required value={form.data.provider} onChange={(e) => form.setData('provider', e.target.value)}>
                                            {supportedProviders.map((slug) => (
                                                <option key={slug} value={slug}>
                                                    {providerLabels[slug] ?? slug}
                                                </option>
                                            ))}
                                        </select>
                                    </div>

                                    <div className="col-12">
                                        <div className="border rounded p-3 bg-light" id="provider-api-key-box">
                                            <div className="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                                <label htmlFor="provider-api-key" className="form-label fw-semibold mb-0">
                                                    مفتاح API — <span id="provider-api-key-provider-name">{providerLabels[form.data.provider] ?? form.data.provider}</span>
                                                </label>
                                                <span id="provider-key-status-badge" className={hasKey ? 'badge bg-success-transparent text-success' : 'badge bg-warning-transparent text-warning'}>
                                                    {hasKey ? 'مفتاح محفوظ' : 'لا يوجد مفتاح'}
                                                </span>
                                            </div>
                                            <input
                                                type="password"
                                                name="provider_api_key"
                                                id="provider-api-key"
                                                className="form-control"
                                                autoComplete="new-password"
                                                placeholder="sk-... أو مفتاح المزود"
                                                value={form.data.provider_api_key}
                                                onChange={(e) => form.setData('provider_api_key', e.target.value)}
                                            />
                                            <div className="form-text mt-2">
                                                مطلوب لـ «فحص الاتصال» والاستخدام الفعلي. اتركه فارغاً إذا كان المفتاح محفوظاً مسبقاً في{' '}
                                                <AppLink to="admin.ai.settings.index">إعدادات الذكاء الاصطناعي</AppLink>. يُحفظ مشفّراً عند حفظ الموديل.
                                            </div>
                                        </div>
                                    </div>

                                    {(isCatalogPage || isEdit) && (
                                        <div className="col-md-6" id="catalog-picker-wrap">
                                            <label htmlFor="catalog-quick-add" className="form-label fw-semibold">
                                                اختيار من الكتالوج
                                            </label>
                                            <select id="catalog-quick-add" className="form-select" value={selectedCatalogKey} onChange={(e) => applyCatalogSelection(e.target.value)}>
                                                <option value="">— اختر موديلاً جاهزاً —</option>
                                                {items.length === 0 ? (
                                                    <option value="" disabled>
                                                        لا توجد موديلات جاهزة — استخدم صفحة موديل مخصص
                                                    </option>
                                                ) : (
                                                    items.map((item) => (
                                                        <option key={item.model_key} value={item.model_key}>
                                                            {item.name} ({item.model_key})
                                                        </option>
                                                    ))
                                                )}
                                            </select>
                                            <div className="form-text">قائمة موديلات شائعة للمزود المحدد.</div>
                                        </div>
                                    )}

                                    <div className="col-md-6" id="model-key-wrap">
                                        <label htmlFor="ai-model-key" className="form-label fw-semibold">
                                            معرّف الموديل عند المزود (Model ID) <span className="text-danger">*</span>
                                        </label>
                                        <input
                                            type="text"
                                            name="model_key"
                                            id="ai-model-key"
                                            className={cx('form-control', locked && 'bg-light')}
                                            required
                                            readOnly={locked}
                                            value={form.data.model_key}
                                            onChange={(e) => form.setData('model_key', e.target.value)}
                                            placeholder="مثال: gpt-4o-mini أو meta-llama/llama-3-70b-instruct"
                                            autoFocus={isCustomOnly}
                                        />
                                        <div className="form-text" id="model-key-help">
                                            {modelKeyHelp}
                                        </div>
                                    </div>

                                    {isCatalogPage && (
                                        <div className="col-md-6" id="override-model-key-wrap">
                                            <div className="form-check mt-4">
                                                <input
                                                    className="form-check-input"
                                                    type="checkbox"
                                                    id="override-model-key"
                                                    checked={override}
                                                    onChange={(e) => {
                                                        setOverride(e.target.checked);
                                                        if (e.target.checked) setTimeout(() => document.getElementById('ai-model-key')?.focus());
                                                    }}
                                                />
                                                <label className="form-check-label" htmlFor="override-model-key">
                                                    تعديل معرّف API يدوياً (بعد الاختيار من الكتالوج)
                                                </label>
                                            </div>
                                        </div>
                                    )}

                                    <div className="col-md-6">
                                        <label className="form-label">الحالة</label>
                                        <div className="form-check form-switch mt-2">
                                            <input className="form-check-input" type="checkbox" name="is_active" id="is_active" checked={form.data.is_active} onChange={(e) => form.setData('is_active', e.target.checked)} />
                                            <label className="form-check-label" htmlFor="is_active">
                                                مفعّل
                                            </label>
                                        </div>
                                    </div>

                                    <div className="col-12">
                                        <label className="form-label d-block fw-semibold">السعر (دولار لكل مليون توكن، اختياري)</label>
                                        <p className="text-muted fs-12 mb-2">يُستخدم لتقدير تكلفة ردود البوت في صفحة الإحصائيات. اتركه فارغاً إن لم تعرفه.</p>
                                        <div className="row">
                                            {PRICE_FIELDS.map(({ key, label }) => (
                                                <div className="col-md-3 col-6 mb-2" key={key}>
                                                    <label htmlFor={key} className="form-label fs-12 mb-1">
                                                        {label}
                                                    </label>
                                                    <input
                                                        type="number"
                                                        step="any"
                                                        min={0}
                                                        dir="ltr"
                                                        className="form-control"
                                                        id={key}
                                                        value={form.data[key]}
                                                        onChange={(e) => form.setData(key, e.target.value)}
                                                    />
                                                    {form.errors[key] && <div className="text-danger small mt-1">{form.errors[key]}</div>}
                                                </div>
                                            ))}
                                        </div>
                                    </div>

                                    <div className="col-12">
                                        <label className="form-label d-block fw-semibold">
                                            القدرات <span className="text-danger">*</span>
                                        </label>
                                        <div className="row">
                                            {Object.entries(capabilityLabels).map(([key, label]) => (
                                                <div className="col-md-4 mb-2" key={key}>
                                                    <div className="form-check">
                                                        <input
                                                            className="form-check-input capability-check"
                                                            type="checkbox"
                                                            name="capabilities[]"
                                                            value={key}
                                                            id={`cap_${key}`}
                                                            checked={form.data.capabilities.includes(key)}
                                                            onChange={() => toggle('capabilities', key)}
                                                        />
                                                        <label className="form-check-label" htmlFor={`cap_${key}`}>
                                                            {label}
                                                        </label>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    </div>

                                    <div className="col-12">
                                        <label className="form-label d-block fw-semibold">افتراضي لـ</label>
                                        <p className="text-muted fs-12 mb-2">عند التفعيل يُحدَّث ملف الإعدادات تلقائياً لهذه القدرة</p>
                                        <div className="row">
                                            {Object.entries(capabilityLabels).map(([key, label]) => (
                                                <div className="col-md-4 mb-2" key={key}>
                                                    <div className="form-check">
                                                        <input
                                                            className="form-check-input"
                                                            type="checkbox"
                                                            name="is_default[]"
                                                            value={key}
                                                            id={`def_${key}`}
                                                            checked={form.data.is_default.includes(key)}
                                                            onChange={() => toggle('is_default', key)}
                                                        />
                                                        <label className="form-check-label" htmlFor={`def_${key}`}>
                                                            {label}
                                                        </label>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                </div>

                                <div className="mt-4 d-flex gap-2 flex-wrap">
                                    <button type="submit" className="btn btn-primary btn-lg px-4" disabled={form.processing}>
                                        <i className="ri-save-line me-1" /> {isEdit ? 'تحديث' : 'حفظ الموديل'}
                                    </button>
                                    <button type="button" className="btn btn-info btn-lg px-4" disabled={connection.testing !== null} onClick={testFromForm}>
                                        <i className="ri-wifi-line me-1" /> فحص الاتصال
                                    </button>
                                    {!isEdit && (
                                        <AppLink to="admin.ai.models.index" className="btn btn-light border btn-lg px-4">
                                            إلغاء
                                        </AppLink>
                                    )}
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <TestConnectionModal show={connection.show} onHide={connection.hide} result={connection.result} />
        </>
    );
}
