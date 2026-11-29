import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import DataTable, { type Column } from '@/Components/ui/DataTable';
import { EmptyState } from '@/Components/ui/Cards';
import { ActiveToggle, confirmDelete } from '@/Components/BotKnowledge/Fields';
import type { Paginated } from '@/types';

interface DomainRow {
    id: number;
    name: string;
    description_excerpt: string;
    topics_count: number;
    sort_order: number;
    is_active: boolean;
}

export default function Index({ domains }: { domains: Paginated<DomainRow> }) {
    const columns: Column<DomainRow>[] = [
        { header: '#', width: 50, className: 'text-muted fw-medium', render: (d) => d.id },
        { header: 'الاسم', className: 'fw-medium', render: (d) => d.name },
        { header: 'الوصف', className: 'text-muted', render: (d) => d.description_excerpt || '—' },
        { header: 'المواضيع', render: (d) => <span className="badge-soft badge-soft-primary">{d.topics_count}</span> },
        { header: 'الترتيب', render: (d) => d.sort_order },
        { header: 'الحالة', render: (d) => <ActiveToggle active={d.is_active} url={route('admin.bot-knowledge.domains.toggle-active', d.id)} /> },
        {
            header: 'إجراءات',
            width: 140,
            render: (d) => (
                <div className="action-btn-group">
                    <AppLink to="admin.bot-knowledge.domains.edit" params={d.id} className="action-btn action-btn--edit" title="تعديل">
                        <i className="ri-edit-line" />
                    </AppLink>
                    <button
                        type="button"
                        className="action-btn action-btn--delete"
                        title="حذف"
                        onClick={() => confirmDelete(route('admin.bot-knowledge.domains.destroy', d.id), 'حذف هذا النطاق؟ سيتم حذف مواضيعه أيضاً.')}
                    >
                        <i className="ri-delete-bin-line" />
                    </button>
                </div>
            ),
        },
    ];

    return (
        <>
            <PageHeader
                title="نطاقات المعرفة"
                pageTitle="نطاقات المجيب الآلي"
                subtitle="النطاقات المسموح للمجيب الآلي بالإجابة ضمنها فقط"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'مجيب آلي' }, { label: 'النطاقات' }]}
                actions={
                    <AppLink to="admin.bot-knowledge.domains.create" className="btn btn-primary btn-wave">
                        <i className="ri-add-line me-1" /> نطاق جديد
                    </AppLink>
                }
            />

            <DataTable
                title="قائمة النطاقات"
                rows={domains}
                columns={columns}
                rowKey={(d) => d.id}
                numbered={false}
                empty={
                    <EmptyState
                        icon="ri-compass-3-line"
                        title="لا توجد نطاقات بعد"
                        text="أضف نطاقاً لتحديد الموضوعات التي يمكن للمجيب الآلي الإجابة عنها."
                        action={
                            <AppLink to="admin.bot-knowledge.domains.create" className="btn btn-primary btn-sm">
                                <i className="ri-add-line me-1" /> نطاق جديد
                            </AppLink>
                        }
                    />
                }
            />
        </>
    );
}
