import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import DataTable, { type Column } from '@/Components/ui/DataTable';
import { EmptyState } from '@/Components/ui/Cards';
import { ActiveToggle, confirmDelete } from '@/Components/BotKnowledge/Fields';
import type { Paginated } from '@/types';

interface FactRow {
    id: number;
    title: string;
    text_excerpt: string;
    priority: number;
    starts_at: string | null;
    ends_at: string | null;
    is_active: boolean;
}

export default function Index({ facts }: { facts: Paginated<FactRow> }) {
    const columns: Column<FactRow>[] = [
        { header: '#', width: 50, className: 'text-muted fw-medium', render: (f) => f.id },
        { header: 'العنوان', className: 'fw-medium', render: (f) => f.title },
        { header: 'النص', className: 'text-muted', render: (f) => f.text_excerpt },
        { header: 'الأولوية', render: (f) => f.priority },
        {
            header: 'الفترة',
            className: 'text-muted small',
            render: (f) => (f.starts_at || f.ends_at ? `${f.starts_at ?? '—'} → ${f.ends_at ?? '—'}` : 'دائم'),
        },
        { header: 'الحالة', render: (f) => <ActiveToggle active={f.is_active} url={route('admin.bot-knowledge.marketing-facts.toggle-active', f.id)} /> },
        {
            header: 'إجراءات',
            width: 140,
            render: (f) => (
                <div className="action-btn-group">
                    <AppLink to="admin.bot-knowledge.marketing-facts.edit" params={f.id} className="action-btn action-btn--edit" title="تعديل">
                        <i className="ri-edit-line" />
                    </AppLink>
                    <button
                        type="button"
                        className="action-btn action-btn--delete"
                        title="حذف"
                        onClick={() => confirmDelete(route('admin.bot-knowledge.marketing-facts.destroy', f.id), 'حذف هذه الحقيقة؟')}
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
                title="الحقائق التسويقية"
                pageTitle="حقائق تسويقية"
                subtitle="نصوص دقيقة يجب على المجيب الآلي استخدامها حرفياً بدون اختلاق معلومات"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'مجيب آلي' }, { label: 'حقائق تسويقية' }]}
                actions={
                    <AppLink to="admin.bot-knowledge.marketing-facts.create" className="btn btn-primary btn-wave">
                        <i className="ri-add-line me-1" /> حقيقة جديدة
                    </AppLink>
                }
            />

            <DataTable
                title="القائمة"
                rows={facts}
                columns={columns}
                rowKey={(f) => f.id}
                numbered={false}
                empty={
                    <EmptyState
                        icon="ri-megaphone-line"
                        title="لا توجد حقائق تسويقية بعد"
                        text="أضف عروضاً أو أسعاراً دقيقة يلتزم بها المجيب الآلي حرفياً."
                        action={
                            <AppLink to="admin.bot-knowledge.marketing-facts.create" className="btn btn-primary btn-sm">
                                <i className="ri-add-line me-1" /> حقيقة جديدة
                            </AppLink>
                        }
                    />
                }
            />
        </>
    );
}
