import { useForm } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import AppLink from '@/Components/ui/AppLink';
import EvoLayout from '@/Components/WhatsApp/EvoLayout';
import { EvoStatCards, FieldError, InlineAlert, testErrorAlert, testResultAlert, type EvoStat, type InlineAlertState } from '@/Components/WhatsApp/EvoParts';
import { http } from '@/lib/http';
import { cx } from '@/lib/format';

interface SyncedInstance {
    instance_name: string;
    phone_number: string | null;
    connection_status: string;
}

interface Props {
    settings: { evolution_base_url: string; evolution_instance_name: string; evolution_rotation_enabled: boolean };
    hasApiKey: boolean;
    apiInfo: { version: string | null; clientName: string | null } | null;
    connectionState: string | null;
    webhookUrl: string;
    syncedInstances: SyncedInstance[];
    rotationPoolCount: number;
}

export default function Settings({ settings, hasApiKey, apiInfo, connectionState, webhookUrl, syncedInstances, rotationPoolCount }: Props) {
    const form = useForm({
        whatsapp_provider: 'evolution',
        evolution_base_url: settings.evolution_base_url ?? '',
        evolution_api_key: '',
        evolution_instance_name: settings.evolution_instance_name ?? '',
        evolution_rotation_enabled: settings.evolution_rotation_enabled,
        evolution_webhook_secret: '',
    });
    const [testing, setTesting] = useState(false);
    const [result, setResult] = useState<InlineAlertState | null>(null);

    const isConnected = connectionState === 'open';
    const cards: EvoStat[] = [
        { variant: 'green', icon: 'ri-server-line', label: 'إصدار السيرفر', value: apiInfo?.version ?? '—', sub: apiInfo?.clientName ?? 'Evolution API' },
        {
            variant: isConnected ? 'green' : 'orange',
            icon: isConnected ? 'ri-link' : 'ri-link-unlink',
            label: 'حالة Instance',
            value: connectionState ?? 'غير معروف',
            sub: settings.evolution_instance_name || '—',
        },
        {
            variant: hasApiKey ? 'cyan' : 'orange',
            icon: 'ri-key-2-line',
            label: 'API Key',
            value: hasApiKey ? 'محفوظ' : 'غير مُعرَّف',
            sub: hasApiKey ? 'مشفّر في قاعدة البيانات' : 'أدخل المفتاح واحفظ',
        },
    ];

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.transform((data) => ({ ...data, evolution_rotation_enabled: data.evolution_rotation_enabled ? '1' : '0' }));
        form.post(route('admin.evolution-api.settings.update'), {
            preserveScroll: true,
            onSuccess: () => form.reset('evolution_api_key', 'evolution_webhook_secret'),
        });
    };

    const test = async () => {
        setTesting(true);
        setResult(null);
        try {
            const data = await http.post<{ success?: boolean; message?: string }>(route('admin.evolution-api.settings.test-connection'), {
                evolution_base_url: form.data.evolution_base_url,
                evolution_api_key: form.data.evolution_api_key,
                evolution_instance_name: form.data.evolution_instance_name,
            });
            setResult(testResultAlert(data));
        } catch (e) {
            setResult(testErrorAlert(e));
        } finally {
            setTesting(false);
        }
    };

    return (
        <EvoLayout pageTitle="إعدادات Evolution API" title="إعدادات Evolution API" subtitle="تهيئة الاتصال، Instance الافتراضي، والمزود الرئيسي للمنصة" breadcrumb="الإعدادات">
            <EvoStatCards cards={cards} />

            <div className="row g-4">
                <div className="col-xl-8">
                    <div className="card custom-card group-show-members-card border-0 shadow-sm">
                        <div className="card-header border-0 pb-0">
                            <div className="card-title mb-0">
                                <i className="ri-settings-3-line me-2 text-success" />
                                بيانات الاتصال
                            </div>
                        </div>
                        <div className="card-body p-4">
                            <form onSubmit={submit} id="evo-settings-form">
                                <div className="row g-3">
                                    <div className="col-12">
                                        <label className="form-label fw-semibold">
                                            رابط Evolution API <span className="text-danger">*</span>
                                        </label>
                                        <div className="input-group">
                                            <span className="input-group-text">
                                                <i className="ri-global-line" />
                                            </span>
                                            <input
                                                type="url"
                                                name="evolution_base_url"
                                                id="evolution_base_url"
                                                className={cx('form-control', form.errors.evolution_base_url && 'is-invalid')}
                                                value={form.data.evolution_base_url}
                                                onChange={(e) => form.setData('evolution_base_url', e.target.value)}
                                                required
                                                pattern="https?://.*"
                                                title="يجب أن يبدأ بـ http:// أو https://"
                                                placeholder="https://your-evolution-server.com"
                                            />
                                        </div>
                                        <div className="form-text">عنوان سيرفر Evolution API فقط — ليس إيميل الأدمن ولا رابط لوحة هذه المنصة.</div>
                                        <FieldError message={form.errors.evolution_base_url} />
                                    </div>

                                    <div className="col-md-6">
                                        <label className="form-label fw-semibold">API Key</label>
                                        <div className="input-group">
                                            <span className="input-group-text">
                                                <i className="ri-key-line" />
                                            </span>
                                            <input
                                                type="password"
                                                name="evolution_api_key"
                                                id="evolution_api_key"
                                                className="form-control"
                                                value={form.data.evolution_api_key}
                                                onChange={(e) => form.setData('evolution_api_key', e.target.value)}
                                                placeholder={hasApiKey ? ' اتركه فارغاً للإبقاء على المفتاح ' : ' الصق المفتاح '}
                                            />
                                        </div>
                                        {hasApiKey && (
                                            <div className="form-text text-success">
                                                <i className="ri-shield-check-line" /> المفتاح محفوظ بشكل مشفّر
                                            </div>
                                        )}
                                        <FieldError message={form.errors.evolution_api_key} />
                                    </div>

                                    <div className="col-md-6">
                                        <label className="form-label fw-semibold">
                                            Instance الافتراضي <span className="text-danger">*</span>
                                        </label>
                                        <div className="input-group">
                                            <span className="input-group-text">
                                                <i className="ri-smartphone-line" />
                                            </span>
                                            <input
                                                type="text"
                                                name="evolution_instance_name"
                                                id="evolution_instance_name"
                                                list="evo-instance-suggestions"
                                                className={cx('form-control', form.errors.evolution_instance_name && 'is-invalid')}
                                                value={form.data.evolution_instance_name}
                                                onChange={(e) => form.setData('evolution_instance_name', e.target.value)}
                                                required
                                                placeholder="مثال: whatsapp ClaudSoft"
                                            />
                                        </div>
                                        <datalist id="evo-instance-suggestions">
                                            {syncedInstances.map((inst) => (
                                                <option key={inst.instance_name} value={inst.instance_name}>
                                                    {inst.instance_name}
                                                    {inst.phone_number ? ` — ${inst.phone_number}` : ''} ({inst.connection_status})
                                                </option>
                                            ))}
                                        </datalist>
                                        <FieldError message={form.errors.evolution_instance_name} />
                                        <div className="form-text">
                                            أدخل الاسم <strong>كما يظهر في Evolution Manager</strong> (يدوياً أو اختر من الاقتراحات بعد المزامنة). يُستخدم كاحتياطي عند تعطيل
                                            التبديل.
                                        </div>
                                        {syncedInstances.length > 0 && (
                                            <div className="mt-2">
                                                <select
                                                    id="evo-instance-picker"
                                                    className="form-select form-select-sm"
                                                    defaultValue=""
                                                    onChange={(e) => e.target.value && form.setData('evolution_instance_name', e.target.value)}
                                                >
                                                    <option value="">— اختر من المزامنة لتعبئة الاسم —</option>
                                                    {syncedInstances.map((inst) => (
                                                        <option key={inst.instance_name} value={inst.instance_name}>
                                                            {inst.instance_name}
                                                            {inst.phone_number ? ` (${inst.phone_number})` : ''} — {inst.connection_status}
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>
                                        )}
                                    </div>

                                    <div className="col-12">
                                        <div className="form-check form-switch">
                                            <input
                                                className="form-check-input"
                                                type="checkbox"
                                                name="evolution_rotation_enabled"
                                                id="evolution_rotation_enabled"
                                                checked={form.data.evolution_rotation_enabled}
                                                onChange={(e) => form.setData('evolution_rotation_enabled', e.target.checked)}
                                            />
                                            <label className="form-check-label fw-semibold" htmlFor="evolution_rotation_enabled">
                                                تفعيل التبديل التلقائي بين الأرقام (round-robin)
                                            </label>
                                        </div>
                                        <div className="form-text">
                                            عند التفعيل، يُستخدم رقم مختلف مع كل رسالة من بين <strong>{rotationPoolCount ?? 0}</strong> جلسة متصلة ومفعّلة في{' '}
                                            <AppLink to="admin.evolution-api.instances.index">قائمة Instances</AppLink>. لا يوجد حد أقصى لعدد الأرقام.
                                        </div>
                                    </div>

                                    <div className="col-12">
                                        <label className="form-label fw-semibold">
                                            Webhook Secret <span className="text-muted fw-normal">(اختياري)</span>
                                        </label>
                                        <input
                                            type="password"
                                            name="evolution_webhook_secret"
                                            className="form-control"
                                            value={form.data.evolution_webhook_secret}
                                            onChange={(e) => form.setData('evolution_webhook_secret', e.target.value)}
                                            placeholder="سر إضافي للتحقق من Webhook الوارد"
                                        />
                                        <FieldError message={form.errors.evolution_webhook_secret} />
                                    </div>
                                </div>

                                <InlineAlert alert={result} className="mt-3" />

                                <div className="d-flex flex-wrap gap-2 mt-4 pt-3 border-top">
                                    <button type="button" id="evo-test-btn" className="btn btn-outline-success" onClick={test} disabled={testing}>
                                        {testing ? (
                                            <>
                                                <span className="spinner-border spinner-border-sm me-1" /> جاري الاختبار...
                                            </>
                                        ) : (
                                            <>
                                                <i className="ri-plug-line me-1" /> اختبار الاتصال
                                            </>
                                        )}
                                    </button>
                                    <button type="submit" className="btn btn-success" disabled={form.processing}>
                                        <i className="ri-save-line me-1" /> حفظ وتفعيل كمزود افتراضي
                                    </button>
                                    <AppLink to="admin.evolution-api.instances.index" className="btn btn-light border">
                                        <i className="ri-external-link-line me-1" /> إدارة Instances
                                    </AppLink>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div className="col-xl-4">
                    <div className="card custom-card border-0 shadow-sm mb-3">
                        <div className="card-header bg-transparent">
                            <div className="card-title mb-0">
                                <i className="ri-lightbulb-line me-2 text-warning" />
                                خطوات سريعة
                            </div>
                        </div>
                        <div className="card-body">
                            <ol className="ps-3 mb-0 small text-muted">
                                <li className="mb-2">
                                    أدخل <strong>اسم Instance يدوياً</strong> كما في Evolution Manager (مثل <code>whatsapp ClaudSoft</code>) أو اختره من القائمة بعد المزامنة.
                                </li>
                                <li className="mb-2">احفظ رابط السيرفر والمفتاح واسم Instance الافتراضي.</li>
                                <li className="mb-2">
                                    اضغط <strong>اختبار الاتصال</strong> للتأكد.
                                </li>
                                <li className="mb-2">
                                    فعّل <AppLink to="admin.evolution-api.webhook.index">Webhook</AppLink> لاستقبال الرسائل.
                                </li>
                                <li>
                                    جرّب الإرسال من تبويب <AppLink to="admin.evolution-api.send.text">إرسال</AppLink>.
                                </li>
                            </ol>
                        </div>
                    </div>

                    <div className="card custom-card border-0 shadow-sm bg-info-transparent">
                        <div className="card-body">
                            <h6 className="fw-semibold text-info mb-2">
                                <i className="ri-webhook-line me-1" /> رابط Webhook
                            </h6>
                            <code className="d-block small text-break bg-white rounded p-2 border">{webhookUrl}</code>
                            <AppLink to="admin.evolution-api.webhook.index" className="btn btn-sm btn-info mt-3 w-100">
                                <i className="ri-settings-2-line me-1" /> إعداد Webhook
                            </AppLink>
                        </div>
                    </div>
                </div>
            </div>
        </EvoLayout>
    );
}
