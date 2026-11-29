import { Link, useForm } from '@inertiajs/react';
import { AuthHeading } from '@/Layouts/AuthLayout';
import { TextField } from '@/Components/ui/Form';

export default function Register() {
    const form = useForm({ name: '', email: '', password: '', password_confirmation: '' });

    return (
        <>
            <AuthHeading title="إنشاء حساب" icon="ri-user-add-line" />
            <form onSubmit={(e) => (e.preventDefault(), form.post(route('register'), { onFinish: () => form.reset('password', 'password_confirmation') }))}>
                <TextField form={form} name="name" label="الاسم" autoComplete="name" required autoFocus />
                <TextField form={form} name="email" label="البريد الإلكتروني" type="email" dir="ltr" autoComplete="username" required />
                <TextField form={form} name="password" label="كلمة المرور" type="password" autoComplete="new-password" required />
                <TextField form={form} name="password_confirmation" label="تأكيد كلمة المرور" type="password" autoComplete="new-password" required />
                <button type="submit" className="btn btn-primary w-100" disabled={form.processing}>
                    إنشاء الحساب
                </button>
                <div className="text-center mt-3">
                    <Link href={route('login')} className="small">
                        لديك حساب؟ سجّل الدخول
                    </Link>
                </div>
            </form>
        </>
    );
}
