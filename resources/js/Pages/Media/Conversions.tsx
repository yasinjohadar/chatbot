import { router } from '@inertiajs/react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { StatGrid } from '@/Components/ui/Cards';
import { Pagination } from '@/Components/ui/DataTable';
import { formatNumber } from '@/lib/format';
import type { MediaConversionRow } from '@/Components/Storage/types';
import type { Paginated } from '@/types';

interface Props {
    conversions: Paginated<MediaConversionRow>;
    stats: { total: number; pending: number; processing: number; completed: number; failed: number };
}

const STATUS_MAP: Record<string, string> = { pending: 'warning', processing: 'primary', completed: 'success', failed: 'danger' };

export default function Conversions({ conversions, stats }: Props) {
    const col = 'col-6 col-md';

    return (
        <>
            <PageHeader
                title="عمليات التحويل"
                subtitle="مصغّرات، تحسين صور، وتحويلات أخرى"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'الوسائط', to: 'admin.media.index' }, { label: 'التحويلات' }]}
                actions={
                    <AppLink to="admin.media.index" className="btn btn-light border btn-wave">
                        <i className="ri-arrow-right-line me-1" /> رجوع
                    </AppLink>
                }
            />

            <StatGrid
                items={[
                    { variant: 'purple', icon: 'ri-list-check-2', label: 'الإجمالي', value: stats.total, hint: 'كل العمليات', col },
                    { variant: 'orange', icon: 'ri-time-line', label: 'قيد الانتظار', value: stats.pending, hint: 'pending', col },
                    { variant: 'cyan', icon: 'ri-loader-4-line', label: 'قيد المعالجة', value: stats.processing, hint: 'processing', col },
                    { variant: 'green', icon: 'ri-checkbox-circle-line', label: 'مكتمل', value: stats.completed, hint: 'completed', col },
                    { variant: 'orange', icon: 'ri-close-circle-line', label: 'فاشل', value: stats.failed, hint: 'failed', col },
                ]}
            />

            <div className="card custom-card data-table-card">
                <div className="card-header d-flex align-items-center gap-2">
                    <span className="fw-bold fs-16">سجل التحويلات</span>
                    <span className="table-count-badge">{formatNumber(stats.total)}</span>
                </div>
                <div className="card-body p-0">
                    <div className="table-responsive">
                        <table className="table data-table mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Media</th>
                                    <th>النوع</th>
                                    <th>الحالة</th>
                                    <th>المحاولات</th>
                                    <th>الخطأ</th>
                                    <th>التاريخ</th>
                                    <th>إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                {conversions.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={8}>
                                            <div className="empty-state py-5">
                                                <p className="text-muted mb-0">لا توجد تحويلات</p>
                                            </div>
                                        </td>
                                    </tr>
                                ) : (
                                    conversions.data.map((conv) => (
                                        <tr key={conv.id}>
                                            <td>
                                                <code className="fs-12">{conv.id}</code>
                                            </td>
                                            <td>
                                                <AppLink to="admin.media.show" params={conv.media_id} className="row-title-link">
                                                    {conv.media_id}
                                                </AppLink>
                                            </td>
                                            <td>
                                                <code className="small">{conv.type}</code>
                                            </td>
                                            <td>
                                                <span className={`badge-soft badge-soft-${STATUS_MAP[conv.status] ?? 'secondary'}`}>{conv.status}</span>
                                            </td>
                                            <td>{conv.attempts}</td>
                                            <td className="text-truncate" style={{ maxWidth: 220 }}>
                                                {conv.error}
                                            </td>
                                            <td>
                                                <span className="meta-text">{conv.created_at}</span>
                                            </td>
                                            <td>
                                                <div className="action-btn-group">
                                                    {conv.can_retry && (
                                                        <button
                                                            type="button"
                                                            className="action-btn action-btn--edit"
                                                            title="إعادة"
                                                            onClick={() => router.post(route('admin.media.retry-conversion', conv.id), {}, { preserveScroll: true })}
                                                        >
                                                            <i className="ri-refresh-line" />
                                                        </button>
                                                    )}
                                                    <button
                                                        type="button"
                                                        className="action-btn action-btn--delete"
                                                        onClick={() => window.confirm('حذف؟') && router.delete(route('admin.media.delete-conversion', conv.id), { preserveScroll: true })}
                                                    >
                                                        <i className="ri-delete-bin-line" />
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                    {conversions.last_page > 1 && (
                        <div className="card-footer border-top bg-transparent py-3">
                            <Pagination links={conversions.links} />
                        </div>
                    )}
                </div>
            </div>
        </>
    );
}
