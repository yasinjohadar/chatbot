import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import DataTable, { type Column } from '@/Components/ui/DataTable';
import { EmptyState } from '@/Components/ui/Cards';
import { confirmDelete, postAction } from '@/Components/BotKnowledge/Fields';
import type { Paginated } from '@/types';

interface DocumentRow {
    id: number;
    title: string;
    extension: string;
    status: string;
    notes: string;
}

const STATUS_MAP: Record<string, [string, string]> = {
    processed: ['نجحت المعالجة', 'success'],
    pending: ['قيد المعالجة', 'warning'],
    failed: ['فشلت المعالجة', 'danger'],
};

export default function Index({ documents }: { documents: Paginated<DocumentRow> }) {
    const columns: Column<DocumentRow>[] = [
        { header: '#', width: 50, className: 'text-muted fw-medium', render: (d) => d.id },
        { header: 'العنوان', className: 'fw-medium', render: (d) => d.title },
        { header: 'الصيغة', render: (d) => <code>{d.extension}</code> },
        {
            header: 'الحالة',
            render: (d) => {
                const [label, variant] = STATUS_MAP[d.status] ?? [d.status, 'secondary'];
                return <span className={`badge-soft badge-soft-${variant}`}>{label}</span>;
            },
        },
        { header: 'ملاحظات', className: 'text-muted small', render: (d) => d.notes },
        {
            header: 'إجراءات',
            width: 160,
            render: (d) => (
                <div className="action-btn-group">
                    <button type="button" className="action-btn" title="إعادة المعالجة" onClick={() => postAction(route('admin.bot-knowledge.documents.reprocess', d.id))}>
                        <i className="ri-refresh-line" />
                    </button>
                    <button type="button" className="action-btn action-btn--delete" title="حذف" onClick={() => confirmDelete(route('admin.bot-knowledge.documents.destroy', d.id), 'حذف هذا المستند؟')}>
                        <i className="ri-delete-bin-line" />
                    </button>
                </div>
            ),
        },
    ];

    return (
        <>
            <PageHeader
                title="مستندات المعرفة"
                subtitle="ملفات نصية (txt/md) أو PDF يُستخرج نصها ويُضاف إلى معرفة المجيب الآلي"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'مجيب آلي' }, { label: 'المستندات' }]}
                actions={
                    <AppLink to="admin.bot-knowledge.documents.create" className="btn btn-primary btn-wave">
                        <i className="ri-upload-line me-1" /> رفع مستند
                    </AppLink>
                }
            />

            <DataTable
                title="القائمة"
                rows={documents}
                columns={columns}
                rowKey={(d) => d.id}
                numbered={false}
                empty={
                    <EmptyState
                        icon="ri-file-text-line"
                        title="لا توجد مستندات بعد"
                        text="ارفع ملف txt أو md (الأفضل) أو PDF ليتم استخراج نصه."
                        action={
                            <AppLink to="admin.bot-knowledge.documents.create" className="btn btn-primary btn-sm">
                                <i className="ri-upload-line me-1" /> رفع مستند
                            </AppLink>
                        }
                    />
                }
            />
        </>
    );
}
