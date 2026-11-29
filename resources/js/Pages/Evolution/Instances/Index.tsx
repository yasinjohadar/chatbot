import { router, useForm } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import Collapse from 'react-bootstrap/Collapse';
import AppLink from '@/Components/ui/AppLink';
import ConfirmModal from '@/Components/ui/ConfirmModal';
import EvoLayout from '@/Components/WhatsApp/EvoLayout';
import { EvoStatCards, FieldError, InlineAlert, testErrorAlert, testResultAlert, type EvoStat, type InlineAlertState } from '@/Components/WhatsApp/EvoParts';
import { useConfirmAction } from '@/hooks/useConfirmAction';
import { http } from '@/lib/http';
import { cx } from '@/lib/format';

interface InstanceRow {
    id: number;
    instance_name: string;
    label: string | null;
    custom_credentials: boolean;
    connected: boolean;
    connection_status: string | null;
    phone_number: string | null;
    rotation_enabled: boolean;
    is_default: boolean;
}

interface Props {
    instances: InstanceRow[];
    baseUrl: string;
    hasApiKey: boolean;
    error: string | null;
    rotationPoolCount: number;
    defaultInstanceName: string;
    connectedCount: number;
}

const post = (name: string, instanceName: string) => router.post(route(name, { instanceName }), {}, { preserveScroll: true });

export default function Index({ instances, baseUrl, hasApiKey, error, rotationPoolCount, defaultInstanceName, connectedCount }: Props) {
    const add = useForm({ evolution_base_url: baseUrl ?? '', evolution_api_key: '', instance_name: '', label: '' });
    const bulk = useForm({ instance_names: '' });
    const create = useForm({ instanceName: '' });
    const remove = useConfirmAction<InstanceRow>();
    const [showCreate, setShowCreate] = useState(false);
    const [testing, setTesting] = useState(false);
    const [testResult, setTestResult] = useState<InlineAlertState | null>(null);
    const [syncing, setSyncing] = useState(false);

    const cards: EvoStat[] = [
        { variant: 'green', icon: 'ri-stack-line', label: 'عدد Instances', value: instances.length, sub: 'في المجموعة' },
        { variant: (connectedCount ?? 0) > 0 ? 'green' : 'orange', icon: 'ri-link', label: 'متصل الآن', value: connectedCount ?? 0, sub: 'جلسة open' },
        { variant: (defaultInstanceName ?? '') !== '' ? 'cyan' : 'orange', icon: 'ri-star-line', label: 'الافتراضي', value: defaultInstanceName || '—', sub: 'يُعيَّن من الجدول' },
    ];

    const submitAdd = (e: FormEvent) => {
        e.preventDefault();
        add.post(route('admin.evolution-api.instances.register-manual'), { preserveScroll: true, onSuccess: () => add.reset('evolution_api_key') });
    };

    const submitBulk = (e: FormEvent) => {
        e.preventDefault();
        bulk.post(route('admin.evolution-api.instances.register-bulk'), { preserveScroll: true, onSuccess: () => bulk.reset() });
    };

    const submitCreate = (e: FormEvent) => {
        e.preventDefault();
        create.post(route('admin.evolution-api.instances.store'), { preserveScroll: true });
    };

    const sync = () =>
        router.post(route('admin.evolution-api.instances.sync'), {}, { preserveScroll: true, onStart: () => setSyncing(true), onFinish: () => setSyncing(false) });

    const test = async () => {
        const name = add.data.instance_name.trim();
        if (!name) {
            setTestResult({ message: 'أدخل اسم Instance أولاً.', type: 'warning' });
            return;
        }
        setTesting(true);
        setTestResult(null);
        try {
            const data = await http.post<{ success?: boolean; message?: string }>(route('admin.evolution-api.instances.test-connection'), {
                evolution_base_url: add.data.evolution_base_url,
                evolution_api_key: add.data.evolution_api_key,
                instance_name: name,
            });
            setTestResult(testResultAlert(data));
        } catch (e) {
            setTestResult(testErrorAlert(e));
        } finally {
            setTesting(false);
        }
    };

    return (
        <EvoLayout
            pageTitle="Evolution Instances"
            title="مجموعة Instances"
            subtitle="أضف الأرقام بنفس نمط الإعدادات — اختبر ثم أضف — واختر الافتراضي لاحقاً"
            breadcrumb="Instances"
        >
            {error && <div className="alert alert-danger border-0 shadow-sm mb-3">{error}</div>}

            <EvoStatCards cards={cards} truncate />

            <div className="row g-4 mb-4">
                <div className="col-xl-8">
                    <div className="card custom-card group-show-members-card border-0 shadow-sm">
                        <div className="card-header border-0 pb-0">
                            <div className="card-title mb-0">
                                <i className="ri-add-circle-line me-2 text-success" />
                                إضافة Instance للمجموعة
                            </div>
                        </div>
                        <div className="card-body p-4">
                            <p className="text-muted small mb-3">
                                نفس حقول <AppLink to="admin.evolution-api.settings.index">صفحة الإعدادات</AppLink>: الرابط + API + الاسم. اضغط <strong>اختبار</strong> ثم{' '}
                                <strong>إضافة للقائمة</strong> — بدون تعيين افتراضي.
                            </p>

                            <form onSubmit={submitAdd} id="evo-add-instance-form" className="row g-3">
                                <div className="col-12">
                                    <label className="form-label fw-semibold">رابط Evolution API</label>
                                    <div className="input-group">
                                        <span className="input-group-text">
                                            <i className="ri-global-line" />
                                        </span>
                                        <input
                                            type="url"
                                            name="evolution_base_url"
                                            id="evo_inst_base_url"
                                            className="form-control"
                                            value={add.data.evolution_base_url}
                                            onChange={(e) => add.setData('evolution_base_url', e.target.value)}
                                            placeholder="https://whatsapp.cloudsoft.com"
                                            pattern="https?://.*"
                                            title="يجب أن يبدأ الرابط بـ http:// أو https://"
                                        />
                                    </div>
                                    <div className="form-text">رابط سيرفر Evolution فقط (مثل https://...) — ليس بريداً إلكترونياً.</div>
                                    <FieldError message={add.errors.evolution_base_url} />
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
                                            id="evo_inst_api_key"
                                            className="form-control"
                                            value={add.data.evolution_api_key}
                                            onChange={(e) => add.setData('evolution_api_key', e.target.value)}
                                            placeholder={hasApiKey ? ' اتركه فارغاً لاستخدام المفتاح المحفوظ ' : ' الصق المفتاح '}
                                        />
                                    </div>
                                    {hasApiKey && (
                                        <div className="form-text text-success">
                                            <i className="ri-shield-check-line" /> يمكن ترك الحقل فارغاً لاستخدام المفتاح العام
                                        </div>
                                    )}
                                    <FieldError message={add.errors.evolution_api_key} />
                                </div>

                                <div className="col-md-6">
                                    <label className="form-label fw-semibold">
                                        اسم Instance <span className="text-danger">*</span>
                                    </label>
                                    <div className="input-group">
                                        <span className="input-group-text">
                                            <i className="ri-smartphone-line" />
                                        </span>
                                        <input
                                            type="text"
                                            name="instance_name"
                                            id="evo_inst_name"
                                            className="form-control"
                                            required
                                            maxLength={150}
                                            value={add.data.instance_name}
                                            onChange={(e) => add.setData('instance_name', e.target.value)}
                                            placeholder="whatsapp ClaudSoft 2"
                                            list="evo-names-list"
                                        />
                                    </div>
                                    <div className="form-text">
                                        انسخ الاسم من Evolution Manager <strong>كما هو</strong> (مع المسافات).
                                    </div>
                                    <FieldError message={add.errors.instance_name} />
                                </div>

                                <div className="col-12">
                                    <label className="form-label fw-semibold">
                                        ملاحظة <span className="text-muted fw-normal">(اختياري)</span>
                                    </label>
                                    <input
                                        type="text"
                                        name="label"
                                        className="form-control"
                                        maxLength={150}
                                        value={add.data.label}
                                        onChange={(e) => add.setData('label', e.target.value)}
                                        placeholder="مثال: رقم المبيعات"
                                    />
                                    <FieldError message={add.errors.label} />
                                </div>

                                <InlineAlert alert={testResult} className="col-12" />

                                <div className="col-12 d-flex flex-wrap gap-2 pt-3 border-top">
                                    <button type="button" id="evo-inst-test-btn" className="btn btn-outline-success" onClick={test} disabled={testing}>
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
                                    <button type="submit" className="btn btn-success" disabled={add.processing}>
                                        <i className="ri-add-line me-1" /> إضافة للقائمة
                                    </button>
                                    <AppLink to="admin.evolution-api.settings.index" className="btn btn-light border">
                                        <i className="ri-settings-3-line me-1" /> الإعدادات العامة
                                    </AppLink>
                                </div>
                            </form>

                            <datalist id="evo-names-list">
                                {instances.map((inst) => (
                                    <option key={inst.id} value={inst.instance_name} />
                                ))}
                            </datalist>
                        </div>
                    </div>
                </div>

                <div className="col-xl-4">
                    <div className="card custom-card border-0 shadow-sm mb-3">
                        <div className="card-header bg-transparent">
                            <div className="card-title mb-0">
                                <i className="ri-lightbulb-line me-2 text-warning" />
                                كيف تضيف مجموعة أرقام؟
                            </div>
                        </div>
                        <div className="card-body">
                            <ol className="ps-3 mb-0 small text-muted">
                                <li className="mb-2">
                                    أدخل <strong>الرابط + API + اسم</strong> لكل رقم.
                                </li>
                                <li className="mb-2">
                                    اضغط <strong>اختبار الاتصال</strong> للتأكد.
                                </li>
                                <li className="mb-2">
                                    اضغط <strong>إضافة للقائمة</strong> — يظهر في الجدول دون حذف السابق.
                                </li>
                                <li className="mb-2">كرّر لكل رقم جديد.</li>
                                <li className="mb-2">
                                    من الجدول: <i className="ri-star-line" /> لتعيين <strong>الافتراضي</strong>.
                                </li>
                                <li>
                                    فعّل <strong>التبديل</strong> للأرقام المستخدمة في الإرسال الجماعي.
                                </li>
                            </ol>
                        </div>
                    </div>

                    <div className="card custom-card border-0 shadow-sm">
                        <div className="card-header bg-transparent pb-0">
                            <div className="card-title mb-0 fs-14">
                                <i className="ri-file-list-3-line me-1" /> إضافة عدة أسماء دفعة واحدة
                            </div>
                        </div>
                        <div className="card-body">
                            <p className="text-muted small">سطر لكل اسم — يستخدم الرابط والـ API العامين من الإعدادات.</p>
                            <form onSubmit={submitBulk}>
                                <textarea
                                    name="instance_names"
                                    className={cx('form-control font-monospace small mb-2', bulk.errors.instance_names && 'is-invalid')}
                                    rows={5}
                                    required
                                    value={bulk.data.instance_names}
                                    onChange={(e) => bulk.setData('instance_names', e.target.value)}
                                    placeholder={'whatsapp ClaudSoft\nwhatsapp ClaudSoft 2\nwhatsapp Sales'}
                                />
                                <FieldError message={bulk.errors.instance_names} />
                                <button className="btn btn-outline-primary btn-sm w-100" disabled={bulk.processing}>
                                    <i className="ri-add-box-line me-1" /> إضافة الكل للقائمة
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div className="card custom-card group-show-members-card border-0 shadow-sm mb-4">
                <div className="card-header border-0 pb-0 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div className="card-title mb-0">
                        <i className="ri-list-check me-2 text-success" />
                        قائمة المجموعة ({instances.length})
                    </div>
                    <div className="d-flex gap-2 flex-wrap">
                        <button className="btn btn-sm btn-outline-success" type="button" onClick={sync} disabled={syncing}>
                            <i className="ri-refresh-line me-1" /> مزامنة الحالة
                        </button>
                        <button className="btn btn-sm btn-outline-secondary" type="button" aria-expanded={showCreate} onClick={() => setShowCreate((v) => !v)}>
                            <i className="ri-qr-code-line me-1" /> إنشاء جديد + QR
                        </button>
                    </div>
                </div>
                <div className="card-body">
                    {(rotationPoolCount ?? 0) > 0 && (
                        <div className="alert alert-info border-0 py-2 small mb-3">
                            <i className="ri-shuffle-line me-1" /> التبديل التلقائي: {rotationPoolCount} جلسة نشطة.
                        </div>
                    )}
                    {(connectedCount ?? 0) > (rotationPoolCount ?? 0) && (
                        <div className="alert alert-warning border-0 py-2 small mb-3">
                            <i className="ri-alert-line me-1" />
                            يوجد {connectedCount - rotationPoolCount} جلسة متصلة (open) لكن التبديل غير مفعّل لها — اضغط زر <i className="ri-shuffle-line" /> في الجدول أو أعد
                            الربط عبر QR.
                        </div>
                    )}
                    {instances.some((i) => !i.connected) && (
                        <div className="alert alert-warning border-0 py-2 small mb-3">
                            <i className="ri-qr-code-line me-1" />
                            بعض الـ instances غير متصلة (close). اضغط أيقونة QR لإعادة الربط — لن يدخل الرقم في التبديل حتى تصبح الحالة <strong>open</strong>.
                        </div>
                    )}

                    <Collapse in={showCreate}>
                        <div className="mb-3" id="evo-create-api-collapse">
                            <div className="p-3 border rounded bg-light">
                                <form onSubmit={submitCreate} className="row g-2 align-items-end">
                                    <div className="col-md-9">
                                        <label className="form-label small mb-1">اسم Instance جديد على Evolution</label>
                                        <input
                                            type="text"
                                            name="instanceName"
                                            className="form-control form-control-sm"
                                            required
                                            maxLength={150}
                                            value={create.data.instanceName}
                                            onChange={(e) => create.setData('instanceName', e.target.value)}
                                            placeholder="whatsapp ClaudSoft 3"
                                        />
                                        <FieldError message={create.errors.instanceName} />
                                    </div>
                                    <div className="col-md-3">
                                        <button className="btn btn-success btn-sm w-100" disabled={create.processing}>
                                            <i className="ri-add-line me-1" /> إنشاء + QR
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </Collapse>

                    <div className="table-responsive">
                        <table className="table table-hover align-middle mb-0">
                            <thead className="table-light">
                                <tr>
                                    <th>الاسم</th>
                                    <th>ملاحظة</th>
                                    <th>API / الرابط</th>
                                    <th>الحالة</th>
                                    <th>الرقم</th>
                                    <th>التبديل</th>
                                    <th className="text-end">إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                {instances.length === 0 ? (
                                    <tr>
                                        <td colSpan={7} className="text-center text-muted py-5">
                                            <i className="ri-inbox-line fs-24 d-block mb-2" />
                                            لا توجد instances. استخدم النموذج أعلاه لإضافة الأول.
                                        </td>
                                    </tr>
                                ) : (
                                    instances.map((instance) => {
                                        const tone = instance.connected ? 'success' : 'secondary';
                                        return (
                                            <tr key={instance.id} className={instance.is_default ? 'table-success bg-success-transparent' : ''}>
                                                <td>
                                                    <span className="fw-semibold">{instance.instance_name}</span>
                                                    {instance.is_default && <span className="badge bg-success ms-1">افتراضي</span>}
                                                </td>
                                                <td className="text-muted small">{instance.label ?? '—'}</td>
                                                <td className="small">{instance.custom_credentials ? <span className="text-info">خاص</span> : <span className="text-muted">عام</span>}</td>
                                                <td>
                                                    <span className={`badge bg-${tone}-transparent text-${tone}`}>{instance.connection_status}</span>
                                                </td>
                                                <td>{instance.phone_number ?? '—'}</td>
                                                <td>
                                                    {instance.connected ? (
                                                        <button
                                                            type="button"
                                                            className={`btn btn-sm ${instance.rotation_enabled ? 'btn-success' : 'btn-outline-secondary'}`}
                                                            onClick={() => post('admin.evolution-api.instances.toggle-rotation', instance.instance_name)}
                                                        >
                                                            <i className="ri-shuffle-line" />
                                                        </button>
                                                    ) : (
                                                        <span className="text-muted">—</span>
                                                    )}
                                                </td>
                                                <td className="text-end text-nowrap">
                                                    {!instance.is_default && (
                                                        <button
                                                            type="button"
                                                            className="btn btn-sm btn-outline-success"
                                                            title="تعيين افتراضي"
                                                            onClick={() => post('admin.evolution-api.instances.set-default', instance.instance_name)}
                                                        >
                                                            <i className="ri-star-line" />
                                                        </button>
                                                    )}{' '}
                                                    <AppLink
                                                        to="admin.evolution-api.instances.connect"
                                                        params={{ instanceName: instance.instance_name }}
                                                        className="btn btn-sm btn-outline-primary"
                                                        title="QR"
                                                    >
                                                        <i className="ri-qr-code-line" />
                                                    </AppLink>{' '}
                                                    <button type="button" className="btn btn-sm btn-outline-danger" title="حذف" onClick={() => remove.open(instance)}>
                                                        <i className="ri-delete-bin-line" />
                                                    </button>
                                                </td>
                                            </tr>
                                        );
                                    })
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <ConfirmModal
                show={!!remove.target}
                onHide={remove.close}
                title="حذف من القائمة؟"
                subject={remove.target?.instance_name}
                confirmText="حذف"
                processing={remove.processing}
                onConfirm={() => remove.target && remove.run('delete', route('admin.evolution-api.instances.destroy', { instanceName: remove.target.instance_name }))}
            />
        </EvoLayout>
    );
}
