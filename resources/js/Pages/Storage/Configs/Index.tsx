import { useState } from 'react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { StatGrid } from '@/Components/ui/Cards';
import DeleteModal from '@/Components/ui/DeleteModal';
import { useToasts } from '@/Components/ui/Toasts';
import { useConfirmAction } from '@/hooks/useConfirmAction';
import { http, HttpError } from '@/lib/http';
import { formatNumber } from '@/lib/format';

interface ConfigRow {
    id: number;
    name: string;
    driver: string;
    driver_label: string;
    is_active: boolean;
    priority: number;
}

interface Props {
    configs: ConfigRow[];
    stats: { total: number; active: number; inactive: number; drivers: number };
}

export default function Index({ configs, stats }: Props) {
    const remove = useConfirmAction<ConfigRow>();
    const toasts = useToasts();
    const [testing, setTesting] = useState<number | null>(null);

    const testConnection = async (config: ConfigRow) => {
        setTesting(config.id);
        try {
            const data = await http.post<{ success: boolean; message?: string }>(route('admin.storage.test', config.id));
            toasts.push(data.success ? 'success' : 'error', data.message || (data.success ? 'الاتصال ناجح' : 'فشل الاتصال'));
        } catch (error) {
            const data = error instanceof HttpError ? (error.data as { message?: string } | null) : null;
            toasts.push('error', data?.message || 'حدث خطأ: ' + (error as Error).message);
        } finally {
            setTesting(null);
        }
    };

    return (
        <>
            {toasts.container}

            <PageHeader
                title="أماكن التخزين"
                subtitle="إدارة وجهات التخزين السحابي والمحلي"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'التخزين السحابي' }, { label: 'أماكن التخزين' }]}
                actions={
                    <AppLink to="admin.storage.create" className="btn btn-link text-primary fw-bold text-decoration-none p-0">
                        <i className="ri-add-circle-line me-1 fs-18" /> إضافة مكان تخزين
                    </AppLink>
                }
            />

            <StatGrid
                items={[
                    { variant: 'purple', icon: 'ri-hard-drive-3-line', label: 'إجمالي الأماكن', value: stats.total, hint: `${formatNumber(stats.drivers)} أنواع مزود` },
                    { variant: 'green', icon: 'ri-checkbox-circle-line', label: 'نشط', value: stats.active, hint: 'جاهز للاستخدام' },
                    { variant: 'orange', icon: 'ri-pause-circle-line', label: 'غير نشط', value: stats.inactive, hint: 'معطّل مؤقتاً' },
                    { variant: 'cyan', icon: 'ri-cloud-line', label: 'أنواع المزود', value: stats.drivers, hint: 'S3، R2، محلي…' },
                ]}
            />

            <div className="card custom-card data-table-card">
                <div className="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div className="d-flex align-items-center gap-2">
                        <span className="fw-bold fs-16">قائمة أماكن التخزين</span>
                        <span className="table-count-badge">{formatNumber(stats.total)}</span>
                    </div>
                    <AppLink to="admin.storage.analytics" className="btn btn-sm btn-light border">
                        <i className="ri-bar-chart-box-line me-1" /> الإحصائيات
                    </AppLink>
                </div>
                <div className="card-body p-0">
                    <div className="table-responsive">
                        <table className="table data-table mb-0">
                            <thead>
                                <tr>
                                    <th style={{ width: 50 }}>#</th>
                                    <th style={{ minWidth: 180 }}>الاسم</th>
                                    <th style={{ minWidth: 140 }}>النوع</th>
                                    <th style={{ minWidth: 100 }}>الحالة</th>
                                    <th style={{ minWidth: 90 }}>الأولوية</th>
                                    <th style={{ minWidth: 130 }}>إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                {configs.length === 0 ? (
                                    <tr>
                                        <td colSpan={6}>
                                            <div className="empty-state">
                                                <div className="empty-state-icon">
                                                    <i className="ri-hard-drive-3-line" />
                                                </div>
                                                <h5 className="fw-bold mb-2">لا توجد إعدادات تخزين</h5>
                                                <p className="text-muted mb-3">أضف أول مكان تخزين سحابي أو محلي.</p>
                                                <AppLink to="admin.storage.create" className="btn btn-primary btn-sm">
                                                    <i className="ri-add-line me-1" /> إضافة مكان تخزين
                                                </AppLink>
                                            </div>
                                        </td>
                                    </tr>
                                ) : (
                                    configs.map((config, i) => (
                                        <tr key={config.id}>
                                            <td className="text-muted fw-medium">{config.id}</td>
                                            <td>
                                                <div className="d-flex align-items-center gap-2">
                                                    <span className={`row-avatar ${i % 2 === 1 ? 'row-avatar--alt' : ''}`}>
                                                        <i className="ri-cloud-line" />
                                                    </span>
                                                    <AppLink to="admin.storage.edit" params={config.id} className="fw-bold row-title-link text-decoration-none">
                                                        {config.name}
                                                    </AppLink>
                                                </div>
                                            </td>
                                            <td>
                                                <span className="badge-soft badge-soft-info">{config.driver_label}</span>
                                            </td>
                                            <td>
                                                {config.is_active ? (
                                                    <span className="badge-soft badge-soft-success">نشط</span>
                                                ) : (
                                                    <span className="badge-soft badge-soft-secondary">غير نشط</span>
                                                )}
                                            </td>
                                            <td>
                                                <span className="meta-text">
                                                    <i className="ri-sort-desc" /> {config.priority}
                                                </span>
                                            </td>
                                            <td>
                                                <div className="action-btn-group">
                                                    <AppLink to="admin.storage.edit" params={config.id} className="action-btn action-btn--edit" title="تعديل">
                                                        <i className="ri-edit-line" />
                                                    </AppLink>
                                                    <button
                                                        type="button"
                                                        className="action-btn action-btn--view test-storage"
                                                        title="اختبار الاتصال"
                                                        disabled={testing === config.id}
                                                        onClick={() => testConnection(config)}
                                                    >
                                                        {testing === config.id ? <span className="spinner-border spinner-border-sm" /> : <i className="ri-wifi-line" />}
                                                    </button>
                                                    <button type="button" className="action-btn action-btn--delete" title="حذف" onClick={() => remove.open(config)}>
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
                </div>
            </div>

            <DeleteModal
                show={!!remove.target}
                onHide={remove.close}
                onConfirm={() => remove.run('delete', route('admin.storage.destroy', remove.target!.id))}
                processing={remove.processing}
                srTitle="حذف مكان التخزين"
                title="تأكيد حذف مكان التخزين"
                subject={remove.target?.name}
                message="لا يمكن التراجع عن هذا الإجراء."
            />
        </>
    );
}
