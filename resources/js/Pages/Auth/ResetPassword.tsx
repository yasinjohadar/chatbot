import { useForm } from '@inertiajs/react';
import { AuthHeading } from '@/Layouts/AuthLayout';
import { TextField } from '@/Components/ui/Form';

export default function ResetPassword({ email, token }: { email: string; token: string }) {
    const form = useForm({ token, email, password: '', password_confirmation: '' });

    return (
        <>
            <AuthHeading title="إعادة تعيين كلمة المرور" icon="ri-lock-password-line" />
            <form onSubmit={(e) => (e.preventDefault(), form.post(route('password.store'), { onFinish: () => form.reset('password', 'password_confirmation') }))}>
                <TextField form={form} name="email" label="البريد الإلكتروني" type="email" dir="ltr" autoComplete="username" required />
                <TextField form={form} name="password" label="كلمة المرور الجديدة" type="password" autoComplete="new-password" required autoFocus />
                <TextField form={form} name="password_confirmation" label="تأكيد كلمة المرور" type="password" autoComplete="new-password" required />
                <button type="submit" className="btn btn-primary w-100" disabled={form.processing}>
                    <i className="ri-save-line me-1" /> حفظ كلمة المرور
                </button>
            </form>
        </>
    );
}
