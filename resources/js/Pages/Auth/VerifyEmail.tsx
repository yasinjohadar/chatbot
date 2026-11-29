import { Link, useForm, usePage } from '@inertiajs/react';
import { AuthHeading } from '@/Layouts/AuthLayout';

export default function VerifyEmail() {
    const { flash } = usePage().props;
    const form = useForm({});

    return (
        <>
            <AuthHeading title="تأكيد البريد الإلكتروني" subtitle="أرسلنا رابط التأكيد إلى بريدك. لم يصلك؟ أعد الإرسال." icon="ri-mail-check-line" />
            {flash.status === 'verification-link-sent' && <div className="alert alert-success">تم إرسال رابط تأكيد جديد إلى بريدك.</div>}
            <form onSubmit={(e) => (e.preventDefault(), form.post(route('verification.send')))}>
                <button type="submit" className="btn btn-primary w-100" disabled={form.processing}>
                    إعادة إرسال رابط التأكيد
                </button>
            </form>
            <div className="text-center mt-3">
                <Link href={route('logout')} method="post" as="button" className="btn btn-link small">
                    تسجيل الخروج
                </Link>
            </div>
        </>
    );
}
