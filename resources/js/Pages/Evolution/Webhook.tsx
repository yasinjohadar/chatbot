import { router, useForm } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import EvoLayout from '@/Components/WhatsApp/EvoLayout';
import { cx } from '@/lib/format';

interface Props {
    instance: string;
    webhook: unknown;
    webhookUrl: string;
    webhookBaseUrl: string;
    appUrl: string;
    events: string[];
    error: string | null;
    webhookEventsCount: number;
    isLocalWebhookUrl: boolean;
    usesCustomWebhookBaseUrl: boolean;
    webhookPathSuffix: string;
}

export default function Webhook({
    instance,
    webhook,
    webhookBaseUrl,
    appUrl,
    events,
    error,
    webhookEventsCount,
    isLocalWebhookUrl,
    usesCustomWebhookBaseUrl,
    webhookPathSuffix,
}: Props) {
    const form = useForm({ evolution_webhook_base_url: webhookBaseUrl ?? '' });
    const [activating, setActivating] = useState(false);

    const effectiveBase = form.data.evolution_webhook_base_url.trim().replace(/\/+$/, '') || appUrl;

    const save = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('admin.evolution-api.webhook.save-url'), { preserveScroll: true });
    };

    const activate = (e: FormEvent) => {
        e.preventDefault();
        router.post(
            route('admin.evolution-api.webhook.activate'),
            { evolution_webhook_base_url: form.data.evolution_webhook_base_url.trim() },
            { preserveScroll: true, onStart: () => setActivating(true), onFinish: () => setActivating(false) },
        );
    };

    return (
        <EvoLayout pageTitle="Webhook Evolution" title="Webhook" subtitle="ربط Evolution API بمنصة LMS لاستقبال الرسائل والأحداث" breadcrumb="Webhook">
            {error && (
                <div className="alert alert-warning border-0 shadow-sm mb-3">
                    <i className="ri-alert-line me-2" />
                    {error}
                </div>
            )}

            <div className="row g-4">
                <div className="col-lg-6">
                    <div className="card custom-card border-0 shadow-sm h-100">
                        <div className="card-header bg-transparent">
                            <div className="card-title mb-0">
                                <i className="ri-webhook-line me-2 text-success" />
                                تفعيل Webhook
                            </div>
                        </div>
                        <div className="card-body">
                            <div className="mb-3">
                                <label className="form-label text-muted small">Instance</label>
                                <div className="fw-semibold">{instance || '—'}</div>
                            </div>

                            <form onSubmit={save} className="mb-4">
                                <label className="form-label fw-semibold" htmlFor="evolution_webhook_base_url">
                                    رابط المنصة العام (Webhook)
                                </label>
                                <input
                                    type="url"
                                    name="evolution_webhook_base_url"
                                    id="evolution_webhook_base_url"
                                    className={cx('form-control', form.errors.evolution_webhook_base_url && 'is-invalid')}
                                    value={form.data.evolution_webhook_base_url}
                                    onChange={(e) => form.setData('evolution_webhook_base_url', e.target.value)}
                                    placeholder={appUrl}
                                    dir="ltr"
                                />
                                <small className="text-muted d-block mt-2">
                                    أدخل الرابط العام الذي يصل إليه Evolution (الإنتاج، ngrok، Cloudflare Tunnel…). اتركه فارغاً لاستخدام <code>APP_URL</code> الحالي:{' '}
                                    <code>{appUrl}</code>
                                </small>
                                {form.errors.evolution_webhook_base_url && <div className="invalid-feedback d-block">{form.errors.evolution_webhook_base_url}</div>}
                                <div className="mt-3">
                                    <label className="form-label text-muted small">معاينة رابط Webhook الكامل</label>
                                    <code id="webhookUrlPreview" className="d-block small text-break bg-light rounded p-2 border">
                                        {effectiveBase + webhookPathSuffix}
                                    </code>
                                </div>
                                <button type="submit" className="btn btn-outline-primary mt-3" disabled={form.processing}>
                                    <i className="ri-save-line me-1" /> حفظ الرابط
                                </button>
                            </form>

                            <div className="mb-4">
                                <label className="form-label text-muted small">Events</label>
                                <div className="d-flex flex-wrap gap-1">
                                    {events.map((ev) => (
                                        <span key={ev} className="badge bg-light text-dark border">
                                            {ev}
                                        </span>
                                    ))}
                                </div>
                            </div>

                            <form onSubmit={activate} id="webhookActivateForm">
                                <button className="btn btn-success w-100" disabled={!instance || activating}>
                                    <i className="ri-play-circle-line me-1" /> تفعيل Webhook تلقائياً
                                </button>
                            </form>

                            {isLocalWebhookUrl ? (
                                <div className="alert alert-danger small mt-3 mb-0">
                                    <i className="ri-error-warning-line me-1" />
                                    <strong>الرابط الحالي يشير إلى localhost</strong> — خادم Evolution لا يستطيع الوصول إليه.
                                    <ul className="mb-0 mt-2">
                                        <li>
                                            ضع الرابط العام في الحقل أعلاه (مثل <code>https://lms.yourdomain.com</code> أو رابط ngrok)
                                        </li>
                                        <li>اضغط «حفظ الرابط» ثم «تفعيل Webhook تلقائياً»</li>
                                        <li>
                                            شغّل <code>php artisan queue:work</code> باستمرار
                                        </li>
                                    </ul>
                                </div>
                            ) : (
                                usesCustomWebhookBaseUrl && (
                                    <p className="text-success small mt-3 mb-0">
                                        <i className="ri-check-line" /> يُستخدم رابط مخصّص للـ Webhook (ليس APP_URL المحلي).
                                    </p>
                                )
                            )}

                            {(webhookEventsCount ?? 0) === 0 ? (
                                <p className="text-muted small mt-2 mb-0">لم يُستقبل أي Webhook بعد في قاعدة البيانات — تأكد أن Evolution يصل فعلاً إلى Laravel.</p>
                            ) : (
                                <p className="text-success small mt-2 mb-0">
                                    <i className="ri-check-line" /> تم استقبال {webhookEventsCount} حدث Webhook.
                                </p>
                            )}
                        </div>
                    </div>
                </div>
                <div className="col-lg-6">
                    <div className="card custom-card border-0 shadow-sm h-100">
                        <div className="card-header bg-transparent">
                            <div className="card-title mb-0">
                                <i className="ri-code-box-line me-2" />
                                الإعداد الحالي على Evolution
                            </div>
                        </div>
                        <div className="card-body">
                            {webhook ? (
                                <pre className="small mb-0 bg-light rounded p-3 border overflow-auto" style={{ maxHeight: 320 }}>
                                    {JSON.stringify(webhook, null, 4)}
                                </pre>
                            ) : (
                                <div className="text-center text-muted py-5">
                                    <i className="ri-webhook-line fs-48 opacity-25 d-block mb-2" />
                                    لم يُفعَّل Webhook بعد
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </EvoLayout>
    );
}
