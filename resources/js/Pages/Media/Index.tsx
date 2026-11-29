import { router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { StatGrid } from '@/Components/ui/Cards';
import { Pagination } from '@/Components/ui/DataTable';
import DeleteModal from '@/Components/ui/DeleteModal';
import { useConfirmAction } from '@/hooks/useConfirmAction';
import { formatNumber } from '@/lib/format';
import type { Paginated } from '@/types';

interface MediaRow {
    id: number;
    path: string;
    provider: string;
    mime_type: string | null;
    extension: string | null;
    size_formatted: string;
    visibility: string;
    is_synced: boolean;
    reference_count: number;
    created_at: string | null;
    created_at_full: string | null;
}

interface Filters {
    search: string;
    provider: string;
    sync_status: string;
    visibility: string;
}

interface Props {
    media: Paginated<MediaRow>;
    stats: { total: number; synced: number; pending: number; orphaned: number; total_size: string; filtered: number };
    filters: Filters;
}

const fileIcon = (mime: string | null) => (mime?.startsWith('image/') ? 'ri-image-line' : mime?.startsWith('video/') ? 'ri-video-line' : 'ri-file-line');

export default function Index({ media, stats, filters }: Props) {
    const [values, setValues] = useState<Filters>(filters);
    const [searching, setSearching] = useState(false);
    const remove = useConfirmAction<MediaRow>();

    const set = (key: keyof Filters, value: string) => setValues({ ...values, [key]: value });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const query = Object.fromEntries(Object.entries(values).filter(([, v]) => v !== ''));
        router.get(route('admin.media.index'), query, {
            preserveScroll: true,
            onStart: () => setSearching(true),
            onFinish: () => setSearching(false),
        });
    };

    return (
        <>
            <div className="admin-toast-container" id="adminToastContainer" />

            <PageHeader
                title="إدارة الوسائط"
                pageTitle="الوسائط"
                subtitle="عرض وإدارة الملفات المرفوعة والمزامنة"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'التخزين السحابي' }, { label: 'الوسائط' }]}
                actions={
                    <div className="d-flex gap-3 flex-wrap">
                        <AppLink to="admin.media-monitoring.index" className="btn btn-link text-muted fw-bold text-decoration-none p-0">
                            <i className="ri-pulse-line me-1 fs-18" /> المراقبة
                        </AppLink>
                        <AppLink to="admin.media.orphans" className="btn btn-link text-warning fw-bold text-decoration-none p-0">
                            <i className="ri-file-warning-line me-1 fs-18" /> اليتيمة
                        </AppLink>
                    </div>
                }
            />

            <StatGrid
                items={[
                    { variant: 'purple', icon: 'ri-folder-3-line', label: 'إجمالي الملفات', value: stats.total, hint: `${formatNumber(stats.filtered)} حسب الفلاتر` },
                    { variant: 'green', icon: 'ri-cloud-check-line', label: 'تمت مزامنتها', value: stats.synced, hint: 'على السحابة' },
                    { variant: 'orange', icon: 'ri-time-line', label: 'قيد المزامنة', value: stats.pending, hint: 'بانتظار الرفع' },
                    { variant: 'cyan', icon: 'ri-hard-drive-2-line', label: 'الحجم الإجمالي', value: stats.total_size, hint: `${formatNumber(stats.orphaned)} ملف يتيم` },
                ]}
            />

            <div className="filter-panel">
                <div className="filter-panel__title">تصفية الملفات</div>
                <div className="filter-panel__subtitle">ابحث بالمسار أو فلتر حسب المزود والحالة والرؤية</div>
                <form onSubmit={submit} id="mediaFilterForm">
                    <div className="row g-2 g-md-3 align-items-end">
                        <div className="col-lg-3">
                            <label className="form-label fs-12 text-muted mb-1">بحث</label>
                            <div className="search-input-wrap">
                                <i className="ri-search-line" />
                                <input type="text" name="search" className="form-control" placeholder="المسار أو checksum..." value={values.search} onChange={(e) => set('search', e.target.value)} />
                            </div>
                        </div>
                        <div className="col-lg-2">
                            <label className="form-label fs-12 text-muted mb-1">المزود</label>
                            <select name="provider" className="form-select" value={values.provider} onChange={(e) => set('provider', e.target.value)}>
                                <option value="">كل المزودين</option>
                                <option value="local">محلي</option>
                                <option value="s3">S3</option>
                            </select>
                        </div>
                        <div className="col-lg-2">
                            <label className="form-label fs-12 text-muted mb-1">المزامنة</label>
                            <select name="sync_status" className="form-select" value={values.sync_status} onChange={(e) => set('sync_status', e.target.value)}>
                                <option value="">كل الحالات</option>
                                <option value="completed">مكتمل</option>
                                <option value="pending">قيد الانتظار</option>
                                <option value="failed">فاشل</option>
                            </select>
                        </div>
                        <div className="col-lg-2">
                            <label className="form-label fs-12 text-muted mb-1">الرؤية</label>
                            <select name="visibility" className="form-select" value={values.visibility} onChange={(e) => set('visibility', e.target.value)}>
                                <option value="">كل المستويات</option>
                                <option value="public">عام</option>
                                <option value="private">خاص</option>
                            </select>
                        </div>
                        <div className="col-lg-3 d-flex gap-2">
                            <button type="submit" className="btn btn-primary flex-fill" id="mediaSearchBtn" disabled={searching}>
                                {searching ? (
                                    <>
                                        <span className="spinner-border spinner-border-sm me-1" /> جاري البحث...
                                    </>
                                ) : (
                                    <>
                                        <i className="ri-search-2-line me-1" /> تصفية
                                    </>
                                )}
                            </button>
                            <AppLink to="admin.media.index" className="btn btn-light border" title="إعادة تعيين">
                                <i className="ri-refresh-line" />
                            </AppLink>
                        </div>
                    </div>
                </form>
            </div>

            <div className="card custom-card data-table-card">
                <div className="card-header d-flex align-items-center gap-2">
                    <span className="fw-bold fs-16">قائمة الملفات</span>
                    <span className="table-count-badge">{formatNumber(stats.filtered)}</span>
                </div>
                <div className="card-body p-0">
                    <div className="table-responsive">
                        <table className="table data-table mb-0">
                            <thead>
                                <tr>
                                    <th style={{ width: 70 }}>ID</th>
                                    <th style={{ minWidth: 200 }}>المسار</th>
                                    <th style={{ minWidth: 90 }}>المزود</th>
                                    <th style={{ minWidth: 70 }}>النوع</th>
                                    <th style={{ minWidth: 80 }}>الحجم</th>
                                    <th style={{ minWidth: 80 }}>الرؤية</th>
                                    <th style={{ minWidth: 80 }}>المزامنة</th>
                                    <th style={{ minWidth: 70 }}>المرجع</th>
                                    <th style={{ minWidth: 110 }}>التاريخ</th>
                                    <th style={{ minWidth: 110 }}>إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                {media.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={10}>
                                            <div className="empty-state">
                                                <div className="empty-state-icon">
                                                    <i className="ri-folder-open-line" />
                                                </div>
                                                <h5 className="fw-bold mb-2">لا توجد ملفات</h5>
                                                <p className="text-muted mb-0">لا توجد ملفات مطابقة للبحث.</p>
                                            </div>
                                        </td>
                                    </tr>
                                ) : (
                                    media.data.map((file, i) => (
                                        <tr key={file.id}>
                                            <td>
                                                <code className="fs-12 text-muted">{file.id}</code>
                                            </td>
                                            <td>
                                                <div className="d-flex align-items-center gap-2">
                                                    <span className={`row-avatar ${i % 2 === 1 ? 'row-avatar--alt' : ''}`}>
                                                        <i className={fileIcon(file.mime_type)} />
                                                    </span>
                                                    <span className="text-truncate d-inline-block" style={{ maxWidth: 180 }} title={file.path}>
                                                        {file.path}
                                                    </span>
                                                </div>
                                            </td>
                                            <td>
                                                <span className={`badge-soft ${file.provider === 'local' ? 'badge-soft-secondary' : 'badge-soft-primary'}`}>{file.provider}</span>
                                            </td>
                                            <td>
                                                <span className="meta-text">{file.extension}</span>
                                            </td>
                                            <td>
                                                <span className="meta-text">{file.size_formatted}</span>
                                            </td>
                                            <td>
                                                <span className={`badge-soft ${file.visibility === 'public' ? 'badge-soft-success' : 'badge-soft-warning'}`}>
                                                    {file.visibility === 'public' ? 'عام' : 'خاص'}
                                                </span>
                                            </td>
                                            <td>
                                                {file.is_synced ? (
                                                    <span className="badge-soft badge-soft-success">
                                                        <i className="ri-check-line" /> نعم
                                                    </span>
                                                ) : (
                                                    <span className="badge-soft badge-soft-warning">
                                                        <i className="ri-time-line" /> لا
                                                    </span>
                                                )}
                                            </td>
                                            <td>
                                                <span className="badge-soft badge-soft-info">{file.reference_count}</span>
                                            </td>
                                            <td>
                                                <span className="meta-text" title={file.created_at_full ?? undefined}>
                                                    <i className="ri-time-line" /> {file.created_at}
                                                </span>
                                            </td>
                                            <td>
                                                <div className="action-btn-group">
                                                    <AppLink to="admin.media.show" params={file.id} className="action-btn action-btn--view" title="عرض">
                                                        <i className="ri-eye-line" />
                                                    </AppLink>
                                                    {!file.is_synced && (
                                                        <button
                                                            type="button"
                                                            className="action-btn action-btn--edit"
                                                            title="مزامنة الآن"
                                                            onClick={() => router.post(route('admin.media.sync', file.id), {}, { preserveScroll: true })}
                                                        >
                                                            <i className="ri-refresh-line" />
                                                        </button>
                                                    )}
                                                    <button type="button" className="action-btn action-btn--delete" title="حذف" onClick={() => remove.open(file)}>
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
                    {media.last_page > 1 && (
                        <div className="card-footer border-top bg-transparent py-3">
                            <Pagination links={media.links} />
                        </div>
                    )}
                </div>
            </div>

            <DeleteModal
                show={!!remove.target}
                onHide={remove.close}
                onConfirm={() => remove.run('delete', route('admin.media.soft-delete', remove.target!.id))}
                processing={remove.processing}
                srTitle="حذف الملف"
                title="تأكيد الحذف المؤقت"
                subject={remove.target?.path}
                subjectClassName="text-truncate px-3"
                message="سيتم نقل الملف إلى المحذوفات مؤقتاً."
            />
        </>
    );
}
