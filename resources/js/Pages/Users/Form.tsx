import { useForm } from '@inertiajs/react';
import { useMemo } from 'react';
import PageHeader from '@/Components/ui/PageHeader';
import { FormCard } from '@/Components/ui/Cards';
import { BackButton, FormActions, SelectField, SwitchField, TextField } from '@/Components/ui/Form';
import { initial } from '@/lib/format';

interface EditableUser {
    id: number;
    name: string;
    username: string | null;
    email: string;
    phone: string | null;
    status: string;
    is_active: boolean;
    photo_url: string | null;
    roles: string[];
}

interface Props {
    roles: string[];
    user?: EditableUser;
}

const STATUS_OPTIONS = [
    { value: 'active', label: 'نشط' },
    { value: 'inactive', label: 'غير نشط' },
    { value: 'banned', label: 'محظور' },
];

/** Create and edit share this page; `user` is present when editing. */
export default function Form({ roles, user }: Props) {
    const editing = !!user;
    const form = useForm({
        _method: editing ? 'put' : 'post',
        name: user?.name ?? '',
        username: user?.username ?? '',
        email: user?.email ?? '',
        phone: user?.phone ?? '',
        password: '',
        password_confirmation: '',
        status: user?.status ?? 'active',
        is_active: user?.is_active ?? true,
        roles: user?.roles ?? ([] as string[]),
        photo: null as File | null,
    });

    const preview = useMemo(() => (form.data.photo ? URL.createObjectURL(form.data.photo) : user?.photo_url), [form.data.photo, user?.photo_url]);

    const toggleRole = (role: string) =>
        form.setData('roles', form.data.roles.includes(role) ? form.data.roles.filter((r) => r !== role) : [...form.data.roles, role]);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        // POST + _method so the photo can be sent as multipart on update too.
        form.post(editing ? route('admin.users.update', user.id) : route('admin.users.store'), { forceFormData: true });
    };

    const title = editing ? 'تعديل المستخدم' : 'إنشاء مستخدم جديد';

    return (
        <>
            <PageHeader
                title={title}
                subtitle={editing ? user.name : 'أضف حساباً جديداً وحدّد أدواره وصلاحياته'}
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'المستخدمون', to: 'admin.users.index' }, { label: title }]}
                actions={<BackButton to="admin.users.index" />}
            />

            <form onSubmit={submit}>
                <div className="row g-4">
                    <div className="col-lg-4 order-lg-2">
                        <FormCard title="صورة المستخدم" icon="ri-image-line">
                            <div className="user-avatar-upload-wrap">
                                <div className="user-avatar-preview-wrap">
                                    {preview ? <img className="user-avatar-preview" src={preview} alt="" /> : <span className="user-avatar-initial">{initial(form.data.name)}</span>}
                                </div>
                                <label htmlFor="photo-input" className="user-avatar-upload-btn">
                                    <i className="ri-camera-line" /> اختر صورة
                                </label>
                                <input type="file" id="photo-input" accept="image/*" onChange={(e) => form.setData('photo', e.target.files?.[0] ?? null)} />
                            </div>
                            {form.errors.photo && <div className="text-danger small mt-2 text-center">{form.errors.photo}</div>}
                        </FormCard>

                        <FormCard title="حالة الحساب" icon="ri-shield-check-line">
                            <SelectField form={form} name="status" label="حالة المستخدم" options={STATUS_OPTIONS} />
                            <SwitchField form={form} name="is_active" label="تفعيل الحساب" hint="عند التفعيل يمكن للمستخدم تسجيل الدخول فوراً." />
                        </FormCard>
                    </div>

                    <div className="col-lg-8 order-lg-1">
                        <FormCard title="المعلومات الأساسية" icon="ri-user-line">
                            <div className="row g-3">
                                <TextField form={form} name="name" label="الاسم الكامل" placeholder="الاسم الكامل" required col="col-md-6" />
                                <TextField form={form} name="username" label="اسم المستخدم" placeholder="username" col="col-md-6" />
                                <TextField form={form} name="email" label="البريد الإلكتروني" type="email" placeholder="email@example.com" dir="ltr" required col="col-md-6" />
                                <TextField form={form} name="phone" label="رقم الهاتف" type="tel" placeholder="+963..." dir="ltr" col="col-md-6" />
                            </div>
                        </FormCard>

                        <FormCard title="كلمة المرور" icon="ri-lock-password-line">
                            <div className="row g-3">
                                <TextField form={form} name="password" label="كلمة المرور" type="password" placeholder="••••••••" autoComplete="new-password" required={!editing} col="col-md-6" hint={editing ? 'اتركها فارغة للإبقاء على كلمة المرور الحالية.' : undefined} />
                                <TextField form={form} name="password_confirmation" label="تأكيد كلمة المرور" type="password" placeholder="••••••••" autoComplete="new-password" required={!editing} col="col-md-6" />
                            </div>
                        </FormCard>

                        <FormCard title="الأدوار" icon="ri-shield-user-line">
                            <div className="role-check-grid">
                                {roles.map((role) => (
                                    <label key={role} className="role-check-chip">
                                        <input type="checkbox" checked={form.data.roles.includes(role)} onChange={() => toggleRole(role)} />
                                        <span>
                                            <i className="ri-user-settings-line" /> {role}
                                        </span>
                                    </label>
                                ))}
                            </div>
                            {form.errors.roles && <div className="invalid-feedback d-block">{form.errors.roles}</div>}
                            <p className="text-muted fs-12 mb-0 mt-2">يمكن اختيار أكثر من دور للمستخدم.</p>
                        </FormCard>
                    </div>
                </div>

                <FormActions cancelTo="admin.users.index" processing={form.processing} label="حفظ بيانات المستخدم" />
            </form>
        </>
    );
}
