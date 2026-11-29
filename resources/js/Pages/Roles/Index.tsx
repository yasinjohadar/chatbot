import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import Avatar from '@/Components/ui/Avatar';
import DataTable, { type Column } from '@/Components/ui/DataTable';
import FilterPanel, { SearchFilter } from '@/Components/ui/FilterPanel';
import ConfirmModal from '@/Components/ui/ConfirmModal';
import { EmptyState, StatGrid } from '@/Components/ui/Cards';
import { useFilters } from '@/hooks/useFilters';
import { useConfirmAction } from '@/hooks/useConfirmAction';
import { formatNumber } from '@/lib/format';
import type { Paginated } from '@/types';

interface RoleRow {
    id: number;
    name: string;
    permissions_count: number;
    users_count: number;
}

interface Props {
    roles: Paginated<RoleRow>;
    filters: { query?: string };
    stats: { total: number; permissions: number; assigned_permissions: number; users: number };
}

export default function Index({ roles, filters, stats }: Props) {
    const { values, set, reset, isFiltered } = useFilters('admin.roles.index', { query: filters.query ?? '' });
    const remove = useConfirmAction<RoleRow>();

    const columns: Column<RoleRow>[] = [
        {
            header: 'اسم الدور',
            minWidth: 220,
            render: (r, i) => (
                <div className="d-flex align-items-center gap-2">
                    <Avatar name={r.name} alt={i % 2 === 1} />
                    <div>
                        <AppLink to="admin.roles.edit" params={r.id} className="fw-bold row-title-link text-decoration-none d-block">
                            {r.name}
                        </AppLink>
                        <span className="text-muted fs-11">دور نظام</span>
                    </div>
                </div>
            ),
        },
        {
            header: 'الصلاحيات',
            minWidth: 130,
            render: (r) => (
                <span className="badge-soft badge-soft-primary">
                    <i className="ri-lock-line me-1" />
                    {formatNumber(r.permissions_count)}
                </span>
            ),
        },
        {
            header: 'المستخدمون',
            minWidth: 130,
            render: (r) => (
                <span className="badge-soft badge-soft-info">
                    <i className="ri-user-line me-1" />
                    {formatNumber(r.users_count)}
                </span>
            ),
        },
        {
            header: 'إجراء',
            minWidth: 120,
            render: (r) => (
                <div className="action-btn-group">
                    <AppLink to="admin.roles.edit" params={r.id} className="action-btn action-btn--edit" title="تعديل">
                        <i className="ri-pencil-line" />
                    </AppLink>
                    <button type="button" className="action-btn action-btn--delete" title="حذف" onClick={() => remove.open(r)}>
                        <i className="ri-delete-bin-line" />
                    </button>
                </div>
            ),
        },
    ];

    return (
        <>
            <PageHeader
                title="جدول الأدوار"
                subtitle="إدارة أدوار النظام والصلاحيات المرتبطة بها"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'الأدوار' }]}
                actions={
                    <AppLink to="admin.roles.create" className="btn btn-link text-primary fw-bold text-decoration-none p-0">
                        <i className="ri-shield-user-line me-1 fs-18" /> إضافة دور جديد
                    </AppLink>
                }
            />

            <StatGrid
                items={[
                    { variant: 'purple', icon: 'ri-shield-user-line', label: 'إجمالي الأدوار', value: stats.total, hint: 'أدوار مسجّلة في النظام', col: 'col-sm-6 col-xl-4' },
                    { variant: 'green', icon: 'ri-lock-unlock-line', label: 'الصلاحيات المُعيَّنة', value: stats.assigned_permissions, hint: `${formatNumber(stats.permissions)} صلاحية متاحة`, col: 'col-sm-6 col-xl-4' },
                    { variant: 'cyan', icon: 'ri-group-line', label: 'المستخدمون المُعيَّنون', value: stats.users, hint: 'عبر جميع الأدوار', col: 'col-sm-6 col-xl-4' },
                ]}
            />

            <FilterPanel title="تصفية الأدوار" subtitle="ابحث عن دور بالاسم" onReset={reset}>
                <SearchFilter value={values.query} onChange={(v) => set('query', v, true)} placeholder="البحث باسم الدور..." col="col-lg-6" />
            </FilterPanel>

            <DataTable
                title="قائمة الأدوار"
                rows={roles}
                columns={columns}
                rowKey={(r) => r.id}
                empty={
                    isFiltered ? (
                        <EmptyState icon="ri-shield-line" title="لا توجد نتائج" text="لم يتم العثور على أدوار مطابقة." />
                    ) : (
                        <EmptyState icon="ri-shield-line" title="لا توجد أدوار" text="ابدأ بإنشاء أول دور." />
                    )
                }
            />

            <ConfirmModal
                show={!!remove.target}
                onHide={remove.close}
                onConfirm={() => remove.run('delete', route('admin.roles.destroy', remove.target!.id))}
                processing={remove.processing}
                title="تأكيد حذف الدور"
                message="سيفقد المستخدمون المرتبطون بهذا الدور صلاحياته. لا يمكن التراجع."
                subject={remove.target?.name}
                avatarInitial={remove.target?.name.charAt(0).toUpperCase()}
                confirmText="نعم، احذف الدور"
            />
        </>
    );
}
