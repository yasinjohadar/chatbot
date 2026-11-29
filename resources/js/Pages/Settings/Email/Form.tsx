import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { useToasts } from '@/Components/ui/Toasts';
import { http, HttpError } from '@/lib/http';
import { cx } from '@/lib/format';

interface ProviderPreset {
    name: string;
    mail_host: string;
    mail_port: number;
    mail_encryption: string;
}

interface EditableSetting {
    id: number;
    provider: string | null;
    mail_host: string;
    mail_port: number;
    mail_username: string;
    mail_encryption: string;
    mail_from_address: string;
    mail_from_name: string;
    is_active: boolean;
}

interface Props {
    providers: Record<string, ProviderPreset>;
    emailSetting?: EditableSetting;
    defaultFromName?: string;
}

/** Create and edit share this page (were admin/settings/email/{create,edit}.blade.php). */
export default function Form({ providers, emailSetting, defaultFromName = '' }: Props) {
    const editing = !!emailSetting;
    const form = useForm({
        provider: emailSetting?.provider ?? '',
        mail_host: emailSetting?.mail_host ?? '',
        mail_port: String(emailSetting?.mail_port ?? 587),
        mail_encryption: emailSetting?.mail_encryption ?? 'tls',
        mail_username: emailSetting?.mail_username ?? '',
        mail_password: '',
        mail_from_address: emailSetting?.mail_from_address ?? '',
        mail_from_name: emailSetting?.mail_from_name ?? defaultFromName,
    });
    const [showPassword, setShowPassword] = useState(false);
    const [testing, setTesting] = useState(false);
    const toasts = useToasts();

    const changeProvider = (provider: string) => {
        // Presets fill host/port/encryption (was a fetch to admin.settings.email.provider.preset).
        const preset = provider && provider !== 'custom' ? providers[provider] : undefined;
        form.setData((data) => ({
            ...data,
            provider,
            ...(preset ? { mail_host: preset.mail_host || '', mail_port: String(preset.mail_port || 587), mail_encryption: preset.mail_encryption || 'tls' } : {}),
        }));
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.put(route('admin.settings.email.update', emailSetting.id));
        } else {
            form.post(route('admin.settings.email.store'));
        }
    };

    const testConnectionBeforeSave = async () => {
        const d = form.data;
        if (!d.mail_host || !d.mail_port || !d.mail_username || (!editing && !d.mail_password) || !d.mail_from_address) {
            alert('يرجى ملء جميع الحقول المطلوبة قبل الاختبار');
            return;
        }

        const testEmail = prompt('أدخل البريد الإلكتروني لإرسال بريد اختباري إليه:', d.mail_from_address);
        if (!testEmail) return;

        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(testEmail)) {
            alert('يرجى إدخال بريد إلكتروني صحيح');
            return;
        }

        // Editing without a new password: test the saved configuration.
        const [url, body] =
            editing && !d.mail_password
                ? [route('admin.settings.email.test', emailSetting.id), { test_email: testEmail }]
                : [
                      route('admin.settings.email.test-temp'),
                      {
                          mail_host: d.mail_host,
                          mail_port: d.mail_port,
                          mail_username: d.mail_username,
                          mail_password: d.mail_password,
                          mail_encryption: d.mail_encryption,
                          mail_from_address: d.mail_from_address,
                          mail_from_name: d.mail_from_name || 'Test',
                          test_email: testEmail,
                      },
                  ];

        setTesting(true);
        try {
            const result = await http.post<{ success: boolean; message?: string }>(url, body);
            toasts.push(result.success ? 'success' : 'error', result.message || (result.success ? '' : 'فشل الاختبار'));
        } catch (error) {
            if (error instanceof HttpError && error.data && typeof error.data === 'object' && 'message' in error.data) {
                toasts.push('error', String((error.data as { message: unknown }).message) || 'فشل الاختبار');
            } else {
                console.error('Error:', error);
                alert('❌ حدث خطأ أثناء اختبار الاتصال');
            }
        } finally {
            setTesting(false);
        }
    };

    const invalid = (name: keyof typeof form.data) => form.errors[name] && 'is-invalid';
    const feedback = (name: keyof typeof form.data) => form.errors[name] && <div className="invalid-feedback">{form.errors[name]}</div>;

    const title = editing ? 'تعديل إعدادات البريد الإلكتروني' : 'إضافة إعدادات بريد إلكتروني جديدة';

    return (
        <>
            {toasts.container}

            <PageHeader
                title={title}
                pageTitle={editing ? 'تعديل إعدادات البريد الإلكتروني' : 'إضافة إعدادات بريد إلكتروني'}
                subtitle={editing ? 'تحديث تكوين SMTP' : 'تكوين SMTP لإرسال البريد الإلكتروني'}
                breadcrumbs={[
                    { label: 'لوحة التحكم', to: 'admin.dashboard' },
                    { label: 'الإعدادات' },
                    { label: 'البريد', to: 'admin.settings.email.index' },
                    { label: editing ? 'تعديل' : 'إضافة' },
                ]}
                actions={
                    <AppLink to="admin.settings.email.index" className="btn btn-light border btn-wave">
                        <i className="ri-arrow-right-line me-1" /> رجوع
                    </AppLink>
                }
            />

            <form onSubmit={submit} id="emailSettingsForm">
                <div className="row g-4">
                    <div className="col-lg-8">
                        <div className="card custom-card form-card mb-4">
                            <div className="card-header">
                                <h6 className="mb-0 fw-semibold fs-15">
                                    <i className="ri-mail-settings-line me-1 text-primary" /> اختر المزود
                                </h6>
                            </div>
                            <div className="card-body">
                                <label className="form-label fw-semibold">
                                    مزود البريد <span className="text-danger">*</span>
                                </label>
                                <select name="provider" id="provider" className={cx('form-select form-input-enhanced', invalid('provider'))} required value={form.data.provider} onChange={(e) => changeProvider(e.target.value)}>
                                    <option value="">-- اختر المزود --</option>
                                    {Object.entries(providers).map(([key, provider]) => (
                                        <option key={key} value={key}>
                                            {provider.name}
                                        </option>
                                    ))}
                                </select>
                                {feedback('provider')}
                                {!editing && <small className="text-muted fs-12 d-block mt-2">اختر Gmail أو Outlook للحصول على إعدادات جاهزة، أو "إعدادات مخصصة" للتكوين اليدوي</small>}
                            </div>
                        </div>

                        <div className="card custom-card form-card mb-4">
                            <div className="card-header">
                                <h6 className="mb-0 fw-semibold fs-15">
                                    <i className="ri-server-line me-1 text-primary" /> إعدادات SMTP
                                </h6>
                            </div>
                            <div className="card-body">
                                <div className="mb-3">
                                    <label className="form-label fw-semibold">
                                        SMTP Host <span className="text-danger">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        name="mail_host"
                                        id="mail_host"
                                        className={cx('form-control form-input-enhanced', invalid('mail_host'))}
                                        value={form.data.mail_host}
                                        onChange={(e) => form.setData('mail_host', e.target.value)}
                                        placeholder={editing ? undefined : 'smtp.gmail.com'}
                                        dir="ltr"
                                        required
                                    />
                                    {feedback('mail_host')}
                                </div>

                                <div className="row g-3 mb-3">
                                    <div className="col-md-4">
                                        <label className="form-label fw-semibold">
                                            Port <span className="text-danger">*</span>
                                        </label>
                                        <input
                                            type="number"
                                            name="mail_port"
                                            id="mail_port"
                                            className={cx('form-control form-input-enhanced', invalid('mail_port'))}
                                            value={form.data.mail_port}
                                            onChange={(e) => form.setData('mail_port', e.target.value)}
                                            placeholder={editing ? undefined : '587'}
                                            required
                                        />
                                        {feedback('mail_port')}
                                        {!editing && <small className="text-muted fs-12">587 (TLS), 465 (SSL), 25</small>}
                                    </div>
                                    <div className="col-md-8">
                                        <label className="form-label fw-semibold">
                                            التشفير <span className="text-danger">*</span>
                                        </label>
                                        <select
                                            name="mail_encryption"
                                            id="mail_encryption"
                                            className={cx('form-select form-input-enhanced', invalid('mail_encryption'))}
                                            required
                                            value={form.data.mail_encryption}
                                            onChange={(e) => form.setData('mail_encryption', e.target.value)}
                                        >
                                            <option value="tls">TLS (موصى به)</option>
                                            <option value="ssl">SSL</option>
                                            <option value="none">بدون تشفير</option>
                                        </select>
                                        {feedback('mail_encryption')}
                                    </div>
                                </div>

                                <div className="mb-3">
                                    <label className="form-label fw-semibold">
                                        اسم المستخدم/البريد <span className="text-danger">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        name="mail_username"
                                        id="mail_username"
                                        className={cx('form-control form-input-enhanced', invalid('mail_username'))}
                                        value={form.data.mail_username}
                                        onChange={(e) => form.setData('mail_username', e.target.value)}
                                        placeholder={editing ? undefined : 'your-email@gmail.com'}
                                        dir="ltr"
                                        required
                                    />
                                    {feedback('mail_username')}
                                </div>

                                <div className="mb-0">
                                    <label className="form-label fw-semibold">
                                        كلمة المرور {!editing && <span className="text-danger">*</span>}
                                    </label>
                                    <div className="password-input-wrap">
                                        <input
                                            type={showPassword ? 'text' : 'password'}
                                            name="mail_password"
                                            id="mail_password"
                                            className={cx('form-control form-input-enhanced', invalid('mail_password'))}
                                            value={form.data.mail_password}
                                            onChange={(e) => form.setData('mail_password', e.target.value)}
                                            placeholder={editing ? 'اتركه فارغاً للاحتفاظ بكلمة المرور الحالية' : '••••••••'}
                                            required={!editing}
                                        />
                                        <button type="button" className="password-toggle-btn" data-target="mail_password" aria-label="إظهار كلمة المرور" onClick={() => setShowPassword((v) => !v)}>
                                            <i className={showPassword ? 'ri-eye-off-line' : 'ri-eye-line'} />
                                        </button>
                                    </div>
                                    {form.errors.mail_password && <div className="invalid-feedback d-block">{form.errors.mail_password}</div>}
                                    {editing ? (
                                        <small className="text-muted fs-12 d-block mt-2">اترك الحقل فارغاً للاحتفاظ بكلمة المرور الحالية</small>
                                    ) : (
                                        <div className="form-hint-banner">
                                            <i className="ri-information-line" />
                                            <div>
                                                <strong>ملاحظة لـ Gmail:</strong> يجب استخدام App Password وليس كلمة مرور حسابك.{' '}
                                                <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener">
                                                    إنشاء App Password
                                                </a>
                                            </div>
                                        </div>
                                    )}
                                </div>
                            </div>
                        </div>

                        <div className="card custom-card form-card">
                            <div className="card-header">
                                <h6 className="mb-0 fw-semibold fs-15">
                                    <i className="ri-mail-send-line me-1 text-primary" /> إعدادات البريد المرسل
                                </h6>
                            </div>
                            <div className="card-body">
                                <div className="mb-3">
                                    <label className="form-label fw-semibold">
                                        البريد المرسل <span className="text-danger">*</span>
                                    </label>
                                    <input
                                        type="email"
                                        name="mail_from_address"
                                        id="mail_from_address"
                                        className={cx('form-control form-input-enhanced', invalid('mail_from_address'))}
                                        value={form.data.mail_from_address}
                                        onChange={(e) => form.setData('mail_from_address', e.target.value)}
                                        placeholder={editing ? undefined : 'noreply@example.com'}
                                        dir="ltr"
                                        required
                                    />
                                    {feedback('mail_from_address')}
                                    {!editing && <small className="text-muted fs-12">البريد الذي سيظهر كمرسل</small>}
                                </div>
                                <div className="mb-0">
                                    <label className="form-label fw-semibold">
                                        اسم المرسل <span className="text-danger">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        name="mail_from_name"
                                        id="mail_from_name"
                                        className={cx('form-control form-input-enhanced', invalid('mail_from_name'))}
                                        value={form.data.mail_from_name}
                                        onChange={(e) => form.setData('mail_from_name', e.target.value)}
                                        required
                                    />
                                    {feedback('mail_from_name')}
                                    {!editing && <small className="text-muted fs-12">الاسم الذي سيظهر كمرسل</small>}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div className="col-lg-4">
                        <div className="sidebar-sticky">
                            {editing && emailSetting.is_active && (
                                <div className="preview-success-banner mb-4">
                                    <i className="ri-checkbox-circle-line" />
                                    <span>
                                        هذه الإعدادات <strong>نشطة حالياً</strong> في النظام
                                    </span>
                                </div>
                            )}

                            <div className="card custom-card form-card sidebar-tip-card mb-4">
                                <div className="card-header">
                                    <h6 className="mb-0 fw-semibold fs-15">
                                        <i className="ri-lightbulb-line me-1 text-primary" /> نصائح سريعة
                                    </h6>
                                </div>
                                <div className="card-body">
                                    <ul className="sidebar-tip-list">
                                        {(editing
                                            ? ['اختبر بعد أي تغيير في SMTP', 'بدون كلمة مرور جديدة يُستخدم المحفوظ', 'Gmail: App Password مطلوب']
                                            : ['استخدم TLS على المنفذ 587 للأمان', 'Gmail يتطلب App Password مع 2FA', 'اختبر الاتصال قبل الحفظ', 'تأكد من تطابق البريد المرسل مع حساب SMTP']
                                        ).map((tip) => (
                                            <li key={tip}>
                                                <i className="ri-check-line" /> {tip}
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            </div>

                            <div className="card custom-card form-card sidebar-submit-card">
                                <div className="card-body d-grid gap-2">
                                    <button type="button" className="btn btn-light border" id={editing ? undefined : 'testConnectionBtn'} disabled={testing} onClick={testConnectionBeforeSave}>
                                        {testing ? (
                                            <>
                                                <i className="ri-loader-4-line ri-spin me-1" /> جاري الاختبار...
                                            </>
                                        ) : (
                                            <>
                                                <i className="ri-test-tube-line me-1" /> اختبار الاتصال
                                            </>
                                        )}
                                    </button>
                                    <button type="submit" className="btn btn-primary" disabled={form.processing}>
                                        <i className="ri-save-line me-1" /> {editing ? 'حفظ التغييرات' : 'حفظ الإعدادات'}
                                    </button>
                                    <AppLink to="admin.settings.email.index" className="btn btn-light border">
                                        <i className="ri-close-line me-1" /> إلغاء
                                    </AppLink>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </>
    );
}
