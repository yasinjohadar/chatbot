import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import DataTable, { type Column } from '@/Components/ui/DataTable';
import { EmptyState } from '@/Components/ui/Cards';
import { ActiveToggle, confirmDelete } from '@/Components/BotKnowledge/Fields';
import type { Paginated } from '@/types';

interface TopicRow {
    id: number;
    name: string;
    domain_name: string | null;
    keywords_excerpt: string;
    is_active: boolean;
}

export default function Index({ topics }: { topics: Paginated<TopicRow> }) {
    const columns: Column<TopicRow>[] = [
        { header: '#', width: 50, className: 'text-muted fw-medium', render: (t) => t.id },
        { header: 'النطاق', render: (t) => <span className="badge-soft badge-soft-primary">{t.domain_name ?? '—'}</span> },
        { header: 'الموضوع', className: 'fw-medium', render: (t) => t.name },
        { header: 'الكلمات المفتاحية', className: 'text-muted', render: (t) => t.keywords_excerpt || '—' },
        { header: 'الحالة', render: (t) => <ActiveToggle active={t.is_active} url={route('admin.bot-knowledge.topics.toggle-active', t.id)} /> },
        {
            header: 'إجراءات',
            width: 140,
            render: (t) => (
                <div className="action-btn-group">
                    <AppLink to="admin.bot-knowledge.topics.edit" params={t.id} className="action-btn action-btn--edit" title="تعديل">
                        <i className="ri-edit-line" />
                    </AppLink>
                    <button type="button" className="action-btn action-btn--delete" title="حذف" onClick={() => confirmDelete(route('admin.bot-knowledge.topics.destroy', t.id), 'حذف هذا الموضوع؟')}>
                        <i className="ri-delete-bin-line" />
                    </button>
                </div>
            ),
        },
    ];

    return (
        <>
            <PageHeader
                title="المواضيع"
                pageTitle="مواضيع المجيب الآلي"
                subtitle="مواضيع فرعية ضمن كل نطاق مع كلمات مفتاحية وإرشادات رد"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'مجيب آلي' }, { label: 'المواضيع' }]}
                actions={
                    <AppLink to="admin.bot-knowledge.topics.create" className="btn btn-primary btn-wave">
                        <i className="ri-add-line me-1" /> موضوع جديد
                    </AppLink>
                }
            />

            <DataTable
                title="قائمة المواضيع"
                rows={topics}
                columns={columns}
                rowKey={(t) => t.id}
                numbered={false}
                empty={
                    <EmptyState
                        icon="ri-chat-3-line"
                        title="لا توجد مواضيع بعد"
                        text="أضف نطاقاً أولاً ثم أضف مواضيعه."
                        action={
                            <AppLink to="admin.bot-knowledge.topics.create" className="btn btn-primary btn-sm">
                                <i className="ri-add-line me-1" /> موضوع جديد
                            </AppLink>
                        }
                    />
                }
            />
        </>
    );
}
