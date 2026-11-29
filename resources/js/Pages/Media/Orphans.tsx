import { router } from '@inertiajs/react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { StatGrid } from '@/Components/ui/Cards';
import { Pagination } from '@/Components/ui/DataTable';
import { formatNumber } from '@/lib/format';
import type { Paginated } from '@/types';

interface OrphanRow {
    id: number;
    path: string;
    provider: string;
    extension: string | null;
    size_formatted: string;
    uploader: string | null;
    created_at: string | null;
}

interface Props {
    orphans: Paginated<OrphanRow>;
    stats: { total: number; total_size: string; by_provider: Record<string, number> | [] };
}

export default function Orphans({ orphans, stats }: Props) {
    const providers = Object.keys(stats.by_provider ?? {});

    return (
        <>
            <PageHeader
                title="الملفات اليتيمة"
                subtitle="ملفات بدون مراجع في النظام"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'الوسائط', to: 'admin.media.index' }, { label: 'اليتيمة' }]}
                actions={
                    <AppLink to="admin.media.index" className="btn btn-light border btn-wave">
                        <i className="ri-arrow-right-line me-1" /> رجوع
                    </AppLink>
                }
            />

            <StatGrid
                items={[
                    { variant: 'orange', icon: 'ri-file-warning-line', label: 'ملفات يتيمة', value: stats.total, hint: 'بدون مراجع' },
                    { variant: 'cyan', icon: 'ri-hard-drive-2-line', label: 'الحجم الإجمالي', value: stats.total_size, hint: 'مساحة مهدرة' },
                    { variant: 'purple', icon: 'ri-cloud-line', label: 'المزودون', value: String(providers.length), hint: providers.join('، ') || '—' },
                    {
                        variant: 'green',
                        icon: 'ri-checkbox-circle-line',
                        label: 'الحالة',
                        value: stats.total > 0 ? 'يحتاج تنظيف' : 'نظيف',
                        hint: stats.total > 0 ? 'يمكن الحذف' : 'لا يتيمة',
                    },
                ]}
            />

            {stats.total > 0 && (
                <div className="mb-4">
                    <button
                        type="button"
                        className="btn btn-danger"
                        onClick={() => window.confirm('هل أنت متأكد من حذف جميع الملفات اليتيمة؟') && router.post(route('admin.media.delete-orphans'), {}, { preserveScroll: true })}
                    >
                        <i className="ri-delete-bin-line me-1" /> حذف جميع الملفات اليتيمة
                    </button>
                </div>
            )}

            <div className="card custom-card data-table-card">
                <div className="card-header d-flex align-items-center gap-2">
                    <span className="fw-bold fs-16">قائمة الملفات اليتيمة</span>
                    <span className="table-count-badge">{formatNumber(stats.total)}</span>
                </div>
                <div className="card-body p-0">
                    <div className="table-responsive">
                        <table className="table data-table mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>المسار</th>
                                    <th>المزود</th>
                                    <th>النوع</th>
                                    <th>الحجم</th>
                                    <th>الرافع</th>
                                    <th>التاريخ</th>
                                    <th>إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                {orphans.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={8}>
                                            <div className="empty-state py-5">
                                                <div className="empty-state-icon">
                                                    <i className="ri-checkbox-circle-line" />
                                                </div>
                                                <h5 className="fw-bold mb-2">لا توجد ملفات يتيمة</h5>
                                                <p className="text-muted mb-0">النظام نظيف.</p>
                                            </div>
                                        </td>
                                    </tr>
                                ) : (
                                    orphans.data.map((file) => (
                                        <tr key={file.id}>
                                            <td>
                                                <code className="fs-12">{file.id}</code>
                                            </td>
                                            <td>
                                                <code className="small">{file.path}</code>
                                            </td>
                                            <td>
                                                <span className="badge-soft badge-soft-primary">{file.provider}</span>
                                            </td>
                                            <td>{file.extension}</td>
                                            <td>
                                                <span className="meta-text">{file.size_formatted}</span>
                                            </td>
                                            <td>{file.uploader ?? '—'}</td>
                                            <td>
                                                <span className="meta-text">{file.created_at}</span>
                                            </td>
                                            <td>
                                                <div className="action-btn-group">
                                                    <AppLink to="admin.media.show" params={file.id} className="action-btn action-btn--view">
                                                        <i className="ri-eye-line" />
                                                    </AppLink>
                                                    <button
                                                        type="button"
                                                        className="action-btn action-btn--delete"
                                                        onClick={() => window.confirm('حذف نهائي؟') && router.delete(route('admin.media.destroy', file.id))}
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
                    {orphans.last_page > 1 && (
                        <div className="card-footer border-top bg-transparent py-3">
                            <Pagination links={orphans.links} />
                        </div>
                    )}
                </div>
            </div>
        </>
    );
}
