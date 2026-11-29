import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import DataTable, { type Column } from '@/Components/ui/DataTable';
import { confirmDelete, postAction } from '@/Components/BotKnowledge/Fields';
import { SyncStatusBadge } from '@/Components/BotKnowledge/SyncStatusBadge';
import type { Paginated } from '@/types';

interface SourceRow {
    id: number;
    name: string;
    source_uri: string | null;
    domain_name: string | null;
    type_label: string;
    sync_status: string;
    is_active: boolean;
    last_error_excerpt: string | null;
    pages_count: number;
    chunks_count: number;
    last_synced_human: string | null;
}

export default function Index({ sources }: { sources: Paginated<SourceRow> }) {
    const columns: Column<SourceRow>[] = [
        { header: '#', className: 'text-muted', render: (s) => s.id },
        {
            header: 'الاسم',
            render: (s) => (
                <>
                    <div className="fw-medium">{s.name}</div>
                    {s.source_uri && (
                        <div className="small text-muted text-truncate" style={{ maxWidth: 280 }}>
                            {s.source_uri}
                        </div>
                    )}
                    {s.domain_name && <span className="badge-soft badge-soft-info">{s.domain_name}</span>}
                </>
            ),
        },
        { header: 'النوع', render: (s) => s.type_label },
        {
            header: 'الحالة',
            render: (s) => (
                <>
                    <SyncStatusBadge status={s.sync_status} />
                    {!s.is_active && (
                        <>
                            {' '}
                            <span className="badge-soft badge-soft-secondary">معطّل</span>
                        </>
                    )}
                    {s.last_error_excerpt && <div className="small text-danger mt-1">{s.last_error_excerpt}</div>}
                </>
            ),
        },
        { header: 'صفحات / قطع', render: (s) => `${s.pages_count} / ${s.chunks_count}` },
        { header: 'آخر مزامنة', className: 'small text-muted', render: (s) => s.last_synced_human ?? '—' },
        {
            header: 'إجراءات',
            width: 200,
            render: (s) => (
                <div className="action-btn-group">
                    <AppLink to="admin.bot-knowledge.sources.show" params={s.id} className="action-btn" title="عرض">
                        <i className="ri-eye-line" />
                    </AppLink>
                    <AppLink to="admin.bot-knowledge.sources.edit" params={s.id} className="action-btn" title="تعديل">
                        <i className="ri-edit-line" />
                    </AppLink>
                    <button type="button" className="action-btn" title="مزامنة" onClick={() => postAction(route('admin.bot-knowledge.sources.sync', s.id))}>
                        <i className="ri-refresh-line" />
                    </button>
                    <button type="button" className="action-btn action-btn--delete" title="حذف" onClick={() => confirmDelete(route('admin.bot-knowledge.sources.destroy', s.id), 'حذف المصدر وكل قطعه؟')}>
                        <i className="ri-delete-bin-line" />
                    </button>
                </div>
            ),
        },
    ];

    return (
        <>
            <PageHeader
                title="مصادر المعرفة (RAG)"
                subtitle="رفع ملفات، روابط صفحات، أو زحف مواقع توثيق — ثم استرجاع ذكي عند الرد"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'مجيب آلي' }, { label: 'مصادر المعرفة' }]}
                actions={
                    <>
                        <AppLink to="admin.bot-knowledge.sources.create" className="btn btn-primary btn-wave">
                            <i className="ri-add-line me-1" /> مصدر جديد
                        </AppLink>{' '}
                        <AppLink to="admin.bot-knowledge.sources.preview-form" className="btn btn-outline-secondary btn-wave">
                            <i className="ri-search-eye-line me-1" /> معاينة
                        </AppLink>
                    </>
                }
            />

            <DataTable
                title="القائمة"
                rows={sources}
                columns={columns}
                rowKey={(s) => s.id}
                numbered={false}
                empty={
                    <div className="empty-state">
                        <h5 className="fw-bold mb-2">لا توجد مصادر بعد</h5>
                        <p className="text-muted mb-3">أضف رابط توثيق أو ارفع ملفاً لبناء قاعدة معرفة ذكية.</p>
                        <AppLink to="admin.bot-knowledge.sources.create" className="btn btn-primary btn-sm">
                            مصدر جديد
                        </AppLink>
                    </div>
                }
            />
        </>
    );
}
