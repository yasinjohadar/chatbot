import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import DataTable, { type Column } from '@/Components/ui/DataTable';
import ConfirmModal from '@/Components/ui/ConfirmModal';
import { EmptyState, StatGrid } from '@/Components/ui/Cards';
import { useConfirmAction } from '@/hooks/useConfirmAction';
import { formatNumber } from '@/lib/format';
import type { Option, Paginated } from '@/types';

interface BackupRow {
    id: number;
    name: string;
    backup_type_label: string;
    storage_config_name: string | null;
    storage_driver: string | null;
    status: string;
    file_size: string;
    created_at: string;
}

type Filters = { status: string; backup_type: string; storage_config_id: string };

interface Props {
    backups: Paginated<BackupRow>;
    filters: Filters;
    stats: { total: number; filtered: number; completed: number; failed: number; running: number; total_size: string };
    storageConfigs: Option[];
    statuses: Option[];
    backupTypes: Option[];
}

const isActive = (status: string) => status === 'pending' || status === 'running';

function BackupStatusBadge({ status }: { status: string }) {
    if (status === 'completed') return <span className="badge-soft badge-soft-success">مكتمل</span>;
    if (status === 'failed') return <span className="badge-soft badge-soft-danger">فشل</span>;
    if (status === 'running') return <span className="badge-soft badge-soft-warning">قيد التنفيذ</span>;
    return <span className="badge-soft badge-soft-secondary">معلق</span>;
}

export default function Index({ backups, filters, stats, storageConfigs, statuses, backupTypes }: Props) {
    const [values, setValues] = useState<Filters>(filters);
    const [searching, setSearching] = useState(false);
    const remove = useConfirmAction<BackupRow>();
    const hasRunning = backups.data.some((b) => isActive(b.status));

    // Pending/running backups: refresh the list every 15s until they finish.
    useEffect(() => {
        if (!hasRunning) return;
        const timer = setInterval(() => router.reload({ only: ['backups', 'stats'] }), 15000);
        return () => clearInterval(timer);
    }, [hasRunning]);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        const query = Object.fromEntries(Object.entries(values).filter(([, v]) => v !== ''));
        router.get(route('admin.backups.index'), query, {
            preserveScroll: true,
            onStart: () => setSearching(true),
            onFinish: () => setSearching(false),
        });
    };

    const select = (key: keyof Filters, label: string, options: Option[], col: string) => (
        <div className={col}>
            <label className="form-label fs-12 text-muted mb-1">{label}</label>
            <select name={key} className="form-select" value={values[key]} onChange={(e) => setValues({ ...values, [key]: e.target.value })}>
                <option value="">الكل</option>
                {options.map((o) => (
                    <option key={o.value} value={o.value}>
                        {o.label}
                    </option>
                ))}
            </select>
        </div>
    );

    const columns: Column<BackupRow>[] = [
        { header: '#', width: 50, className: 'text-muted fw-medium', render: (b) => b.id },
        {
            header: 'الاسم',
            minWidth: 160,
            render: (b) => (
                <AppLink to="admin.backups.show" params={b.id} className="fw-bold row-title-link text-decoration-none">
                    {b.name}
                </AppLink>
            ),
        },
        { header: 'النوع', minWidth: 100, render: (b) => <span className="badge-soft badge-soft-info">{b.backup_type_label}</span> },
        {
            header: 'التخزين',
            minWidth: 140,
            render: (b) =>
                b.storage_config_name ? (
                    <>
                        <span className="badge-soft badge-soft-primary">{b.storage_config_name}</span>
                        <small className="d-block text-muted mt-1">{b.storage_driver}</small>
                    </>
                ) : (
                    <span className="text-muted">—</span>
                ),
        },
        { header: 'الحالة', minWidth: 100, className: 'backup-status-cell', render: (b) => <BackupStatusBadge status={b.status} /> },
        { header: 'الحجم', minWidth: 90, render: (b) => <span className="meta-text">{b.file_size}</span> },
        {
            header: 'التاريخ',
            minWidth: 130,
            render: (b) => (
                <span className="meta-text">
                    <i className="ri-calendar-line" /> {b.created_at}
                </span>
            ),
        },
        {
            header: 'إجراءات',
            minWidth: 120,
            render: (b) => (
                <div className="action-btn-group">
                    <AppLink to="admin.backups.show" params={b.id} className="action-btn action-btn--view" title="عرض">
                        <i className="ri-eye-line" />
                    </AppLink>
                    {b.status === 'completed' && (
                        <a href={route('admin.backups.download', b.id)} className="action-btn action-btn--edit" title="تحميل">
                            <i className="ri-download-2-line" />
                        </a>
                    )}
                    <button type="button" className="action-btn action-btn--delete" title="حذف" onClick={() => remove.open(b)}>
                        <i className="ri-delete-bin-line" />
                    </button>
                </div>
            ),
        },
    ];

    return (
        <>
            <PageHeader
                title="النسخ الاحتياطية"
                subtitle="إدارة النسخ اليدوية والمجدولة"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'النسخ الاحتياطي' }, { label: 'النسخ' }]}
                actions={
                    <div className="d-flex gap-3 flex-wrap">
                        <AppLink to="admin.backup-schedules.index" className="btn btn-link text-muted fw-bold text-decoration-none p-0">
                            <i className="ri-calendar-schedule-line me-1 fs-18" /> الجدولة
                        </AppLink>
                        <AppLink to="admin.backups.create" className="btn btn-link text-primary fw-bold text-decoration-none p-0">
                            <i className="ri-add-circle-line me-1 fs-18" /> نسخة جديدة
                        </AppLink>
                    </div>
                }
            />

            <StatGrid
                items={[
                    { variant: 'purple', icon: 'ri-database-2-line', label: 'إجمالي النسخ', value: stats.total, hint: `${formatNumber(stats.filtered)} حسب الفلاتر` },
                    { variant: 'green', icon: 'ri-checkbox-circle-line', label: 'مكتملة', value: stats.completed, hint: 'نجحت' },
                    { variant: 'orange', icon: 'ri-close-circle-line', label: 'فاشلة', value: stats.failed, hint: 'تحتاج مراجعة' },
                    { variant: 'cyan', icon: 'ri-hard-drive-2-line', label: 'الحجم الإجمالي', value: stats.total_size, hint: `${formatNumber(stats.running)} قيد التنفيذ` },
                ]}
            />

            <div className="filter-panel">
                <div className="filter-panel__title">تصفية النسخ</div>
                <div className="filter-panel__subtitle">فلتر حسب الحالة أو النوع أو مكان التخزين</div>
                <form onSubmit={submit} id="backupsFilterForm">
                    <div className="row g-2 g-md-3 align-items-end">
                        {select('status', 'الحالة', statuses, 'col-lg-3')}
                        {select('backup_type', 'نوع النسخ', backupTypes, 'col-lg-3')}
                        {select('storage_config_id', 'مكان التخزين', storageConfigs, 'col-lg-4')}
                        <div className="col-lg-2 d-flex gap-2">
                            <button type="submit" className="btn btn-primary flex-fill" id="backupsSearchBtn" disabled={searching}>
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
                            <AppLink to="admin.backups.index" className="btn btn-light border" title="إعادة تعيين" onClick={() => setValues({ status: '', backup_type: '', storage_config_id: '' })}>
                                <i className="ri-refresh-line" />
                            </AppLink>
                        </div>
                    </div>
                </form>
            </div>

            <DataTable
                title="قائمة النسخ"
                rows={backups}
                columns={columns}
                rowKey={(b) => b.id}
                numbered={false}
                empty={
                    <EmptyState
                        icon="ri-database-2-line"
                        title="لا توجد نسخ احتياطية"
                        text="أنشئ أول نسخة احتياطية الآن."
                        action={
                            <AppLink to="admin.backups.create" className="btn btn-primary btn-sm">
                                <i className="ri-add-line me-1" /> نسخة جديدة
                            </AppLink>
                        }
                    />
                }
            />

            <ConfirmModal
                show={!!remove.target}
                onHide={remove.close}
                onConfirm={() => remove.run('delete', route('admin.backups.destroy', remove.target!.id))}
                processing={remove.processing}
                title="تأكيد حذف النسخة"
                message="لا يمكن التراجع عن هذا الإجراء."
                subject={remove.target?.name}
                subjectMeta={remove.target && `${remove.target.backup_type_label} · ${remove.target.file_size} · ${remove.target.created_at}`}
                confirmText="نعم، احذف"
            />
        </>
    );
}
