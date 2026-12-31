import { Link, router, useForm } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { AuthHeading } from '@/Layouts/AuthLayout';
import { cx } from '@/lib/format';

interface Props {
    /** One-click admin login, APP_ENV=local only. */
    devLogin: boolean;
    /** Demo account to pre-fill; null when LOGIN_DEMO_AUTOFILL is off. */
    demo: { email: string; password: string } | null;
}

export default function Login({ devLogin, demo }: Props) {
    const [showPassword, setShowPassword] = useState(false);
    const [demoLoading, setDemoLoading] = useState(false);
    const form = useForm({
        email: demo?.email ?? '',
        password: demo?.password ?? '',
        remember: false,
    });
    const { errors } = form;

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('login'), { onFinish: () => form.reset('password') });
    };

    const demoLogin = () => router.post(route('demo.login'), {}, { onStart: () => setDemoLoading(true), onFinish: () => setDemoLoading(false) });

    return (
        <>
            <AuthHeading title="تسجيل الدخول" subtitle="أدخل بريدك وكلمة المرور للوصول إلى لوحة التحكم." />

            {demo && (
                <button type="button" className="btn btn-success w-100 mb-4" disabled={demoLoading} onClick={demoLogin}>
                    {demoLoading ? <span className="spinner-border spinner-border-sm me-2" aria-hidden="true" /> : <i className="ri-flashlight-line me-2" aria-hidden="true" />}
                    دخول سريع بالحساب التجريبي
                </button>
            )}

            <form onSubmit={submit}>
                <div className="mb-3">
                    <label htmlFor="email" className="form-label fw-semibold">
                        البريد الإلكتروني
                    </label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        dir="ltr"
                        autoComplete="username"
                        required
                        autoFocus={!demo}
                        className={cx('form-control form-input-enhanced', errors.email && 'is-invalid')}
                        aria-invalid={!!errors.email}
                        aria-describedby={errors.email ? 'email-error' : undefined}
                        value={form.data.email}
                        onChange={(e) => form.setData('email', e.target.value)}
                    />
                    {errors.email && (
                        <div id="email-error" className="invalid-feedback d-block" role="alert">
                            {errors.email}
                        </div>
                    )}
                </div>

                <div className="mb-3">
                    <label htmlFor="password" className="form-label fw-semibold">
                        كلمة المرور
                    </label>
                    <div className="auth-password" dir="ltr">
                        <input
                            id="password"
                            name="password"
                            type={showPassword ? 'text' : 'password'}
                            autoComplete="current-password"
                            required
                            className={cx('form-control form-input-enhanced', errors.password && 'is-invalid')}
                            aria-invalid={!!errors.password}
                            aria-describedby={errors.password ? 'password-error' : undefined}
                            value={form.data.password}
                            onChange={(e) => form.setData('password', e.target.value)}
                        />
                        <button type="button" aria-label={showPassword ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور'} onClick={() => setShowPassword(!showPassword)}>
                            <i className={showPassword ? 'ri-eye-off-line' : 'ri-eye-line'} />
                        </button>
                    </div>
                    {errors.password && (
                        <div id="password-error" className="invalid-feedback d-block" role="alert">
                            {errors.password}
                        </div>
                    )}
                </div>

                <div className="d-flex align-items-center justify-content-between mb-4">
                    <div className="form-check mb-0">
                        <input id="remember" type="checkbox" className="form-check-input" checked={form.data.remember} onChange={(e) => form.setData('remember', e.target.checked)} />
                        <label htmlFor="remember" className="form-check-label">
                            تذكرني
                        </label>
                    </div>
                    <Link href={route('password.request')} className="text-primary">
                        نسيت كلمة المرور؟
                    </Link>
                </div>

                <button type="submit" className="btn btn-primary w-100" disabled={form.processing}>
                    {form.processing && <span className="spinner-border spinner-border-sm me-2" aria-hidden="true" />}
                    تسجيل الدخول
                </button>
            </form>

            {devLogin && (
                <button type="button" className="btn btn-link w-100 mt-2" onClick={() => router.post(route('dev.login'))}>
                    دخول سريع كمدير (بيئة التطوير فقط)
                </button>
            )}
        </>
    );
}
