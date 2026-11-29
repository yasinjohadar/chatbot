import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import Avatar from '@/Components/ui/Avatar';
import DataTable, { type Column } from '@/Components/ui/DataTable';
import FilterPanel, { SearchFilter, SelectFilter } from '@/Components/ui/FilterPanel';
import ConfirmModal from '@/Components/ui/ConfirmModal';
import { EmptyState, StatGrid } from '@/Components/ui/Cards';
import { TextField } from '@/Components/ui/Form';
import { useAuth } from '@/hooks/useAuth';
import { useFilters } from '@/hooks/useFilters';
import { useConfirmAction } from '@/hooks/useConfirmAction';
import type { Paginated } from '@/types';

export interface UserRow {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    photo_url: string | null;
    roles: string[];
    is_active: boolean;
    is_online: boolean;
    last_activity: string | null;
}

interface Props {
    users: Paginated<UserRow>;
    filters: { query?: string; status?: string; is_active?: string };
    stats: { total: number; active: number; online: number; students: number };
}

const dash = <span className="text-muted fs-12">—</span>;

export default function Index({ users, filters, stats }: Props) {
    const { user: me } = useAuth();
    const { values, set, reset, isFiltered } = useFilters('admin.users.index', {
        query: filters.query ?? '',
        status: filters.status ?? '',
        is_active: filters.is_active ?? '',
    });
    const remove = useConfirmAction<UserRow>();
    const toggle = useConfirmAction<UserRow>();
    const [passwordFor, setPasswordFor] = useState<UserRow | null>(null);
    const password = useForm({ password: '', password_confirmation: '' });

    const columns: Column<UserRow>[] = [
        {
            header: 'المستخدم',
            minWidth: 200,
            render: (u, i) => (
                <div className="d-flex align-items-center gap-2">
                    <Avatar name={u.name} src={u.photo_url} alt={i % 2 === 1} />
                    <div>
                        <AppLink to="admin.users.show" params={u.id} className="fw-bold row-title-link text-decoration-none d-block">
                            {u.name}
                        </AppLink>
                        {u.roles[0] && <span className="text-muted fs-11">{u.roles[0]}</span>}
                    </div>
                </div>
            ),
        },
        {
            header: 'البريد',
            minWidth: 220,
            render: (u) => (
                <span className="email-copy-wrap">
                    <span dir="ltr" className="text-primary">
                        {u.email}
                    </span>
                    <button type="button" className="copy-btn" title="نسخ" onClick={() => navigator.clipboard?.writeText(u.email)}>
                        <i className="ri-file-copy-line" />
                    </button>
                </span>
            ),
        },
        {
            header: 'الهاتف',
            minWidth: 140,
            render: (u) =>
                u.phone ? (
                    <a href={`https://wa.me/${u.phone.replace(/\D/g, '')}`} target="_blank" rel="noopener" className="text-success text-decoration-none d-inline-flex align-items-center gap-1">
                        <i className="ri-whatsapp-line" /> <span dir="ltr">{u.phone}</span>
                    </a>
                ) : (
                    dash
                ),
        },
        {
            header: 'آخر دخول',
            minWidth: 130,
            render: (u) =>
                u.last_activity ? (
                    <span className="meta-text">
                        <i className="ri-time-line" /> {u.last_activity}
                    </span>
                ) : (
                    dash
                ),
        },
        {
            header: 'الأدوار',
            minWidth: 110,
            render: (u) =>
                u.roles.length
                    ? u.roles.map((r) => (
                          <span key={r} className="badge-soft badge-soft-primary me-1">
                              {r}
                          </span>
                      ))
                    : dash,
        },
        {
            header: 'الاتصال',
            minWidth: 100,
            render: (u) => (
                <span className={`connection-status connection-status--${u.is_online ? 'online' : 'offline'}`}>
                    <span className="connection-status__dot" /> {u.is_online ? 'متصل' : 'غير متصل'}
                </span>
            ),
        },
        {
            header: 'التفعيل',
            minWidth: 110,
            render: (u) => (
                <label className={`activation-pill activation-pill--${u.is_active ? 'active' : 'inactive'} mb-0`}>
                    <input type="checkbox" className="toggle-status" checked={u.is_active} disabled={u.id === me?.id} onChange={() => toggle.open(u)} />
                    <i className="ri-shut-down-line" />
                    <span className="toggle-label">{u.is_active ? 'نشط' : 'غير نشط'}</span>
                </label>
            ),
        },
        {
            header: 'إجراء',
            minWidth: 110,
            render: (u) => (
                <div className="action-btn-group">
                    <AppLink to="admin.users.edit" params={u.id} className="action-btn action-btn--edit" title="تعديل">
                        <i className="ri-pencil-line" />
                    </AppLink>
                    <button type="button" className="action-btn" title="تغيير كلمة المرور" onClick={() => setPasswordFor(u)}>
                        <i className="ri-key-2-line" />
                    </button>
                    {u.id !== me?.id && (
                        <button type="button" className="action-btn action-btn--delete" title="حذف" onClick={() => remove.open(u)}>
                            <i className="ri-delete-bin-line" />
                        </button>
                    )}
                </div>
            ),
        },
    ];

    const closePassword = () => {
        setPasswordFor(null);
        password.reset();
        password.clearErrors();
    };

    return (
        <>
            <PageHeader
                title="كافة المستخدمين"
                pageTitle="قائمة المستخدمين"
                subtitle="إدارة حسابات المستخدمين والأدوار والصلاحيات"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'المستخدمون' }]}
                actions={
                    <AppLink to="admin.users.create" className="btn btn-link text-primary fw-bold text-decoration-none p-0">
                        <i className="ri-user-add-line me-1 fs-18" /> إنشاء مستخدم جديد
                    </AppLink>
                }
            />

            <StatGrid
                items={[
                    { variant: 'purple', icon: 'ri-group-line', label: 'إجمالي المستخدمين', value: stats.total, hint: 'كل الحسابات' },
                    { variant: 'green', icon: 'ri-checkbox-circle-line', label: 'مستخدمون نشطون', value: stats.active, hint: 'حسابات مفعلة' },
                    { variant: 'cyan', icon: 'ri-wifi-line', label: 'متصلون الآن', value: stats.online, hint: 'جلسات نشطة' },
                    { variant: 'orange', icon: 'ri-book-open-line', label: 'طلاب', value: stats.students, hint: 'دور student' },
                ]}
            />

            <FilterPanel title="تصفية المستخدمين" subtitle="ابحث أو فلتر حسب الحالة والتفعيل" onReset={reset}>
                <SearchFilter value={values.query} onChange={(v) => set('query', v, true)} placeholder="البحث بالاسم، البريد، أو الهاتف..." />
                <SelectFilter
                    label="الحالة"
                    allLabel="كل الحالات"
                    value={values.status}
                    onChange={(v) => set('status', v)}
                    options={[
                        { value: 'active', label: 'مفعل' },
                        { value: 'inactive', label: 'موقوف' },
                        { value: 'banned', label: 'محظور' },
                    ]}
                />
                <SelectFilter
                    label="الحالة النشطة"
                    allLabel="كل الحالات النشطة"
                    value={values.is_active}
                    onChange={(v) => set('is_active', v)}
                    options={[
                        { value: '1', label: 'نشط' },
                        { value: '0', label: 'غير نشط' },
                    ]}
                />
            </FilterPanel>

            <DataTable
                title="قائمة المستخدمين"
                rows={users}
                columns={columns}
                rowKey={(u) => u.id}
                empty={
                    <EmptyState
                        icon="ri-user-search-line"
                        title="لا توجد نتائج"
                        text="لم يتم العثور على مستخدمين مطابقين."
                        action={
                            isFiltered && (
                                <button type="button" className="btn btn-light border btn-sm" onClick={reset}>
                                    <i className="ri-refresh-line me-1" /> إعادة تعيين
                                </button>
                            )
                        }
                    />
                }
            />

            <ConfirmModal
                show={!!remove.target}
                onHide={remove.close}
                onConfirm={() => remove.run('delete', route('admin.users.destroy', remove.target!.id))}
                processing={remove.processing}
                title="تأكيد حذف المستخدم"
                message="لا يمكن التراجع عن هذا الإجراء. سيتم حذف حساب المستخدم وجميع البيانات المرتبطة به نهائياً."
                subject={remove.target?.name}
                subjectMeta={remove.target?.email}
                avatar={remove.target?.photo_url}
                avatarInitial={remove.target?.name.charAt(0).toUpperCase()}
                confirmText="نعم، احذف المستخدم"
            />

            <ConfirmModal
                show={!!toggle.target}
                onHide={toggle.close}
                onConfirm={() => toggle.run('post', route('admin.users.toggle-status', toggle.target!.id))}
                processing={toggle.processing}
                variant={toggle.target?.is_active ? 'warning' : 'success'}
                icon="ri-shut-down-line"
                title={toggle.target?.is_active ? 'تأكيد إلغاء تفعيل المستخدم' : 'تأكيد تفعيل المستخدم'}
                message={toggle.target?.is_active ? 'لن يتمكن المستخدم من الدخول إلى النظام.' : 'سيتمكن المستخدم من الدخول واستخدام النظام.'}
                subject={toggle.target?.name}
                subjectMeta={toggle.target?.email}
                avatar={toggle.target?.photo_url}
                avatarInitial={toggle.target?.name.charAt(0).toUpperCase()}
                confirmText={toggle.target?.is_active ? 'نعم، ألغِ التفعيل' : 'نعم، فعّل'}
            />

            <ConfirmModal
                show={!!passwordFor}
                onHide={closePassword}
                onConfirm={() => password.post(route('admin.users.update-password', passwordFor!.id), { preserveScroll: true, onSuccess: closePassword })}
                processing={password.processing}
                variant="warning"
                icon="ri-key-2-line"
                title="تعديل كلمة المرور"
                subject={passwordFor?.name}
                subjectMeta={passwordFor?.email}
                avatar={passwordFor?.photo_url}
                avatarInitial={passwordFor?.name.charAt(0).toUpperCase()}
                confirmText="حفظ كلمة المرور"
            >
                <div className="form-fields-panel text-start">
                    <TextField form={password} name="password" label="كلمة المرور الجديدة" type="password" autoComplete="new-password" minLength={8} />
                    <TextField form={password} name="password_confirmation" label="تأكيد كلمة المرور" type="password" autoComplete="new-password" minLength={8} />
                </div>
            </ConfirmModal>
        </>
    );
}
