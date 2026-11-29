import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import PageHeader from '@/Components/ui/PageHeader';
import { FormCard, } from '@/Components/ui/Cards';
import { TextField } from '@/Components/ui/Form';
import ConfirmModal from '@/Components/ui/ConfirmModal';

export default function Edit({ user }: { user: { name: string; email: string } }) {
    const profile = useForm(user);
    const password = useForm({ current_password: '', password: '', password_confirmation: '' });
    const deletion = useForm({ password: '' });
    const [confirmDelete, setConfirmDelete] = useState(false);

    return (
        <>
            <PageHeader title="الملف الشخصي" breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'الملف الشخصي' }]} />

            <div className="row g-4">
                <div className="col-lg-6">
                    <form onSubmit={(e) => (e.preventDefault(), profile.patch(route('profile.update'), { preserveScroll: true }))}>
                        <FormCard title="المعلومات الشخصية" icon="ri-user-line">
                            <TextField form={profile} name="name" label="الاسم" required />
                            <TextField form={profile} name="email" label="البريد الإلكتروني" type="email" dir="ltr" required />
                            <button type="submit" className="btn btn-primary" disabled={profile.processing}>
                                <i className="ri-save-line me-1" /> حفظ
                            </button>
                        </FormCard>
                    </form>
                </div>

                <div className="col-lg-6">
                    <form onSubmit={(e) => (e.preventDefault(), password.put(route('password.update'), { preserveScroll: true, onSuccess: () => password.reset() }))}>
                        <FormCard title="تغيير كلمة المرور" icon="ri-lock-password-line">
                            <TextField form={password} name="current_password" label="كلمة المرور الحالية" type="password" autoComplete="current-password" required />
                            <TextField form={password} name="password" label="كلمة المرور الجديدة" type="password" autoComplete="new-password" required />
                            <TextField form={password} name="password_confirmation" label="تأكيد كلمة المرور" type="password" autoComplete="new-password" required />
                            <button type="submit" className="btn btn-primary" disabled={password.processing}>
                                <i className="ri-save-line me-1" /> تحديث كلمة المرور
                            </button>
                        </FormCard>
                    </form>
                </div>

                <div className="col-12">
                    <FormCard title="حذف الحساب" icon="ri-delete-bin-line">
                        <p className="text-muted">عند حذف حسابك ستُحذف جميع بياناته نهائياً.</p>
                        <button type="button" className="btn btn-danger" onClick={() => setConfirmDelete(true)}>
                            حذف الحساب
                        </button>
                    </FormCard>
                </div>
            </div>

            <ConfirmModal
                show={confirmDelete}
                onHide={() => (setConfirmDelete(false), deletion.reset())}
                onConfirm={() => deletion.delete(route('profile.destroy'), { preserveScroll: true, onSuccess: () => setConfirmDelete(false) })}
                title="حذف الحساب نهائياً"
                message="أدخل كلمة المرور لتأكيد حذف حسابك."
                confirmText="نعم، احذف حسابي"
                processing={deletion.processing}
            >
                <TextField form={deletion} name="password" label="كلمة المرور" type="password" autoComplete="current-password" />
            </ConfirmModal>
        </>
    );
}
