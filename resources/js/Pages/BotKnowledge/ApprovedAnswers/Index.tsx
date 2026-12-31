import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import DataTable, { type Column } from '@/Components/ui/DataTable';
import FilterPanel, { SearchFilter } from '@/Components/ui/FilterPanel';
import { EmptyState } from '@/Components/ui/Cards';
import { ActiveToggle, confirmDelete, postAction } from '@/Components/BotKnowledge/Fields';
import { useFilters } from '@/hooks/useFilters';
import type { Paginated } from '@/types';

interface AnswerRow {
    id: number;
    question: string;
    answer_excerpt: string;
    audience: 'customer' | 'technical' | 'both';
    is_active: boolean;
    indexed: boolean;
    usage_count: number;
    last_used_at: string | null;
    from_review: boolean;
}

export const AUDIENCE_LABELS: Record<AnswerRow['audience'], string> = {
    customer: 'خدمة العملاء',
    technical: 'المساعد التقني',
    both: 'كلاهما',
};

export default function Index({ answers, filters }: { answers: Paginated<AnswerRow>; filters: { q: string } }) {
    const { values, set, reset } = useFilters('admin.bot-knowledge.approved-answers.index', { q: filters.q ?? '' });

    const columns: Column<AnswerRow>[] = [
        {
            header: 'السؤال',
            minWidth: 260,
            render: (a) => (
                <>
                    <span className="fw-medium d-block">{a.question}</span>
                    <span className="text-muted fs-12">{a.answer_excerpt}</span>
                </>
            ),
        },
        { header: 'النطاق', render: (a) => <span className="badge-soft badge-soft-primary">{AUDIENCE_LABELS[a.audience]}</span> },
        {
            header: 'الفهرسة',
            render: (a) =>
                a.indexed ? (
                    <span className="badge-soft badge-soft-success">مفهرس</span>
                ) : (
                    <button type="button" className="btn btn-sm btn-outline-warning" onClick={() => postAction(route('admin.bot-knowledge.approved-answers.reindex', a.id))}>
                        <i className="ri-refresh-line me-1" /> إعادة الفهرسة
                    </button>
                ),
        },
        {
            header: 'الاستخدام',
            render: (a) => (
                <>
                    {a.usage_count}
                    {a.last_used_at && <span className="text-muted fs-11 d-block">{new Date(a.last_used_at).toLocaleDateString()}</span>}
                </>
            ),
        },
        { header: 'الحالة', render: (a) => <ActiveToggle active={a.is_active} url={route('admin.bot-knowledge.approved-answers.toggle-active', a.id)} /> },
        {
            header: 'إجراءات',
            width: 120,
            render: (a) => (
                <div className="action-btn-group">
                    <AppLink to="admin.bot-knowledge.approved-answers.edit" params={a.id} className="action-btn action-btn--edit" title="تعديل">
                        <i className="ri-edit-line" />
                    </AppLink>
                    <button type="button" className="action-btn action-btn--delete" title="حذف" onClick={() => confirmDelete(route('admin.bot-knowledge.approved-answers.destroy', a.id), 'حذف هذا الجواب المعتمد؟')}>
                        <i className="ri-delete-bin-line" />
                    </button>
                </div>
            ),
        },
    ];

    return (
        <>
            <PageHeader
                title="الأجوبة المعتمدة"
                pageTitle="أجوبة معتمدة"
                subtitle="أجوبة كتبها الفريق أو صحّحها؛ يلتزم البوت بمضمونها عند الأسئلة المشابهة"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'مجيب آلي' }, { label: 'أجوبة معتمدة' }]}
                actions={
                    <div className="d-flex gap-2 flex-wrap">
                        <AppLink to="admin.whatsapp-review.index" className="btn btn-light border">
                            <i className="ri-feedback-line me-1" /> مراجعة الردود
                        </AppLink>
                        <AppLink to="admin.bot-knowledge.approved-answers.create" className="btn btn-primary btn-wave">
                            <i className="ri-add-line me-1" /> جواب جديد
                        </AppLink>
                    </div>
                }
            />

            <FilterPanel title="بحث" onReset={reset}>
                <SearchFilter value={values.q} onChange={(v) => set('q', v, true)} placeholder="في السؤال أو الجواب..." />
            </FilterPanel>

            <DataTable
                title="القائمة"
                rows={answers}
                columns={columns}
                rowKey={(a) => a.id}
                numbered={false}
                empty={
                    <EmptyState
                        icon="ri-checkbox-circle-line"
                        title="لا توجد أجوبة معتمدة بعد"
                        text="صحّح ردود البوت من صفحة «مراجعة الردود»، أو أضف جواباً يدوياً."
                        action={
                            <AppLink to="admin.whatsapp-review.index" className="btn btn-primary btn-sm">
                                مراجعة الردود
                            </AppLink>
                        }
                    />
                }
            />
        </>
    );
}
