import { Link, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { AuthHeading } from '@/Layouts/AuthLayout';
import { TextField } from '@/Components/ui/Form';

export default function Login({ devLogin }: { devLogin: boolean }) {
    const form = useForm({
        email: devLogin ? 'admin@admin.com' : '',
        password: devLogin ? '123456789' : '',
        remember: false,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('login'), { onFinish: () => form.reset('password') });
    };

    return (
        <>
            <AuthHeading title="تسجيل الدخول" subtitle="ادخل إلى لوحة التحكم" />
            <form onSubmit={submit}>
                <TextField form={form} name="email" label="البريد الإلكتروني" type="email" autoComplete="username" placeholder="admin@example.com" dir="ltr" required autoFocus />
                <TextField form={form} name="password" label="كلمة المرور" type="password" autoComplete="current-password" placeholder="••••••••" required />

                <div className="d-flex align-items-center justify-content-between mb-4">
                    <div className="form-check mb-0">
                        <input id="remember" type="checkbox" className="form-check-input" checked={form.data.remember} onChange={(e) => form.setData('remember', e.target.checked)} />
                        <label htmlFor="remember" className="form-check-label">
                            تذكرني
                        </label>
                    </div>
                    <Link href={route('password.request')} className="text-primary small">
                        نسيت كلمة المرور؟
                    </Link>
                </div>

                <button type="submit" className="btn btn-primary w-100" disabled={form.processing}>
                    <i className="ri-login-box-line me-1" /> تسجيل الدخول
                </button>
            </form>

            {devLogin && (
                <button type="button" className="btn btn-outline-secondary w-100 mt-3" onClick={() => router.post(route('dev.login'))}>
                    <i className="ri-flashlight-line me-1" /> دخول سريع كمدير (بيئة التطوير فقط)
                </button>
            )}
        </>
    );
}
