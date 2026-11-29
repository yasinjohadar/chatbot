import { useForm } from '@inertiajs/react';
import { AuthHeading } from '@/Layouts/AuthLayout';
import { TextField } from '@/Components/ui/Form';

export default function ConfirmPassword() {
    const form = useForm({ password: '' });

    return (
        <>
            <AuthHeading title="تأكيد كلمة المرور" subtitle="هذه منطقة محمية، أكد كلمة المرور للمتابعة" icon="ri-lock-line" />
            <form onSubmit={(e) => (e.preventDefault(), form.post(route('password.confirm'), { onFinish: () => form.reset('password') }))}>
                <TextField form={form} name="password" label="كلمة المرور" type="password" autoComplete="current-password" required autoFocus />
                <button type="submit" className="btn btn-primary w-100" disabled={form.processing}>
                    تأكيد
                </button>
            </form>
        </>
    );
}
