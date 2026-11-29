import { router, useForm } from '@inertiajs/react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { useAuth } from '@/hooks/useAuth';
import { cx } from '@/lib/format';

interface Settings {
    notifications_enabled: boolean;
    notify_email: string;
    webhook_url: string;
    use_queue: boolean;
    sync_in_local: boolean;
    default_retention_days: number;
    prefer_mysqldump: boolean;
    job_timeout: number;
}

export default function Index({ settings }: { settings: Settings }) {
    const { can } = useAuth();
    const form = useForm({
        use_queue: settings.use_queue,
        sync_in_local: settings.sync_in_local,
        job_timeout: settings.job_timeout as number | string,
        default_retention_days: settings.default_retention_days as number | string,
        prefer_mysqldump: settings.prefer_mysqldump,
        notifications_enabled: settings.notifications_enabled,
        notify_email: settings.notify_email ?? '',
        webhook_url: settings.webhook_url ?? '',
    });
    const { data, errors } = form;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.put(route('admin.settings.backup.update'), { preserveScroll: true });
    };

    const testWebhook = () => router.post(route('admin.settings.backup.test-webhook'), {}, { preserveScroll: true });

    const toggle = (name: 'use_queue' | 'sync_in_local' | 'prefer_mysqldump' | 'notifications_enabled') => ({
        className: 'form-check-input',
        type: 'checkbox',
        name,
        id: name,
        checked: data[name],
        onChange: (e: React.ChangeEvent<HTMLInputElement>) => form.setData(name, e.target.checked),
    });

    return (
        <>
            <PageHeader
                title="إعدادات النسخ الاحتياطي"
                subtitle="التنفيذ، الإشعارات، والاحتفاظ — تُدار من لوحة التحكم"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'النسخ الاحتياطي' }, { label: 'الإعدادات' }]}
                actions={
                    <AppLink to="admin.backups.index" className="btn btn-light border btn-wave">
                        <i className="ri-database-2-line me-1" /> النسخ
                    </AppLink>
                }
            />

            <form onSubmit={submit}>
                <div className="row g-4">
                    <div className="col-lg-8">
                        <div className="card custom-card form-card mb-4">
                            <div className="card-header">
                                <h6 className="mb-0 fw-semibold fs-15">
                                    <i className="ri-play-circle-line me-1 text-primary" /> التنفيذ
                                </h6>
                            </div>
                            <div className="card-body">
                                <div className="form-check form-switch mb-3">
                                    <input {...toggle('use_queue')} />
                                    <label className="form-check-label" htmlFor="use_queue">
                                        <strong>تشغيل النسخ عبر Queue</strong>
                                        <br />
                                        <small className="text-muted">
                                            يُفضّل على السيرفر الحقيقي. يتطلب: <code>php artisan queue:work</code>
                                        </small>
                                    </label>
                                </div>
                                <div className="form-check form-switch mb-3">
                                    <input {...toggle('sync_in_local')} />
                                    <label className="form-check-label" htmlFor="sync_in_local">
                                        <strong>تنفيذ متزامن على بيئة local</strong>
                                        <br />
                                        <small className="text-muted">عند التطوير المحلي، نفّذ النسخ فوراً بدون Queue</small>
                                    </label>
                                </div>
                                <div className="row g-3">
                                    <div className="col-md-6">
                                        <label className="form-label fw-semibold">مهلة المهمة (ثانية)</label>
                                        <input
                                            type="number"
                                            name="job_timeout"
                                            className={cx('form-control form-input-enhanced', errors.job_timeout && 'is-invalid')}
                                            min={60}
                                            max={3600}
                                            value={data.job_timeout}
                                            onChange={(e) => form.setData('job_timeout', e.target.value)}
                                        />
                                        {errors.job_timeout && <div className="invalid-feedback">{errors.job_timeout}</div>}
                                    </div>
                                    <div className="col-md-6">
                                        <label className="form-label fw-semibold">أيام الاحتفاظ الافتراضية</label>
                                        <input
                                            type="number"
                                            name="default_retention_days"
                                            className={cx('form-control form-input-enhanced', errors.default_retention_days && 'is-invalid')}
                                            min={1}
                                            max={365}
                                            value={data.default_retention_days}
                                            onChange={(e) => form.setData('default_retention_days', e.target.value)}
                                        />
                                        {errors.default_retention_days && <div className="invalid-feedback">{errors.default_retention_days}</div>}
                                    </div>
                                </div>
                                <div className="form-check form-switch mt-3">
                                    <input {...toggle('prefer_mysqldump')} />
                                    <label className="form-check-label" htmlFor="prefer_mysqldump">
                                        استخدام mysqldump لنسخ MySQL عند توفره
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div className="card custom-card form-card mb-4">
                            <div className="card-header">
                                <h6 className="mb-0 fw-semibold fs-15">
                                    <i className="ri-notification-3-line me-1 text-primary" /> الإشعارات
                                </h6>
                            </div>
                            <div className="card-body">
                                <div className="form-check form-switch mb-3">
                                    <input {...toggle('notifications_enabled')} />
                                    <label className="form-check-label" htmlFor="notifications_enabled">
                                        تفعيل إشعارات النجاح والفشل
                                    </label>
                                </div>
                                <div className="mb-3">
                                    <label className="form-label fw-semibold">بريد التنبيهات</label>
                                    <input
                                        type="email"
                                        name="notify_email"
                                        className={cx('form-control form-input-enhanced', errors.notify_email && 'is-invalid')}
                                        value={data.notify_email}
                                        onChange={(e) => form.setData('notify_email', e.target.value)}
                                        placeholder="admin@example.com"
                                    />
                                    <small className="text-muted fs-12 d-block mt-1">إن تُرك فارغاً يُستخدم بريد منشئ النسخة.</small>
                                    {errors.notify_email && <div className="invalid-feedback d-block">{errors.notify_email}</div>}
                                </div>
                                <div className="mb-0">
                                    <label className="form-label fw-semibold">رابط Webhook</label>
                                    <input
                                        type="url"
                                        name="webhook_url"
                                        className={cx('form-control form-input-enhanced', errors.webhook_url && 'is-invalid')}
                                        value={data.webhook_url}
                                        onChange={(e) => form.setData('webhook_url', e.target.value)}
                                        placeholder="https://hooks.slack.com/..."
                                    />
                                    <small className="text-muted fs-12 d-block mt-1">يُرسل POST عند اكتمال أو فشل النسخ.</small>
                                    {errors.webhook_url && <div className="invalid-feedback d-block">{errors.webhook_url}</div>}
                                </div>
                            </div>
                        </div>

                        <button type="submit" className="btn btn-primary btn-lg px-4" disabled={form.processing}>
                            <i className="ri-save-line me-1" /> حفظ الإعدادات
                        </button>
                    </div>

                    <div className="col-lg-4">
                        <div className="card custom-card form-card border-info mb-4">
                            <div className="card-body">
                                <h6 className="mb-3 fw-bold">
                                    <i className="ri-information-line me-1 text-info" /> روابط سريعة
                                </h6>
                                <ul className="list-unstyled mb-0 fs-13">
                                    <li className="mb-2">
                                        <AppLink to="admin.backups.index" className="text-decoration-none">
                                            <i className="ri-database-2-line me-1" /> النسخ الاحتياطية
                                        </AppLink>
                                    </li>
                                    <li className="mb-2">
                                        <AppLink to="admin.backups.create" className="text-decoration-none">
                                            <i className="ri-add-circle-line me-1" /> نسخة جديدة
                                        </AppLink>
                                    </li>
                                    <li className="mb-2">
                                        <AppLink to="admin.backup-schedules.index" className="text-decoration-none">
                                            <i className="ri-calendar-schedule-line me-1" /> الجدولة
                                        </AppLink>
                                    </li>
                                    <li>
                                        <AppLink to="admin.storage.index" className="text-decoration-none">
                                            <i className="ri-hard-drive-3-line me-1" /> أماكن التخزين
                                        </AppLink>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        {/* Was a <form> nested inside the settings form (invalid HTML: it submitted the outer form). */}
                        {can('backup-settings-edit') && (
                            <button type="button" className="btn btn-light border w-100" onClick={testWebhook}>
                                <i className="ri-link me-1" /> اختبار Webhook
                            </button>
                        )}
                    </div>
                </div>
            </form>
        </>
    );
}
