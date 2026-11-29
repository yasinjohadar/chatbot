import { useForm } from '@inertiajs/react';
import { useEffect, useRef, useState, type FormEvent } from 'react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import ConfigFields, { initialConfig, submitPayload, testPayload, type ConfigValue, type ConfigValues } from '@/Components/Storage/ConfigFields';
import FileTypesField from '@/Components/Storage/FileTypesField';
import { http, HttpError } from '@/lib/http';
import { cx } from '@/lib/format';
import type { Option } from '@/types';

interface StorageConfig {
    id: number;
    name: string;
    driver: string;
    priority: number;
    cdn_url: string | null;
    file_types: string[];
    is_active: boolean;
    redundancy: boolean;
    pricing_config: { storage_cost_per_gb: string | number; upload_cost_per_gb: string | number; download_cost_per_gb: string | number };
    monthly_budget: string | number | null;
    cost_alert_threshold: string | number | null;
    values: Record<string, unknown>;
}

interface Props {
    drivers: Option[];
    config?: StorageConfig;
}

type TestResult = { type: 'success' | 'danger' | 'warning'; icon: string; message: string } | null;

const str = (v: unknown) => (v === null || v === undefined ? '' : String(v));

export default function Form({ drivers, config }: Props) {
    const editing = !!config;
    const form = useForm({
        name: config?.name ?? '',
        driver: config?.driver ?? '',
        config: (config ? initialConfig(config.driver, config.values) : {}) as ConfigValues,
        priority: str(config?.priority ?? 0),
        cdn_url: config?.cdn_url ?? '',
        file_types: config?.file_types ?? ([] as string[]),
        is_active: config ? config.is_active : true,
        redundancy: config?.redundancy ?? false,
        pricing_config: {
            storage_cost_per_gb: str(config?.pricing_config.storage_cost_per_gb),
            upload_cost_per_gb: str(config?.pricing_config.upload_cost_per_gb),
            download_cost_per_gb: str(config?.pricing_config.download_cost_per_gb),
        },
        monthly_budget: str(config?.monthly_budget),
        cost_alert_threshold: str(config?.cost_alert_threshold),
    });
    const { data, setData, errors } = form;

    // Same 100ms fade the Blade page used when switching provider.
    const [fading, setFading] = useState(false);
    const [animated, setAnimated] = useState(false);
    const [shownDriver, setShownDriver] = useState(data.driver);
    const fadeTimer = useRef<ReturnType<typeof setTimeout>>(undefined);
    useEffect(() => () => clearTimeout(fadeTimer.current), []);

    const [testing, setTesting] = useState(false);
    const [testResult, setTestResult] = useState<TestResult>(null);

    const changeDriver = (driver: string) => {
        setAnimated(true);
        setFading(true);
        clearTimeout(fadeTimer.current);
        fadeTimer.current = setTimeout(() => {
            form.setData((prev) => ({ ...prev, driver, config: initialConfig(driver, config?.values) }));
            setShownDriver(driver);
            setFading(false);
        }, 100);
        setData('driver', driver);
    };

    const setConfigValue = (key: string, value: ConfigValue) => setData('config', { ...data.config, [key]: value });

    const testConnection = async () => {
        if (!data.driver) {
            setTestResult({ type: 'warning', icon: 'fas fa-exclamation-triangle', message: 'يرجى اختيار نوع التخزين أولاً' });
            return;
        }
        setTesting(true);
        setTestResult(null);
        try {
            const result = await http.post<{ success: boolean; message?: string }>(route('admin.storage.test-connection'), {
                driver: data.driver,
                config: testPayload(data.driver, data.config),
                ...(config ? { config_id: config.id } : {}),
            });
            setTestResult(
                result.success
                    ? { type: 'success', icon: 'fas fa-check-circle', message: result.message || 'الاتصال ناجح' }
                    : { type: 'danger', icon: 'fas fa-times-circle', message: result.message || 'فشل الاتصال' },
            );
        } catch (error) {
            const body = error instanceof HttpError ? (error.data as { success?: boolean; message?: string } | null) : null;
            setTestResult(
                body && typeof body === 'object' && 'success' in body
                    ? { type: 'danger', icon: 'fas fa-times-circle', message: body.message || 'فشل الاتصال' }
                    : { type: 'danger', icon: 'fas fa-times-circle', message: 'حدث خطأ: ' + ((error as Error).message || 'حدث خطأ غير معروف') },
            );
        } finally {
            setTesting(false);
        }
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({ ...d, config: submitPayload(d.driver, d.config) }));
        if (config) form.put(route('admin.storage.update', config.id));
        else form.post(route('admin.storage.store'));
    };

    const err = (key: keyof typeof errors) => errors[key] && <div className="invalid-feedback">{errors[key]}</div>;

    return (
        <>
            <PageHeader
                title={config ? `تعديل: ${config.name}` : 'إضافة مكان تخزين'}
                pageTitle={config ? 'تعديل إعدادات التخزين' : 'إضافة مكان تخزين'}
                subtitle={config ? 'تحديث إعدادات مكان التخزين' : 'تكوين وجهة تخزين سحابية أو محلية جديدة'}
                breadcrumbs={[
                    { label: 'لوحة التحكم', to: 'admin.dashboard' },
                    { label: 'التخزين السحابي', to: 'admin.storage.index' },
                    { label: config ? 'تعديل' : 'إضافة' },
                ]}
                actions={
                    <AppLink to="admin.storage.index" className="btn btn-light border btn-wave">
                        <i className="ri-arrow-right-line me-1" /> رجوع
                    </AppLink>
                }
            />

            <div className="row g-4">
                <div className="col-lg-8">
                    <div className="card custom-card form-card">
                        <div className="card-header">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-cloud-line me-1 text-primary" /> بيانات مكان التخزين
                            </h6>
                        </div>
                        <div className="card-body">
                            <form onSubmit={submit} id="storage-form">
                                <div className="mb-3">
                                    <label htmlFor="name" className="form-label">
                                        اسم الإعداد <span className="text-danger">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        className={cx('form-control', errors.name && 'is-invalid')}
                                        id="name"
                                        name="name"
                                        value={data.name}
                                        onChange={(e) => setData('name', e.target.value)}
                                        required
                                    />
                                    {err('name')}
                                </div>

                                <div className="mb-3">
                                    <label htmlFor="driver" className="form-label">
                                        نوع التخزين <span className="text-danger">*</span>
                                    </label>
                                    <select
                                        className={cx('form-select', errors.driver && 'is-invalid')}
                                        id="driver"
                                        name="driver"
                                        value={data.driver}
                                        onChange={(e) => changeDriver(e.target.value)}
                                        required
                                    >
                                        {!editing && <option value="">اختر نوع التخزين</option>}
                                        {drivers.map((d) => (
                                            <option key={d.value} value={d.value}>
                                                {d.label}
                                            </option>
                                        ))}
                                    </select>
                                    {err('driver')}
                                </div>

                                <div id="config-fields" style={animated ? { opacity: fading ? 0.5 : 1, transition: 'opacity 0.2s' } : undefined}>
                                    <ConfigFields driver={shownDriver} values={data.config} onChange={setConfigValue} editing={editing} />
                                </div>
                                {errors.config && (
                                    <div className="alert alert-danger mt-2">
                                        <i className="fas fa-exclamation-circle me-2" />
                                        {errors.config}
                                    </div>
                                )}

                                <div className="row">
                                    <div className="col-md-6 mb-3">
                                        <label htmlFor="priority" className="form-label">
                                            الأولوية
                                        </label>
                                        <input
                                            type="number"
                                            className={cx('form-control', errors.priority && 'is-invalid')}
                                            id="priority"
                                            name="priority"
                                            value={data.priority}
                                            min={0}
                                            onChange={(e) => setData('priority', e.target.value)}
                                        />
                                        {err('priority')}
                                    </div>
                                    <div className="col-md-6 mb-3">
                                        <label htmlFor="cdn_url" className="form-label">
                                            رابط CDN (اختياري)
                                        </label>
                                        <input
                                            type="url"
                                            className={cx('form-control', errors.cdn_url && 'is-invalid')}
                                            id="cdn_url"
                                            name="cdn_url"
                                            value={data.cdn_url}
                                            placeholder="https://cdn.example.com"
                                            onChange={(e) => setData('cdn_url', e.target.value)}
                                        />
                                        {err('cdn_url')}
                                    </div>
                                </div>

                                <FileTypesField value={data.file_types} onChange={(v) => setData('file_types', v)} />

                                <div className="mb-3">
                                    <div className="form-check">
                                        <input
                                            className="form-check-input"
                                            type="checkbox"
                                            id="is_active"
                                            name="is_active"
                                            value="1"
                                            checked={data.is_active}
                                            onChange={(e) => setData('is_active', e.target.checked)}
                                        />
                                        <label className="form-check-label" htmlFor="is_active">
                                            نشط
                                        </label>
                                    </div>
                                    <div className="form-check mt-2">
                                        <input
                                            className="form-check-input"
                                            type="checkbox"
                                            id="redundancy"
                                            name="redundancy"
                                            value="1"
                                            checked={data.redundancy}
                                            onChange={(e) => setData('redundancy', e.target.checked)}
                                        />
                                        <label className="form-check-label" htmlFor="redundancy">
                                            تفعيل التخزين المتعدد (Redundancy)
                                        </label>
                                    </div>
                                </div>

                                <div className="card mt-3">
                                    <div className="card-header">
                                        <h6>إعدادات التسعير (اختياري)</h6>
                                    </div>
                                    <div className="card-body">
                                        <div className="row">
                                            {(
                                                [
                                                    ['storage_cost_per_gb', 'تكلفة التخزين لكل GB'],
                                                    ['upload_cost_per_gb', 'تكلفة الرفع لكل GB'],
                                                    ['download_cost_per_gb', 'تكلفة التحميل لكل GB'],
                                                ] as const
                                            ).map(([key, label]) => (
                                                <div className="col-md-4 mb-3" key={key}>
                                                    <label className="form-label">{label}</label>
                                                    <input
                                                        type="number"
                                                        step="0.01"
                                                        className="form-control"
                                                        name={`pricing_config[${key}]`}
                                                        value={data.pricing_config[key]}
                                                        onChange={(e) => setData('pricing_config', { ...data.pricing_config, [key]: e.target.value })}
                                                    />
                                                </div>
                                            ))}
                                        </div>
                                        <div className="row">
                                            <div className="col-md-6 mb-3">
                                                <label className="form-label">الميزانية الشهرية</label>
                                                <input
                                                    type="number"
                                                    step="0.01"
                                                    className="form-control"
                                                    name="monthly_budget"
                                                    value={data.monthly_budget}
                                                    onChange={(e) => setData('monthly_budget', e.target.value)}
                                                />
                                            </div>
                                            <div className="col-md-6 mb-3">
                                                <label className="form-label">حد تنبيه التكلفة</label>
                                                <input
                                                    type="number"
                                                    step="0.01"
                                                    className="form-control"
                                                    name="cost_alert_threshold"
                                                    value={data.cost_alert_threshold}
                                                    onChange={(e) => setData('cost_alert_threshold', e.target.value)}
                                                />
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div className="mb-3">
                                    <button type="button" id="test-connection-btn" className="btn btn-warning" disabled={testing} onClick={testConnection}>
                                        {testing ? (
                                            <>
                                                <i className="fas fa-spinner fa-spin me-1" /> جاري الاختبار...
                                            </>
                                        ) : (
                                            <>
                                                <i className="fas fa-vial me-1" /> اختبار الاتصال
                                            </>
                                        )}
                                    </button>
                                    {testResult && (
                                        <div id="test-connection-result" className="mt-2">
                                            <div className={`alert alert-${testResult.type} alert-dismissible fade show`} role="alert">
                                                <i className={`${testResult.icon} me-2`} />
                                                {testResult.message}
                                                <button type="button" className="btn-close" aria-label="إغلاق" onClick={() => setTestResult(null)} />
                                            </div>
                                        </div>
                                    )}
                                </div>

                                <div className="d-flex gap-2 flex-wrap">
                                    <button type="submit" className="btn btn-primary btn-lg px-4" disabled={form.processing}>
                                        <i className="ri-save-line me-1" /> {editing ? 'تحديث' : 'حفظ'}
                                    </button>
                                    <AppLink to="admin.storage.index" className="btn btn-light border btn-lg px-4">
                                        إلغاء
                                    </AppLink>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}
