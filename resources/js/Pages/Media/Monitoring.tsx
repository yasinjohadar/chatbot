import { router } from '@inertiajs/react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { StatGrid } from '@/Components/ui/Cards';
import { formatNumber } from '@/lib/format';

interface Props {
    data: {
        overview: { total_files: number; total_size_formatted: string; pending_sync: number; orphaned_files: number; soft_deleted: number };
        today: { uploads: number; upload_size_formatted: string };
        sync_health: { success_rate: number; failed_conversions: number; pending_conversions: number; dead_letters: number };
        storage_by_provider: { provider: string; count: number; total_size_formatted: string }[];
        recent_failures: { id: number; media_id: number; type: string; error: string | null; attempts: number; created_at: string }[];
        migration_batches: { id: number; name: string; status: string; progress: number; created_at: string }[];
    };
}

export default function Monitoring({ data }: Props) {
    const post = (url: string, question: string) => window.confirm(question) && router.post(url, {}, { preserveScroll: true });

    return (
        <>
            <div className="admin-toast-container" id="adminToastContainer" />

            <PageHeader
                title="مراقبة نظام الوسائط"
                pageTitle="مراقبة الوسائط"
                subtitle="نظرة عامة على صحة التخزين والمزامنة والتحويلات"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'التخزين السحابي' }, { label: 'مراقبة الوسائط' }]}
                actions={
                    <AppLink to="admin.media.index" className="btn btn-light border btn-wave">
                        <i className="ri-folder-3-line me-1" /> الوسائط
                    </AppLink>
                }
            />

            <StatGrid
                items={[
                    { variant: 'purple', icon: 'ri-file-list-3-line', label: 'إجمالي الملفات', value: data.overview.total_files, hint: 'في النظام' },
                    { variant: 'cyan', icon: 'ri-hard-drive-2-line', label: 'الحجم الإجمالي', value: data.overview.total_size_formatted, hint: 'مساحة مستخدمة' },
                    { variant: 'orange', icon: 'ri-refresh-line', label: 'في انتظار المزامنة', value: data.overview.pending_sync, hint: 'بانتظار الرفع' },
                    { variant: 'green', icon: 'ri-alert-line', label: 'ملفات يتيمة', value: data.overview.orphaned_files, hint: 'بدون مراجع' },
                ]}
            />

            <div className="row g-4 mb-4">
                <div className="col-md-6">
                    <div className="card custom-card form-card h-100">
                        <div className="card-header">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-calendar-check-line me-1 text-primary" /> إحصائيات اليوم
                            </h6>
                        </div>
                        <div className="card-body">
                            <div className="row g-3 text-center">
                                <div className="col-6">
                                    <div className="p-3 rounded-3 bg-light">
                                        <div className="text-muted fs-12 mb-1">الرفع اليوم</div>
                                        <div className="fs-3 fw-bold">{formatNumber(data.today.uploads)}</div>
                                    </div>
                                </div>
                                <div className="col-6">
                                    <div className="p-3 rounded-3 bg-light">
                                        <div className="text-muted fs-12 mb-1">حجم الرفع</div>
                                        <div className="fs-3 fw-bold">{data.today.upload_size_formatted}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div className="col-md-6">
                    <div className="card custom-card form-card h-100">
                        <div className="card-header">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-heart-pulse-line me-1 text-primary" /> صحة المزامنة
                            </h6>
                        </div>
                        <div className="card-body">
                            <div className="row g-2 text-center">
                                {(
                                    [
                                        ['نسبة النجاح', `${data.sync_health.success_rate}%`, 'text-success'],
                                        ['تحويلات فاشلة', data.sync_health.failed_conversions, 'text-danger'],
                                        ['قيد الانتظار', data.sync_health.pending_conversions, 'text-warning'],
                                        ['Dead Letters', data.sync_health.dead_letters, 'text-danger'],
                                    ] as const
                                ).map(([label, value, color]) => (
                                    <div className="col-6 col-md-3" key={label}>
                                        <div className="p-2 rounded-3 border">
                                            <div className="text-muted fs-11">{label}</div>
                                            <div className={`fs-5 fw-bold ${color}`}>{value}</div>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div className="row g-4 mb-4">
                <div className="col-md-6">
                    <div className="card custom-card data-table-card h-100">
                        <div className="card-header">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-cloud-line me-1 text-primary" /> التخزين حسب المزود
                            </h6>
                        </div>
                        <div className="card-body p-0">
                            <div className="table-responsive">
                                <table className="table data-table mb-0">
                                    <thead>
                                        <tr>
                                            <th>المزود</th>
                                            <th>الملفات</th>
                                            <th>الحجم</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {data.storage_by_provider.length === 0 ? (
                                            <tr>
                                                <td colSpan={3} className="text-center text-muted py-4">
                                                    لا توجد بيانات
                                                </td>
                                            </tr>
                                        ) : (
                                            data.storage_by_provider.map((provider) => (
                                                <tr key={provider.provider}>
                                                    <td>
                                                        <span className="badge-soft badge-soft-primary">{provider.provider}</span>
                                                    </td>
                                                    <td>{formatNumber(provider.count)}</td>
                                                    <td>{provider.total_size_formatted}</td>
                                                </tr>
                                            ))
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div className="col-md-6">
                    <div className="card custom-card form-card h-100">
                        <div className="card-header">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-tools-line me-1 text-primary" /> إجراءات الصيانة
                            </h6>
                        </div>
                        <div className="card-body">
                            <div className="d-grid gap-2">
                                <button
                                    type="button"
                                    className="btn btn-outline-danger w-100"
                                    onClick={() => post(route('admin.media-monitoring.cleanup-orphans'), 'حذف جميع الملفات اليتيمة؟')}
                                >
                                    <i className="ri-delete-bin-line me-1" /> حذف الملفات اليتيمة ({data.overview.orphaned_files})
                                </button>
                                <button
                                    type="button"
                                    className="btn btn-outline-warning w-100"
                                    onClick={() => post(route('admin.media-monitoring.cleanup-soft-deleted'), 'حذف نهائي للملفات المحذوفة؟')}
                                >
                                    <i className="ri-archive-line me-1" /> حذف نهائي للمحذوفات ({data.overview.soft_deleted})
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div className="card custom-card data-table-card mb-4">
                <div className="card-header">
                    <h6 className="mb-0 fw-semibold fs-15">
                        <i className="ri-error-warning-line me-1 text-danger" /> آخر الإخفاقات
                    </h6>
                </div>
                <div className="card-body p-0">
                    <div className="table-responsive">
                        <table className="table data-table mb-0">
                            <thead>
                                <tr>
                                    <th>Media ID</th>
                                    <th>النوع</th>
                                    <th>الخطأ</th>
                                    <th>المحاولات</th>
                                    <th>منذ</th>
                                    <th>إجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                {data.recent_failures.length === 0 ? (
                                    <tr>
                                        <td colSpan={6}>
                                            <div className="empty-state py-4">
                                                <p className="text-muted mb-0">لا توجد إخفاقات حديثة</p>
                                            </div>
                                        </td>
                                    </tr>
                                ) : (
                                    data.recent_failures.map((failure) => (
                                        <tr key={failure.id}>
                                            <td>
                                                <code>{failure.media_id}</code>
                                            </td>
                                            <td>
                                                <span className="badge-soft badge-soft-secondary">{failure.type}</span>
                                            </td>
                                            <td className="text-truncate" style={{ maxWidth: 280 }}>
                                                {failure.error}
                                            </td>
                                            <td>{failure.attempts}</td>
                                            <td>
                                                <span className="meta-text">{failure.created_at}</span>
                                            </td>
                                            <td>
                                                <a
                                                    href={route('admin.media-monitoring.retry-conversion', failure.id)}
                                                    className="action-btn action-btn--edit"
                                                    title="إعادة محاولة"
                                                    onClick={(e) => {
                                                        e.preventDefault();
                                                        router.post(route('admin.media-monitoring.retry-conversion', failure.id), {}, { preserveScroll: true });
                                                    }}
                                                >
                                                    <i className="ri-refresh-line" />
                                                </a>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div className="card custom-card data-table-card">
                <div className="card-header">
                    <h6 className="mb-0 fw-semibold fs-15">
                        <i className="ri-list-check-2 me-1 text-primary" /> دفعات الترحيل
                    </h6>
                </div>
                <div className="card-body p-0">
                    <div className="table-responsive">
                        <table className="table data-table mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>الاسم</th>
                                    <th>الحالة</th>
                                    <th>التقدم</th>
                                    <th>منذ</th>
                                </tr>
                            </thead>
                            <tbody>
                                {data.migration_batches.length === 0 ? (
                                    <tr>
                                        <td colSpan={5}>
                                            <div className="empty-state py-4">
                                                <p className="text-muted mb-0">لا توجد دفعات ترحيل</p>
                                            </div>
                                        </td>
                                    </tr>
                                ) : (
                                    data.migration_batches.map((batch) => (
                                        <tr key={batch.id}>
                                            <td>{batch.id}</td>
                                            <td className="fw-medium">{batch.name}</td>
                                            <td>
                                                <span className={`badge-soft ${batch.status === 'completed' ? 'badge-soft-success' : 'badge-soft-primary'}`}>{batch.status}</span>
                                            </td>
                                            <td>
                                                <div className="progress" style={{ height: 6, width: 100 }}>
                                                    <div className="progress-bar bg-success" style={{ width: `${batch.progress}%` }} />
                                                </div>
                                                <small className="text-muted">{batch.progress}%</small>
                                            </td>
                                            <td>
                                                <span className="meta-text">{batch.created_at}</span>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </>
    );
}
