import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import type { MediaConversionRow } from '@/Components/Storage/types';

interface Medium {
    id: number;
    uuid: string;
    path: string;
    provider: string;
    mime_type: string | null;
    extension: string | null;
    size_formatted: string;
    visibility: string;
    checksum: string | null;
    reference_count: number;
    is_synced: boolean;
    sync_status: string | null;
    uploader: string | null;
    created_at: string | null;
}

interface Props {
    medium: Medium;
    variants: { id: number; name: string; path: string; size_formatted: string; is_generated: boolean }[];
    usages: { id: number; collection: string; field: string | null; model: string; created_at: string | null }[];
    conversions: MediaConversionRow[];
}

const conversionBadge = (status: string) => (status === 'completed' ? 'success' : status === 'failed' ? 'danger' : 'warning');

export default function Show({ medium, variants, usages, conversions }: Props) {
    const info: [string, ReactNode][] = [
        ['UUID', <code className="small">{medium.uuid}</code>],
        ['المسار', <code className="small">{medium.path}</code>],
        ['المزود', <span className="badge bg-primary">{medium.provider}</span>],
        ['النوع', medium.mime_type],
        ['الامتداد', medium.extension],
        ['الحجم', medium.size_formatted],
        ['الرؤية', <span className={`badge bg-${medium.visibility === 'public' ? 'success' : 'warning'}`}>{medium.visibility}</span>],
        ['Checksum', <code className="small">{medium.checksum}</code>],
        ['مرجع', <span className="badge bg-info">{medium.reference_count}</span>],
        ['مزامن', medium.is_synced ? '✅ نعم' : '⏳ لا'],
        ['حالة المزامنة', <span className="badge bg-secondary">{medium.sync_status}</span>],
        ['الرافع', medium.uploader ?? '-'],
        ['التاريخ', medium.created_at],
    ];

    return (
        <>
            <PageHeader
                title="تفاصيل الملف"
                subtitle={<code className="fs-13">{medium.path}</code>}
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'الوسائط', to: 'admin.media.index' }, { label: String(medium.id) }]}
                actions={
                    <AppLink to="admin.media.index" className="btn btn-light border btn-wave">
                        <i className="ri-arrow-right-line me-1" /> رجوع
                    </AppLink>
                }
            />

            <div className="row g-4">
                <div className="col-lg-4">
                    <div className="card custom-card form-card h-100">
                        <div className="card-header">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-information-line me-1 text-primary" /> معلومات الملف
                            </h6>
                        </div>
                        <div className="card-body">
                            <table className="table table-sm table-borderless mb-0">
                                <tbody>
                                    {info.map(([label, value]) => (
                                        <tr key={label}>
                                            <td className="text-muted">{label}</td>
                                            <td>{value}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div className="col-lg-4">
                    <div className="card custom-card form-card h-100">
                        <div className="card-header d-flex justify-content-between align-items-center">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-stack-line me-1 text-primary" /> النسخ (Variants)
                            </h6>
                        </div>
                        <div className="card-body p-0">
                            {variants.length === 0 ? (
                                <div className="p-4 text-center text-muted">لا توجد نسخ</div>
                            ) : (
                                variants.map((variant) => (
                                    <div className="p-3 border-bottom" key={variant.id}>
                                        <div className="d-flex justify-content-between">
                                            <div>
                                                <span className="badge bg-info">{variant.name}</span>
                                                <div className="small text-muted mt-1">{variant.path}</div>
                                            </div>
                                            <div className="text-end">
                                                <div className="small">{variant.size_formatted}</div>
                                                {variant.is_generated ? <span className="badge bg-success">جاهز</span> : <span className="badge bg-warning">قيد الإنشاء</span>}
                                            </div>
                                        </div>
                                    </div>
                                ))
                            )}
                        </div>
                    </div>
                </div>

                <div className="col-lg-4">
                    <div className="card custom-card form-card h-100">
                        <div className="card-header">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-link me-1 text-primary" /> الاستخدامات
                            </h6>
                        </div>
                        <div className="card-body p-0">
                            {usages.length === 0 ? (
                                <div className="p-4 text-center text-muted">لا توجد استخدامات</div>
                            ) : (
                                usages.map((usage) => (
                                    <div className="p-3 border-bottom" key={usage.id}>
                                        <div className="d-flex justify-content-between">
                                            <div>
                                                <span className="badge bg-primary">{usage.collection}</span> <span className="badge bg-secondary">{usage.field}</span>
                                                <div className="small text-muted mt-1">{usage.model}</div>
                                            </div>
                                            <div className="small text-muted">{usage.created_at}</div>
                                        </div>
                                    </div>
                                ))
                            )}
                        </div>
                    </div>
                </div>

                <div className="col-12">
                    <div className="card custom-card data-table-card">
                        <div className="card-header">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-settings-3-line me-1 text-primary" /> عمليات التحويل
                            </h6>
                        </div>
                        <div className="card-body p-0">
                            <div className="table-responsive">
                                <table className="table data-table mb-0">
                                    <thead>
                                        <tr>
                                            <th>النوع</th>
                                            <th>الحالة</th>
                                            <th>المحاولات</th>
                                            <th>الخطأ</th>
                                            <th>التاريخ</th>
                                            <th>إجراء</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {conversions.length === 0 ? (
                                            <tr>
                                                <td colSpan={6} className="text-center text-muted py-4">
                                                    لا توجد تحويلات
                                                </td>
                                            </tr>
                                        ) : (
                                            conversions.map((conv) => (
                                                <tr key={conv.id}>
                                                    <td>
                                                        <code>{conv.type}</code>
                                                    </td>
                                                    <td>
                                                        <span className={`badge bg-${conversionBadge(conv.status)}`}>{conv.status}</span>
                                                    </td>
                                                    <td>{conv.attempts}</td>
                                                    <td className="text-truncate" style={{ maxWidth: 300 }}>
                                                        {conv.error}
                                                    </td>
                                                    <td>
                                                        <small>{conv.created_at}</small>
                                                    </td>
                                                    <td>
                                                        {conv.can_retry && (
                                                            <button
                                                                type="button"
                                                                className="btn btn-sm btn-outline-primary"
                                                                onClick={() => router.post(route('admin.media.retry-conversion', conv.id), {}, { preserveScroll: true })}
                                                            >
                                                                <i className="bi bi-arrow-repeat" /> إعادة
                                                            </button>
                                                        )}
                                                    </td>
                                                </tr>
                                            ))
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}
