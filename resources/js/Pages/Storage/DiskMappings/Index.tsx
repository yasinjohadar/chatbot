import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { StatGrid } from '@/Components/ui/Cards';
import DeleteModal from '@/Components/ui/DeleteModal';
import { useConfirmAction } from '@/hooks/useConfirmAction';
import { formatNumber } from '@/lib/format';

interface MappingRow {
    id: number;
    disk_name: string;
    label: string;
    primary_storage: string | null;
    is_active: boolean;
}

interface Props {
    mappings: MappingRow[];
    stats: { total: number; active: number; inactive: number };
}

export default function Index({ mappings, stats }: Props) {
    const remove = useConfirmAction<MappingRow>();

    return (
        <>
            <div className="admin-toast-container" id="adminToastContainer" />

            <PageHeader
                title="ربط الأقراص (Disk Mappings)"
                pageTitle="ربط الأقراص"
                subtitle="ربط أقراص Laravel بأماكن التخزين السحابي"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'التخزين السحابي' }, { label: 'ربط الأقراص' }]}
                actions={
                    <AppLink to="admin.storage-disk-mappings.create" className="btn btn-link text-primary fw-bold text-decoration-none p-0">
                        <i className="ri-add-circle-line me-1 fs-18" /> إضافة ربط
                    </AppLink>
                }
            />

            <StatGrid
                items={[
                    { variant: 'purple', icon: 'ri-links-line', label: 'إجمالي الربط', value: stats.total, hint: 'أقراص مُعرَّفة' },
                    { variant: 'green', icon: 'ri-checkbox-circle-line', label: 'نشط', value: stats.active, hint: 'قيد الاستخدام' },
                    { variant: 'orange', icon: 'ri-pause-circle-line', label: 'غير نشط', value: stats.inactive, hint: 'معطّل' },
                    { variant: 'cyan', icon: 'ri-database-2-line', label: 'الأقراص', value: stats.total, hint: 'images، documents…' },
                ]}
            />

            <div className="card custom-card data-table-card">
                <div className="card-header d-flex align-items-center gap-2">
                    <span className="fw-bold fs-16">قائمة الربط</span>
                    <span className="table-count-badge">{formatNumber(stats.total)}</span>
                </div>
                <div className="card-body p-0">
                    <div className="table-responsive">
                        <table className="table data-table mb-0">
                            <thead>
                                <tr>
                                    <th style={{ width: 50 }}>#</th>
                                    <th style={{ minWidth: 130 }}>اسم القرص</th>
                                    <th style={{ minWidth: 140 }}>التسمية</th>
                                    <th style={{ minWidth: 160 }}>التخزين الأساسي</th>
                                    <th style={{ minWidth: 100 }}>الحالة</th>
                                    <th style={{ minWidth: 100 }}>إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                {mappings.length === 0 ? (
                                    <tr>
                                        <td colSpan={6}>
                                            <div className="empty-state">
                                                <div className="empty-state-icon">
                                                    <i className="ri-links-line" />
                                                </div>
                                                <h5 className="fw-bold mb-2">لا توجد ربطات</h5>
                                                <p className="text-muted mb-3">اربط أقراص Laravel بأماكن التخزين السحابي.</p>
                                                <AppLink to="admin.storage-disk-mappings.create" className="btn btn-primary btn-sm">
                                                    <i className="ri-add-line me-1" /> إضافة ربط
                                                </AppLink>
                                            </div>
                                        </td>
                                    </tr>
                                ) : (
                                    mappings.map((mapping) => (
                                        <tr key={mapping.id}>
                                            <td className="text-muted fw-medium">{mapping.id}</td>
                                            <td>
                                                <code className="text-primary">{mapping.disk_name}</code>
                                            </td>
                                            <td className="fw-medium">{mapping.label}</td>
                                            <td>
                                                {mapping.primary_storage ? (
                                                    <span className="badge-soft badge-soft-primary">{mapping.primary_storage}</span>
                                                ) : (
                                                    <span className="text-muted">—</span>
                                                )}
                                            </td>
                                            <td>
                                                {mapping.is_active ? (
                                                    <span className="badge-soft badge-soft-success">نشط</span>
                                                ) : (
                                                    <span className="badge-soft badge-soft-secondary">غير نشط</span>
                                                )}
                                            </td>
                                            <td>
                                                <div className="action-btn-group">
                                                    <AppLink to="admin.storage-disk-mappings.edit" params={mapping.id} className="action-btn action-btn--edit" title="تعديل">
                                                        <i className="ri-edit-line" />
                                                    </AppLink>
                                                    <button type="button" className="action-btn action-btn--delete" title="حذف" onClick={() => remove.open(mapping)}>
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
                onConfirm={() => remove.run('delete', route('admin.storage-disk-mappings.destroy', remove.target!.id))}
                processing={remove.processing}
                srTitle="حذف الربط"
                title="تأكيد حذف الربط"
                subject={remove.target?.label}
                message="لا يمكن التراجع عن هذا الإجراء."
            />
        </>
    );
}
