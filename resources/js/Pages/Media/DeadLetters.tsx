import { router } from '@inertiajs/react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { StatGrid } from '@/Components/ui/Cards';
import { Pagination } from '@/Components/ui/DataTable';
import { formatNumber } from '@/lib/format';
import type { Paginated } from '@/types';

interface DeadLetterRow {
    id: number;
    file_path: string;
    target_disk: string;
    error: string | null;
    attempts: number;
    resolved: boolean;
    created_at: string | null;
}

interface Props {
    deadLetters: Paginated<DeadLetterRow>;
    stats: { total: number; unresolved: number; resolved: number };
}

export default function DeadLetters({ deadLetters, stats }: Props) {
    return (
        <>
            <PageHeader
                title="الملفات الفاشلة (Dead Letters)"
                pageTitle="Dead Letters"
                subtitle="سجلات المزامنة التي فشلت بعد كل المحاولات"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'الوسائط', to: 'admin.media.index' }, { label: 'Dead Letters' }]}
                actions={
                    <AppLink to="admin.media.index" className="btn btn-light border btn-wave">
                        <i className="ri-arrow-right-line me-1" /> رجوع
                    </AppLink>
                }
            />

            <StatGrid
                items={[
                    { variant: 'purple', icon: 'ri-file-list-3-line', label: 'الإجمالي', value: stats.total, hint: 'كل السجلات' },
                    { variant: 'orange', icon: 'ri-error-warning-line', label: 'غير محلولة', value: stats.unresolved, hint: 'تحتاج إجراء' },
                    { variant: 'green', icon: 'ri-checkbox-circle-line', label: 'محلولة', value: stats.resolved, hint: 'تمت المعالجة' },
                    { variant: 'cyan', icon: 'ri-refresh-line', label: 'قابلة للإعادة', value: stats.unresolved, hint: 'retry متاح' },
                ]}
            />

            <div className="mb-4">
                <button type="button" className="btn btn-success btn-sm" onClick={() => router.post(route('admin.media.dead-letters.resolve-all'), {}, { preserveScroll: true })}>
                    <i className="ri-check-double-line me-1" /> تحديد الكل كمحلول
                </button>
            </div>

            <div className="card custom-card data-table-card">
                <div className="card-header d-flex align-items-center gap-2">
                    <span className="fw-bold fs-16">سجل Dead Letters</span>
                    <span className="table-count-badge">{formatNumber(stats.total)}</span>
                </div>
                <div className="card-body p-0">
                    <div className="table-responsive">
                        <table className="table data-table mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>المسار</th>
                                    <th>الـ Disk</th>
                                    <th>الخطأ</th>
                                    <th>المحاولات</th>
                                    <th>الحالة</th>
                                    <th>التاريخ</th>
                                    <th>إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                {deadLetters.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={8}>
                                            <div className="empty-state py-5">
                                                <p className="text-muted mb-0">لا توجد ملفات فاشلة</p>
                                            </div>
                                        </td>
                                    </tr>
                                ) : (
                                    deadLetters.data.map((dl) => (
                                        <tr key={dl.id}>
                                            <td>
                                                <code className="fs-12">{dl.id}</code>
                                            </td>
                                            <td>
                                                <code className="small">{dl.file_path}</code>
                                            </td>
                                            <td>
                                                <span className="badge-soft badge-soft-info">{dl.target_disk}</span>
                                            </td>
                                            <td className="text-truncate" style={{ maxWidth: 240 }}>
                                                {dl.error}
                                            </td>
                                            <td>{dl.attempts}</td>
                                            <td>
                                                {dl.resolved ? (
                                                    <span className="badge-soft badge-soft-success">محلولة</span>
                                                ) : (
                                                    <span className="badge-soft badge-soft-danger">غير محلولة</span>
                                                )}
                                            </td>
                                            <td>
                                                <span className="meta-text">{dl.created_at}</span>
                                            </td>
                                            <td>
                                                <div className="action-btn-group">
                                                    {!dl.resolved && (
                                                        <button
                                                            type="button"
                                                            className="action-btn action-btn--edit"
                                                            title="إعادة"
                                                            onClick={() => router.post(route('admin.media.dead-letters.retry', dl.id), {}, { preserveScroll: true })}
                                                        >
                                                            <i className="ri-refresh-line" />
                                                        </button>
                                                    )}
                                                    <button
                                                        type="button"
                                                        className="action-btn action-btn--delete"
                                                        onClick={() => window.confirm('حذف؟') && router.delete(route('admin.media.dead-letters.delete', dl.id), { preserveScroll: true })}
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
                    {deadLetters.last_page > 1 && (
                        <div className="card-footer border-top bg-transparent py-3">
                            <Pagination links={deadLetters.links} />
                        </div>
                    )}
                </div>
            </div>
        </>
    );
}
