import { router } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import BackupLogsTable, { type BackupLog } from '@/Components/Backups/BackupLogsTable';
import { useAuth } from '@/hooks/useAuth';
import { http } from '@/lib/http';
import { cx } from '@/lib/format';

interface BackupDetails {
    id: number;
    name: string;
    backup_type: string;
    backup_type_label: string;
    storage_label: string;
    status: string;
    file_size: string;
    created_at: string;
    completed_at: string | null;
    duration: number | null;
    error_message: string | null;
}

interface Props {
    backup: BackupDetails;
    logs: BackupLog[];
}

interface StatusResponse {
    status: string;
    file_size_formatted: string | null;
    completed_at: string | null;
    error_message: string | null;
    latest_log: string | null;
    logs: BackupLog[];
}

interface RestoreStatusResponse {
    restore_status: string | null;
    restore_error_message: string | null;
    logs: BackupLog[];
}

const isRestoreLog = (log: BackupLog) => {
    const message = (log.message || '').toLowerCase();
    return message.includes('استعادة') || message.includes('restore') || message.includes('استرجاع');
};

const RUNNING_MESSAGES: Record<string, string> = {
    database: 'جاري نسخ قاعدة البيانات...',
    files: 'جاري نسخ الملفات...',
    config: 'جاري نسخ الإعدادات...',
    full: 'جاري إنشاء النسخة الكاملة...',
};

const STATUS_BADGE: Record<string, { bg: string; label: string }> = {
    pending: { bg: 'bg-secondary', label: 'معلق' },
    running: { bg: 'bg-warning', label: 'قيد التنفيذ' },
    completed: { bg: 'bg-success', label: 'مكتمل' },
    failed: { bg: 'bg-danger', label: 'فشل' },
};

/** Ported from the Blade script: rough restore progress from the last log message. */
function restoreProgress(logs: BackupLog[], status: string) {
    const steps = 6;
    let completed = 0;
    const last = logs.length > 0 ? logs[logs.length - 1].message : '';

    if (last.includes('بدء عملية الاستعادة')) completed = 1;
    if (last.includes('نسخة احتياطية') && last.includes('نجاح')) completed = 2;
    if (last.includes('تحميل') || last.includes('تم الحصول') || last.includes('تم تحميل')) completed = 2.5;
    if (last.includes('حفظ') && last.includes('مؤقت')) completed = 3;
    if (last.includes('ضغط') || last.includes('استخراج') || last.includes('فك ضغط')) completed = 4;
    if (last.includes('SQL') || last.includes('ملف')) completed = 4.5;
    if (last.includes('استعادة') && (last.includes('قاعدة البيانات') || last.includes('Database'))) completed = 5;
    if (last.includes('اكتملت') || status === 'completed') completed = 6;

    return { percent: Math.min((completed / steps) * 100, 100), last };
}

/** Logs only grow: keep what is shown and append rows with new ids (as the Blade script did). */
const mergeLogs = (current: BackupLog[], incoming: BackupLog[]) => {
    const ids = new Set(current.map((l) => l.id));
    const added = incoming.filter((l) => !ids.has(l.id));
    return added.length ? [...current, ...added] : current;
};

export default function Show(props: Props) {
    // Re-mount when a reload brings a new server state, so local polling state starts fresh.
    return <BackupShow key={`${props.backup.status}-${props.logs.length}`} {...props} />;
}

function BackupShow({ backup, logs: initialLogs }: Props) {
    const { can } = useAuth();
    const initiallyActive = backup.status === 'pending' || backup.status === 'running';
    const canRun = backup.status === 'pending' || backup.status === 'failed';

    const [status, setStatus] = useState(backup.status);
    const [polled, setPolled] = useState(false);
    const [fileSize, setFileSize] = useState(backup.file_size);
    const [completedAt, setCompletedAt] = useState(backup.completed_at);
    const [errorMessage, setErrorMessage] = useState(backup.error_message);
    const [progressText, setProgressText] = useState('جاري معالجة النسخة الاحتياطية...');
    const [showProgress, setShowProgress] = useState(initiallyActive);
    const [logs, setLogs] = useState(initialLogs);
    const [refreshing, setRefreshing] = useState(false);
    const [running, setRunning] = useState(false);

    const [restoreMode, setRestoreMode] = useState('full');
    const [restoring, setRestoring] = useState(false);
    const [restoreVisible, setRestoreVisible] = useState(false);
    const [restorePercent, setRestorePercent] = useState(0);
    const [restoreBar, setRestoreBar] = useState('bg-warning');
    const [restoreStatusText, setRestoreStatusText] = useState('');
    const [restoreStatusClass, setRestoreStatusClass] = useState('text-muted');

    const pollTimer = useRef<ReturnType<typeof setInterval>>(undefined);
    const restoreTimer = useRef<ReturnType<typeof setInterval>>(undefined);
    const reloadTimer = useRef<ReturnType<typeof setTimeout>>(undefined);
    const logsTbody = useRef<HTMLTableSectionElement>(null);
    const restoreTbody = useRef<HTMLTableSectionElement>(null);

    const backupLogs = logs.filter((l) => !isRestoreLog(l));
    const restoreLogs = logs.filter(isRestoreLog);

    const stopPolling = () => {
        clearInterval(pollTimer.current);
        pollTimer.current = undefined;
    };

    const checkStatus = useCallback(
        async (manual: boolean) => {
            try {
                const data = await http.get<StatusResponse>(route('admin.backups.status', backup.id));
                setPolled(true);
                setStatus(data.status);
                if (data.file_size_formatted) setFileSize(data.file_size_formatted);
                if (data.completed_at) setCompletedAt(data.completed_at);
                if (data.error_message) setErrorMessage(data.error_message);

                if (data.status === 'running') {
                    setProgressText(data.latest_log || RUNNING_MESSAGES[backup.backup_type] || 'جاري معالجة النسخة الاحتياطية...');
                } else if (data.status === 'completed') {
                    setProgressText('اكتملت عملية النسخ الاحتياطي بنجاح!');
                } else if (data.status === 'failed') {
                    setProgressText('فشلت عملية النسخ الاحتياطي');
                }
                if (data.status === 'completed' || data.status === 'failed') setShowProgress(false);
                if (Array.isArray(data.logs)) setLogs((current) => mergeLogs(current, data.logs));

                if (data.status === 'completed' || data.status === 'failed') {
                    stopPolling();
                    if (data.status === 'completed') {
                        setProgressText('✓ اكتملت عملية النسخ الاحتياطي بنجاح!');
                        // Reload after completion to show all the data.
                        reloadTimer.current = setTimeout(() => router.reload(), 2000);
                    }
                }
            } catch (error) {
                console.error('Error checking backup status:', error);
                if (manual) alert('حدث خطأ أثناء التحقق من حالة النسخة: ' + (error as Error).message);
            }
        },
        [backup.id, backup.backup_type],
    );

    // Poll every 3s while the backup is pending/running.
    useEffect(() => {
        if (!initiallyActive) return;
        checkStatus(false);
        pollTimer.current = setInterval(() => checkStatus(false), 3000);
        return stopPolling;
    }, [initiallyActive, checkStatus]);

    useEffect(
        () => () => {
            clearInterval(restoreTimer.current);
            clearTimeout(reloadTimer.current);
        },
        [],
    );

    // Scroll to the newest log row when new rows arrive from polling.
    useEffect(() => {
        if (!polled) return;
        logsTbody.current?.lastElementChild?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        restoreTbody.current?.lastElementChild?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }, [logs.length, polled]);

    const refresh = () => {
        setRefreshing(true);
        checkStatus(true).finally(() => setTimeout(() => setRefreshing(false), 500));
    };

    const run = (e: React.FormEvent) => {
        e.preventDefault();
        router.post(route('admin.backups.run', backup.id), {}, { onStart: () => setRunning(true), onFinish: () => setRunning(false) });
    };

    const startRestorePolling = () => {
        clearInterval(restoreTimer.current);
        restoreTimer.current = setInterval(async () => {
            try {
                const data = await http.get<RestoreStatusResponse>(route('admin.backups.restore-status', backup.id));
                const restoreStatus = data.restore_status || 'running';
                const restoreLogsData = data.logs || [];
                setPolled(true);
                setLogs((current) => mergeLogs(current, restoreLogsData));
                const { percent, last } = restoreProgress(restoreLogsData, restoreStatus);
                setRestorePercent(percent);
                if (last) setRestoreStatusText(last);

                if (restoreStatus === 'completed' || restoreStatus === 'failed') {
                    clearInterval(restoreTimer.current);
                    restoreTimer.current = undefined;
                    setRestoring(false);

                    if (restoreStatus === 'completed') {
                        setRestorePercent(100);
                        setRestoreBar('bg-success');
                        setRestoreStatusText('اكتملت عملية الاستعادة بنجاح');
                        setRestoreStatusClass('text-success');
                        reloadTimer.current = setTimeout(() => router.reload(), 2000);
                    } else {
                        if (data.restore_error_message) setRestoreStatusText(data.restore_error_message);
                        setRestoreBar('bg-danger');
                        setRestoreStatusClass('text-danger');
                    }
                }
            } catch (error) {
                console.error('Error polling restore status:', error);
            }
        }, 2000);
    };

    const restore = async (e: React.FormEvent) => {
        e.preventDefault();

        const typed = prompt('للتأكيد، اكتب اسم النسخة بالضبط:\n' + backup.name);
        if (typed !== backup.name) {
            alert('لم يتم التأكيد. ألغيت العملية.');
            return;
        }

        setRestoring(true);
        setRestoreVisible(true);

        try {
            const data = await http.post<{ success: boolean; message?: string; async?: boolean }>(route('admin.backups.restore', backup.id), {
                confirm: true,
                restore_mode: restoreMode || 'full',
                restore_confirm_name: backup.name,
            });
            if (!data.success) throw new Error(data.message || 'فشل بدء عملية الاستعادة');

            setRestoreStatusText(data.message || 'تم بدء عملية الاستعادة...');
            if (data.async) {
                startRestorePolling();
            } else {
                reloadTimer.current = setTimeout(() => router.reload(), 1500);
            }
        } catch (error) {
            console.error('Error restoring backup:', error);
            const message = (error as Error).message || 'حدث خطأ غير معروف أثناء بدء عملية الاستعادة';
            alert('حدث خطأ أثناء بدء عملية الاستعادة:\n' + message);
            setRestoring(false);
            setRestoreVisible(false);
            setRestoreStatusText('فشلت عملية الاستعادة: ' + message);
            setRestoreStatusClass('text-danger');
        }
    };

    const badge = STATUS_BADGE[status] ?? STATUS_BADGE.pending;

    return (
        <>
            <PageHeader
                title="تفاصيل النسخة"
                pageTitle="تفاصيل النسخة الاحتياطية"
                subtitle={backup.backup_type_label}
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'النسخ الاحتياطي', to: 'admin.backups.index' }, { label: backup.name }]}
                actions={
                    <AppLink to="admin.backups.index" className="btn btn-light border btn-wave">
                        <i className="ri-arrow-right-line me-1" /> رجوع
                    </AppLink>
                }
            />

            <div className="row g-4">
                <div className="col-lg-8">
                    <div className="card custom-card form-card mb-4">
                        <div className="card-header">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-information-line me-1 text-primary" /> معلومات النسخة
                            </h6>
                        </div>
                        <div className="card-body">
                            <p>
                                <strong>الاسم:</strong> {backup.name}
                            </p>
                            <p>
                                <strong>النوع:</strong> {backup.backup_type_label}
                            </p>
                            <p>
                                <strong>مكان التخزين:</strong> {backup.storage_label}
                            </p>
                            <p>
                                <strong>الحالة:</strong>{' '}
                                <span id="backup-status-badge" className="badge">
                                    {/* The Blade page rendered a bare bg-* span first and a full badge after each poll. */}
                                    <span className={cx(polled && 'badge', badge.bg)}>
                                        {status === 'running' && <i className="fas fa-spinner fa-spin me-1" />}
                                        {badge.label}
                                    </span>
                                </span>
                                {initiallyActive && (
                                    <button type="button" id="refresh-status-btn" className="btn btn-sm btn-outline-primary ms-2" onClick={refresh}>
                                        <i className={cx('fas fa-sync-alt', refreshing && 'fa-spin')} id="refresh-icon" /> تحديث
                                    </button>
                                )}
                                {canRun && (
                                    <form onSubmit={run} className="d-inline ms-2" id="run-backup-form">
                                        <button type="submit" className="btn btn-sm btn-success" id="run-backup-btn" disabled={running}>
                                            {running ? (
                                                <>
                                                    <i className="fas fa-spinner fa-spin me-1" /> جاري التشغيل...
                                                </>
                                            ) : (
                                                <>
                                                    <i className="fas fa-play me-1" /> تشغيل الآن
                                                </>
                                            )}
                                        </button>
                                    </form>
                                )}
                            </p>
                            {initiallyActive && showProgress && (
                                <div id="progress-message" className="alert alert-info">
                                    <div className="d-flex align-items-center">
                                        <div className="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true" />
                                        <div>
                                            <i className="fas fa-info-circle me-2" />
                                            <span id="progress-text">{progressText}</span>
                                        </div>
                                    </div>
                                </div>
                            )}
                            <p>
                                <strong>الحجم:</strong> <span id="backup-size">{fileSize}</span>
                            </p>
                            <p>
                                <strong>تاريخ الإنشاء:</strong> {backup.created_at}
                            </p>
                            <p id="completed-at-section" style={{ display: completedAt ? 'block' : 'none' }}>
                                <strong>تاريخ الاكتمال:</strong> <span id="backup-completed-at">{completedAt}</span>
                            </p>
                            {!!backup.duration && (
                                <p>
                                    <strong>المدة:</strong> {backup.duration} ثانية
                                </p>
                            )}
                            <div id="error-message-section" style={{ display: errorMessage ? 'block' : 'none' }}>
                                <div className="alert alert-danger">
                                    <strong>خطأ:</strong> <span id="backup-error-message">{errorMessage}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="actions-section" style={{ display: status === 'completed' ? 'block' : 'none' }}>
                        <div className="card custom-card form-card mb-4">
                            <div className="card-header d-flex justify-content-between align-items-center">
                                <h6 className="mb-0 fw-semibold fs-15">
                                    <i className="ri-tools-line me-1 text-primary" /> الإجراءات
                                </h6>
                            </div>
                            <div className="card-body">
                                <div className="d-flex gap-2">
                                    <a href={route('admin.backups.download', backup.id)} className="btn btn-primary">
                                        <i className="fas fa-download me-1" /> تحميل
                                    </a>
                                    {can('backup-restore') && (
                                        <form id="restore-form" onSubmit={restore} className="d-inline-flex flex-wrap gap-2 align-items-center">
                                            <select
                                                name="restore_mode"
                                                id="restore_mode"
                                                className="form-select form-select-sm"
                                                style={{ width: 'auto' }}
                                                value={restoreMode}
                                                onChange={(e) => setRestoreMode(e.target.value)}
                                            >
                                                <option value="full">استعادة كاملة</option>
                                                <option value="database">قاعدة البيانات فقط</option>
                                                <option value="files">الملفات فقط</option>
                                                <option value="config">الإعدادات فقط</option>
                                            </select>
                                            <button type="submit" className="btn btn-warning btn-sm" id="restore-btn" disabled={restoring}>
                                                {restoring ? (
                                                    <>
                                                        <i className="fas fa-spinner fa-spin me-1" /> جاري الاستعادة...
                                                    </>
                                                ) : (
                                                    <>
                                                        <i className="fas fa-undo me-1" /> استعادة
                                                    </>
                                                )}
                                            </button>
                                        </form>
                                    )}
                                </div>
                                <div id="restore-progress" style={{ display: restoreVisible ? 'block' : 'none' }} className="mt-3">
                                    <div className="progress" style={{ height: 25 }}>
                                        <div
                                            id="restore-progress-bar"
                                            className={`progress-bar progress-bar-striped progress-bar-animated ${restoreBar}`}
                                            role="progressbar"
                                            style={{ width: `${restorePercent}%` }}
                                        >
                                            <span id="restore-progress-text">{Math.round(restorePercent)}%</span>
                                        </div>
                                    </div>
                                    <div id="restore-status" className={`mt-2 ${restoreStatusClass} small`}>
                                        {restoreStatusText}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div className="card custom-card data-table-card mb-4">
                        <div className="card-header d-flex justify-content-between align-items-center">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-list-check-2 me-1 text-primary" /> سجل العمليات
                                {backupLogs.length > 0 && <span className="badge bg-secondary ms-2">{backupLogs.length}</span>}
                            </h6>
                            {initiallyActive && (
                                <button type="button" id="refresh-logs-btn" className="btn btn-sm btn-outline-primary" onClick={() => router.reload()}>
                                    <i className="fas fa-sync-alt" /> تحديث السجل
                                </button>
                            )}
                        </div>
                        <div className="card-body">
                            <div id="logs-container" className="table-responsive">
                                {backupLogs.length > 0 ? (
                                    <BackupLogsTable logs={backupLogs} tbodyRef={logsTbody} tbodyId="logs-tbody" />
                                ) : (
                                    <p className="text-muted text-center mb-0">لا توجد سجلات بعد</p>
                                )}
                            </div>
                        </div>
                    </div>

                    {restoreLogs.length > 0 && (
                        <div className="card custom-card data-table-card mb-4 border-warning">
                            <div className="card-header d-flex justify-content-between align-items-center bg-warning bg-opacity-10">
                                <h6 className="mb-0 fw-semibold fs-15">
                                    <i className="ri-history-line me-1 text-warning" /> تقرير الاستعادة
                                    <span className="badge bg-warning ms-2">{restoreLogs.length}</span>
                                </h6>
                                {initiallyActive && (
                                    <button type="button" id="refresh-restore-logs-btn" className="btn btn-sm btn-outline-warning" onClick={() => router.reload()}>
                                        <i className="fas fa-sync-alt" /> تحديث التقرير
                                    </button>
                                )}
                            </div>
                            <div className="card-body">
                                <div id="restore-logs-container" className="table-responsive">
                                    <BackupLogsTable logs={restoreLogs} tbodyRef={restoreTbody} tbodyId="restore-logs-tbody" />
                                </div>
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </>
    );
}
