import { Link, useForm } from '@inertiajs/react';
import { AuthHeading } from '@/Layouts/AuthLayout';
import { TextField } from '@/Components/ui/Form';

export default function ForgotPassword() {
    const form = useForm({ email: '' });

    return (
        <>
            <AuthHeading title="نسيت كلمة المرور" subtitle="أدخل بريدك وسنرسل لك رابط إعادة التعيين" icon="ri-lock-password-line" />
            <form onSubmit={(e) => (e.preventDefault(), form.post(route('password.email')))}>
                <TextField form={form} name="email" label="البريد الإلكتروني" type="email" dir="ltr" required autoFocus />
                <button type="submit" className="btn btn-primary w-100" disabled={form.processing}>
                    <i className="ri-mail-send-line me-1" /> إرسال رابط إعادة التعيين
                </button>
                <div className="text-center mt-3">
                    <Link href={route('login')} className="small">
                        العودة لتسجيل الدخول
                    </Link>
                </div>
            </form>
        </>
    );
}
