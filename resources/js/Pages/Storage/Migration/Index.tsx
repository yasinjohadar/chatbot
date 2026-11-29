import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Modal from 'react-bootstrap/Modal';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { StatGrid } from '@/Components/ui/Cards';
import { http, HttpError } from '@/lib/http';

interface DiskAnalysis {
    path_prefix: string;
    total_files: number;
    total_size_formatted: string;
}

interface Batch {
    id: number;
    name: string;
    disk_name: string;
    status: string;
    progress_percentage: number;
    successful_files: number;
    failed_files: number;
    total_files: number;
    started_at: string | null;
}

interface Props {
    analysis: { disks: Record<string, DiskAnalysis> | []; total_files: number; total_size_formatted: string };
    batches: Batch[];
    fallbackDisk: string;
}

interface Verification {
    success?: boolean;
    error?: string;
    message?: string;
    total_local?: number;
    synced_to_cloud?: number;
    missing_from_cloud?: number;
    sync_percentage?: number;
    missing_files?: string[];
}

const STATUS_COLORS: Record<string, string> = { pending: 'secondary', running: 'primary', completed: 'success', failed: 'danger', cancelled: 'warning' };
const STATUS_LABELS: Record<string, string> = { pending: 'قيد الانتظار', running: 'جاري', completed: 'مكتمل', failed: 'فشل', cancelled: 'ملغي' };

/** JSON body of a failed request (the old fetch() code read it regardless of the status code). */
const bodyOf = <T,>(error: unknown): T | null => (error instanceof HttpError && error.data && typeof error.data === 'object' ? (error.data as T) : null);

export default function Index({ analysis, batches, fallbackDisk }: Props) {
    const disks = Object.entries(analysis.disks ?? {}) as [string, DiskAnalysis][];

    const [batchSize, setBatchSize] = useState(50);
    const [syncMode, setSyncMode] = useState(false);
    const [deleteLocal, setDeleteLocal] = useState(false);

    const [verifyDisk, setVerifyDisk] = useState<string | null>(null);
    const [verification, setVerification] = useState<Verification | 'loading' | 'failed'>('loading');

    const [pollBatch, setPollBatch] = useState<number | null>(null);
    const [batchData, setBatchData] = useState<Record<string, unknown> | null>(null);

    const payload = () => ({ batch_size: batchSize, async: !syncMode, delete_local: deleteLocal });

    const deleteLocalConfirmed = () => !deleteLocal || window.confirm('تنبيه: سيتم حذف كل ملف من السيرفر المحلي فور نجاح رفعه للسحابة. هل أنت متأكد؟');

    const startMigration = async (diskName: string) => {
        if (!deleteLocalConfirmed()) return;
        if (!window.confirm('بدء ترحيل جميع ملفات القرص «' + diskName + '» إلى السحابة؟')) return;
        try {
            const data = await http.post<{ success: boolean; message?: string; batch_id?: number }>(route('admin.storage-migration.migrate'), { disk_name: diskName, ...payload() });
            if (data.success) {
                window.alert('تم بدء الترحيل: ' + data.message + '\nرقم الدفعة: ' + data.batch_id);
                openBatchPoll(data.batch_id!);
                setTimeout(() => router.reload(), 800);
            } else {
                window.alert(data.message || 'فشل بدء الترحيل');
            }
        } catch (error) {
            const body = bodyOf<{ message?: string }>(error);
            window.alert(body ? body.message || 'فشل بدء الترحيل' : 'حدث خطأ في الاتصال بالخادم');
        }
    };

    const startAllMigration = async () => {
        if (!deleteLocalConfirmed()) return;
        if (!window.confirm('بدء ترحيل جميع الأقراص التي لها تخزين سحابي؟ قد يستغرق وقتاً.')) return;
        try {
            const data = await http.post<{ success: boolean; message?: string }>(route('admin.storage-migration.migrate-all'), payload());
            if (data.success) {
                window.alert(data.message || 'تم بدء الترحيل لجميع الأقراص');
                setTimeout(() => router.reload(), 800);
            } else {
                window.alert(data.message || 'فشل الترحيل');
            }
        } catch {
            window.alert('حدث خطأ في الاتصال');
        }
    };

    const verifyMigration = async (diskName: string) => {
        setVerifyDisk(diskName);
        setVerification('loading');
        try {
            setVerification(await http.get<Verification>(route('admin.storage-migration.verify', diskName)));
        } catch (error) {
            const body = bodyOf<Verification>(error);
            setVerification(body ?? 'failed');
        }
    };

    const cleanupLocal = async (diskName: string) => {
        if (!window.confirm('سيتم حذف الملفات المحلية فقط إذا وُجدت نسخة لها على السحابة. القرص: «' + diskName + '». متابعة؟')) return;
        try {
            const data = await http.post<{ success: boolean; deleted?: number; error?: string }>(route('admin.storage-migration.cleanup', diskName));
            if (data.success) {
                window.alert('تم حذف ' + (data.deleted ?? 0) + ' ملفاً محلياً (كانت لها نسخة على السحابة).');
                router.reload();
            } else {
                window.alert(data.error || 'فشل التنظيف');
            }
        } catch (error) {
            const body = bodyOf<{ error?: string }>(error);
            window.alert(body ? body.error || 'فشل التنظيف' : 'حدث خطأ');
        }
    };

    const cancelBatch = async (batchId: number) => {
        if (!window.confirm('إلغاء الدفعة #' + batchId + '؟')) return;
        try {
            const data = await http.post<{ success: boolean; message?: string }>(route('admin.storage-migration.batch-cancel', batchId));
            window.alert(data.message || (data.success ? 'تم' : 'فشل'));
            router.reload();
        } catch {
            window.alert('خطأ في الإلغاء');
        }
    };

    const openBatchPoll = (batchId: number) => {
        setBatchData(null);
        setPollBatch(batchId);
    };

    // Poll the batch progress every 2.5s while the modal is open, stop once complete.
    useEffect(() => {
        if (pollBatch === null) return;
        let timer: ReturnType<typeof setInterval> | undefined;
        let cancelled = false;
        const tick = async () => {
            try {
                const res = await http.get<{ success: boolean; data?: Record<string, unknown> }>(route('admin.storage-migration.batch-status', pollBatch));
                if (cancelled || !res.success || !res.data) return;
                setBatchData(res.data);
                if (res.data.is_complete) clearInterval(timer);
            } catch {
                /* ignore */
            }
        };
        tick();
        timer = setInterval(tick, 2500);
        return () => {
            cancelled = true;
            clearInterval(timer);
        };
    }, [pollBatch]);

    const refreshAnalysis = () => router.reload({ only: ['analysis'], onError: () => window.alert('تعذر تحديث التحليل') });

    const batchProgress = Number(batchData?.progress_percentage ?? 0);

    return (
        <>
            <div className="admin-toast-container" id="adminToastContainer" />

            <PageHeader
                title="ترحيل الملفات للسحابة"
                pageTitle="ترحيل التخزين السحابي"
                subtitle={
                    <>
                        نسخ الملفات المحلية إلى التخزين السحابي — تأكد من ضبط <AppLink to="admin.storage.index">أماكن التخزين</AppLink> و{' '}
                        <AppLink to="admin.storage-disk-mappings.index">ربط الأقراص</AppLink> أولاً
                    </>
                }
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'التخزين السحابي' }, { label: 'ترحيل للسحابة' }]}
            />

            <div className="alert alert-info border-0 shadow-sm mb-4 rounded-3" role="alert">
                <h6 className="alert-heading mb-2 fw-bold">
                    <i className="ri-information-line me-1" /> كيف يعمل النظام؟
                </h6>
                <ul className="mb-0 small ps-3">
                    <li>
                        <strong>عرض الصور والملفات:</strong> يُفحص السحابة أولاً؛ إن وُجد الملف هناك يُعرض منها. إن لم يوجد، يُجلب من التخزين المحلي (<code>{fallbackDisk}</code>) —
                        الملفات القديمة على اللوكال تبقى تعمل.
                    </li>
                    <li>
                        <strong>الرفع الجديد:</strong> يتبع <strong>وضع التخزين</strong> في الإعدادات (مثل <code>cloud_first</code>): يُفضّل السحابة ثم اللوكال عند الفشل.
                    </li>
                    <li>
                        <strong>هذه الصفحة:</strong> لنسخ الملفات <strong>الموجودة حالياً على السيرفر المحلي</strong> إلى السحابة دفعات (أو دفعة واحدة متزامنة للكميات الصغيرة).
                    </li>
                </ul>
            </div>

            <StatGrid
                items={[
                    { variant: 'purple', icon: 'ri-file-list-3-line', label: 'إجمالي الملفات', value: analysis.total_files, hint: 'محلياً' },
                    { variant: 'cyan', icon: 'ri-hard-drive-2-line', label: 'إجمالي الحجم', value: analysis.total_size_formatted, hint: 'مساحة محلية' },
                    { variant: 'green', icon: 'ri-database-2-line', label: 'أقراص بها ملفات', value: disks.length, hint: 'جاهزة للترحيل' },
                    { variant: 'orange', icon: 'ri-history-line', label: 'عمليات سابقة', value: batches.length, hint: 'سجل الترحيل' },
                ]}
            />

            <div className="row">
                <div className="col-lg-4 mb-3">
                    <div className="card custom-card form-card h-100">
                        <div className="card-header">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-settings-3-line me-1 text-primary" /> خيارات الترحيل
                            </h6>
                        </div>
                        <div className="card-body">
                            <div className="mb-3">
                                <label htmlFor="batch-size" className="form-label small">
                                    حجم الدفعة
                                </label>
                                <select id="batch-size" className="form-select form-select-sm" value={batchSize} onChange={(e) => setBatchSize(parseInt(e.target.value, 10) || 50)}>
                                    {[10, 25, 50, 100, 200, 500].map((sz) => (
                                        <option key={sz} value={sz}>
                                            {sz} ملفاً
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="form-check mb-2">
                                <input
                                    className="form-check-input"
                                    type="checkbox"
                                    id="sync-mode"
                                    title="تنفيذ فوري في نفس الطلب (قد يطول للملفات الكثيرة)"
                                    checked={syncMode}
                                    onChange={(e) => setSyncMode(e.target.checked)}
                                />
                                <label className="form-check-label small" htmlFor="sync-mode">
                                    ترحيل متزامن (بدون طابور)
                                </label>
                            </div>
                            <div className="form-check mb-0">
                                <input className="form-check-input border-danger" type="checkbox" id="delete-local-each" checked={deleteLocal} onChange={(e) => setDeleteLocal(e.target.checked)} />
                                <label className="form-check-label small text-danger" htmlFor="delete-local-each">
                                    حذف كل ملف محلي بعد رفعه للسحابة مباشرة
                                </label>
                            </div>
                            <p className="text-muted small mt-2 mb-0">لا تفعّل «حذف بعد الرفع» إلا إذا كنت متأكداً من نجاح السحابة. للتنظيف الآمن بعد الترحيل استخدم زر «تنظيف» بعد «تحقق».</p>
                        </div>
                    </div>
                </div>

                <div className="col-lg-8 mb-3">
                    <div className="card custom-card data-table-card">
                        <div className="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-hard-drive-3-line me-1 text-primary" /> الملفات المحلية المتاحة للترحيل
                            </h6>
                            <button type="button" className="btn btn-sm btn-light border" id="btn-refresh-analysis" onClick={refreshAnalysis}>
                                <i className="ri-refresh-line me-1" /> تحديث التحليل
                            </button>
                        </div>
                        <div className="card-body p-0">
                            <div className="table-responsive">
                                <table className="table data-table mb-0">
                                    <thead>
                                        <tr>
                                            <th>الـ Disk</th>
                                            <th>المسارات</th>
                                            <th>الملفات</th>
                                            <th>الحجم</th>
                                            <th style={{ minWidth: 220 }}>الإجراءات</th>
                                        </tr>
                                    </thead>
                                    <tbody id="disks-table">
                                        {disks.map(([diskName, d]) => (
                                            <tr key={diskName} data-disk-row={diskName}>
                                                <td>
                                                    <span className="badge bg-primary">{diskName}</span>
                                                </td>
                                                <td>
                                                    <code className="small">{d.path_prefix}</code>
                                                </td>
                                                <td>{d.total_files}</td>
                                                <td>{d.total_size_formatted}</td>
                                                <td>
                                                    <div className="btn-group btn-group-sm flex-wrap">
                                                        <button type="button" className="btn btn-outline-success btn-migrate-disk" onClick={() => startMigration(diskName)}>
                                                            <i className="bi bi-cloud-upload me-1" />
                                                            ترحيل
                                                        </button>
                                                        <button type="button" className="btn btn-outline-info btn-verify-disk" onClick={() => verifyMigration(diskName)}>
                                                            <i className="bi bi-check-circle me-1" />
                                                            تحقق
                                                        </button>
                                                        <button type="button" className="btn btn-outline-warning btn-cleanup-disk" onClick={() => cleanupLocal(diskName)}>
                                                            <i className="bi bi-trash me-1" />
                                                            تنظيف محلي
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                        {disks.length === 0 && (
                                            <tr id="disks-empty-row">
                                                <td colSpan={5} className="text-center text-muted py-4">
                                                    <i className="bi bi-inbox display-6 d-block mb-2" />
                                                    لا توجد ملفات محلية ضمن المسارات المعروفة، أو لا يوجد تخزين سحابي نشط مربوط بهذه الأقراص.
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>

                            {analysis.total_files > 0 && (
                                <div className="text-center p-3 border-top">
                                    <button type="button" className="btn btn-success btn-lg" id="btn-migrate-all" onClick={startAllMigration}>
                                        <i className="ri-upload-cloud-2-line me-2" /> ترحيل جميع الأقراص
                                    </button>
                                </div>
                            )}
                        </div>
                    </div>
                </div>

                <span id="total-files" className="visually-hidden">
                    {analysis.total_files}
                </span>
                <span id="total-size" className="visually-hidden">
                    {analysis.total_size_formatted}
                </span>
                <span id="disk-count" className="visually-hidden">
                    {disks.length}
                </span>

                <div className="col-12">
                    <div className="card custom-card data-table-card">
                        <div className="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-history-line me-1 text-primary" /> سجل عمليات الترحيل
                            </h6>
                            <button type="button" className="btn btn-sm btn-outline-secondary" onClick={() => router.reload()}>
                                تحديث القائمة
                            </button>
                        </div>
                        <div className="card-body p-0">
                            <div className="table-responsive">
                                <table className="table data-table mb-0">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>الاسم</th>
                                            <th>الـ Disk</th>
                                            <th>الحالة</th>
                                            <th>التقدم</th>
                                            <th>الملفات</th>
                                            <th>التاريخ</th>
                                            <th />
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {batches.map((batch) => (
                                            <tr key={batch.id}>
                                                <td>{batch.id}</td>
                                                <td>{batch.name}</td>
                                                <td>
                                                    <span className="badge bg-info">{batch.disk_name}</span>
                                                </td>
                                                <td>
                                                    <span className={`badge bg-${STATUS_COLORS[batch.status] ?? 'secondary'}`}>{STATUS_LABELS[batch.status] ?? batch.status}</span>
                                                </td>
                                                <td>
                                                    <div className="progress" style={{ height: 6, width: 100 }}>
                                                        <div className="progress-bar bg-success" style={{ width: `${batch.progress_percentage}%` }} />
                                                    </div>
                                                    <small className="text-muted">{batch.progress_percentage}%</small>
                                                </td>
                                                <td>
                                                    <small>
                                                        <span className="text-success">{batch.successful_files}</span> / <span className="text-danger">{batch.failed_files}</span> /{' '}
                                                        <span className="text-muted">{batch.total_files}</span>
                                                    </small>
                                                </td>
                                                <td>
                                                    <small>{batch.started_at ?? '-'}</small>
                                                </td>
                                                <td>
                                                    {(batch.status === 'pending' || batch.status === 'running') && (
                                                        <>
                                                            <button type="button" className="btn btn-sm btn-outline-primary btn-batch-status" onClick={() => openBatchPoll(batch.id)}>
                                                                تقدم
                                                            </button>{' '}
                                                            <button type="button" className="btn btn-sm btn-outline-danger btn-batch-cancel" onClick={() => cancelBatch(batch.id)}>
                                                                إلغاء
                                                            </button>
                                                        </>
                                                    )}
                                                </td>
                                            </tr>
                                        ))}
                                        {batches.length === 0 && (
                                            <tr>
                                                <td colSpan={8} className="text-center text-muted py-4">
                                                    لا توجد عمليات ترحيل سابقة
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <Modal show={verifyDisk !== null} onHide={() => setVerifyDisk(null)} size="lg" scrollable aria-labelledby="verifyModalLabel">
                <Modal.Header closeButton closeLabel="إغلاق">
                    <Modal.Title as="h5" id="verifyModalLabel">
                        نتائج التحقق
                    </Modal.Title>
                </Modal.Header>
                <Modal.Body id="verify-result">
                    {verification === 'loading' ? (
                        <div className="text-center py-4">
                            <div className="spinner-border text-primary" />
                            <p className="mt-2 mb-0">جاري التحقق...</p>
                        </div>
                    ) : verification === 'failed' ? (
                        <div className="text-danger text-center">فشل التحقق</div>
                    ) : verification.success === false || verification.error ? (
                        <div className="alert alert-danger mb-0">{verification.error || verification.message || 'فشل التحقق'}</div>
                    ) : (
                        <>
                            <div className="row text-center g-2">
                                <div className="col-6 col-md-3">
                                    <div className="p-3 border rounded">
                                        <div className="text-muted small">محلي</div>
                                        <div className="fs-4">{verification.total_local ?? 0}</div>
                                    </div>
                                </div>
                                <div className="col-6 col-md-3">
                                    <div className="p-3 border rounded bg-success text-white">
                                        <div className="small">على السحابة</div>
                                        <div className="fs-4">{verification.synced_to_cloud ?? 0}</div>
                                    </div>
                                </div>
                                <div className="col-6 col-md-3">
                                    <div className="p-3 border rounded bg-danger text-white">
                                        <div className="small">ناقص</div>
                                        <div className="fs-4">{verification.missing_from_cloud ?? 0}</div>
                                    </div>
                                </div>
                                <div className="col-6 col-md-3">
                                    <div className="p-3 border rounded">
                                        <div className="text-muted small">نسبة التطابق</div>
                                        <div className="fs-4">{verification.sync_percentage ?? 0}%</div>
                                    </div>
                                </div>
                            </div>
                            {verification.missing_files && verification.missing_files.length > 0 && (
                                <div className="mt-3">
                                    <h6 className="small">عينة ملفات لم تُرصد على السحابة:</h6>
                                    <ul className="list-unstyled small mb-0">
                                        {verification.missing_files.map((f) => (
                                            <li key={f}>
                                                <code>{f}</code>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            )}
                        </>
                    )}
                </Modal.Body>
            </Modal>

            <Modal show={pollBatch !== null} onHide={() => setPollBatch(null)}>
                <Modal.Header closeButton>
                    <Modal.Title as="h5">تقدم الدفعة</Modal.Title>
                </Modal.Header>
                <Modal.Body id="batch-modal-body">
                    <p className="small text-muted mb-2">
                        معرّف الدفعة: <strong id="batch-modal-id">{pollBatch ?? '—'}</strong>
                    </p>
                    <div className="progress mb-2" style={{ height: 10 }}>
                        <div className="progress-bar progress-bar-striped progress-bar-animated" id="batch-modal-progress" style={{ width: `${batchProgress}%` }} />
                    </div>
                    <pre className="small bg-light p-2 rounded mb-0" id="batch-modal-detail" style={{ maxHeight: 200, overflow: 'auto' }}>
                        {batchData ? JSON.stringify(batchData, null, 2) : ''}
                    </pre>
                </Modal.Body>
            </Modal>
        </>
    );
}
