import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { StatGrid } from '@/Components/ui/Cards';
import DeleteModal from '@/Components/ui/DeleteModal';
import TestConnectionModal, { useAiConnectionTest } from '@/Components/Ai/TestConnectionModal';
import { useConfirmAction } from '@/hooks/useConfirmAction';
import { formatNumber } from '@/lib/format';

export interface ModelRow {
    id: string;
    name: string;
    provider: string;
    model_key: string;
    capabilities: string[];
    is_default: string[];
    is_active: boolean;
    price_input?: number | null;
    price_output?: number | null;
}

interface Props {
    registry: ModelRow[];
    providerLabels: Record<string, string>;
    capabilityLabels: Record<string, string>;
    stats: { total: number; active: number; inactive: number; providers: number };
}

export default function Index({ registry, providerLabels, capabilityLabels, stats }: Props) {
    const remove = useConfirmAction<ModelRow>();
    const connection = useAiConnectionTest();

    return (
        <>
            <PageHeader
                title="موديلات AI"
                pageTitle="موديلات الذكاء الاصطناعي"
                subtitle={
                    <>
                        سجل الموديلات المُدار عبر <code>storage/app/ai-panel.php</code>
                    </>
                }
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'الذكاء الاصطناعي' }, { label: 'الموديلات' }]}
                actions={
                    <div className="d-flex gap-3 flex-wrap">
                        <AppLink to="admin.ai.settings.index" className="btn btn-link text-muted fw-bold text-decoration-none p-0">
                            <i className="ri-settings-3-line me-1 fs-18" /> الإعدادات
                        </AppLink>
                        <AppLink to="admin.ai.models.create" params={{ mode: 'catalog' }} className="btn btn-link text-primary fw-bold text-decoration-none p-0">
                            <i className="ri-add-circle-line me-1 fs-18" /> من الكتالوج
                        </AppLink>
                        <AppLink to="admin.ai.models.create" params={{ mode: 'custom' }} className="btn btn-link text-info fw-bold text-decoration-none p-0">
                            <i className="ri-edit-box-line me-1 fs-18" /> موديل مخصص
                        </AppLink>
                    </div>
                }
            />

            <StatGrid
                items={[
                    { variant: 'purple', icon: 'ri-cpu-line', label: 'إجمالي الموديلات', value: stats.total, hint: `${formatNumber(stats.providers)} مزود` },
                    { variant: 'green', icon: 'ri-checkbox-circle-line', label: 'نشط', value: stats.active, hint: 'جاهز للاستخدام' },
                    { variant: 'orange', icon: 'ri-pause-circle-line', label: 'معطّل', value: stats.inactive, hint: 'غير مستخدم' },
                    { variant: 'cyan', icon: 'ri-cloud-line', label: 'المزودون', value: stats.providers, hint: 'OpenAI، Claude…' },
                ]}
            />

            <div className="card custom-card data-table-card">
                <div className="card-header d-flex align-items-center gap-2">
                    <span className="fw-bold fs-16">سجل الموديلات</span>
                    <span className="table-count-badge">{formatNumber(stats.total)}</span>
                </div>
                <div className="card-body p-0">
                    <div className="table-responsive">
                        <table className="table data-table mb-0">
                            <thead>
                                <tr>
                                    <th style={{ minWidth: 160 }}>اسم الموديل</th>
                                    <th style={{ minWidth: 110 }}>المزود</th>
                                    <th style={{ minWidth: 160 }}>معرّف API</th>
                                    <th style={{ minWidth: 160 }}>القدرات</th>
                                    <th style={{ minWidth: 120 }}>افتراضي</th>
                                    <th style={{ minWidth: 120 }}>السعر $/مليون</th>
                                    <th style={{ minWidth: 90 }}>الحالة</th>
                                    <th style={{ minWidth: 120 }}>إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                {registry.length === 0 ? (
                                    <tr>
                                        <td colSpan={8}>
                                            <div className="empty-state">
                                                <div className="empty-state-icon">
                                                    <i className="ri-cpu-line" />
                                                </div>
                                                <h5 className="fw-bold mb-2">لا توجد موديلات</h5>
                                                <p className="text-muted mb-3">أضف موديلاً من الكتالوج أو أنشئ موديلاً مخصصاً.</p>
                                                <div className="d-flex gap-2 justify-content-center flex-wrap">
                                                    <AppLink to="admin.ai.models.create" params={{ mode: 'catalog' }} className="btn btn-primary btn-sm">
                                                        من الكتالوج
                                                    </AppLink>
                                                    <AppLink to="admin.ai.models.create" params={{ mode: 'custom' }} className="btn btn-light border btn-sm">
                                                        موديل مخصص
                                                    </AppLink>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                ) : (
                                    registry.map((model) => (
                                        <tr key={model.id}>
                                            <td>
                                                <AppLink to="admin.ai.models.edit" params={model.id} className="fw-bold row-title-link text-decoration-none">
                                                    {model.name}
                                                </AppLink>
                                            </td>
                                            <td>
                                                <span className="badge-soft badge-soft-info">{providerLabels[model.provider] ?? model.provider}</span>
                                            </td>
                                            <td>
                                                <code className="fs-12">{model.model_key}</code>
                                            </td>
                                            <td>
                                                {model.capabilities.map((cap) => (
                                                    <span key={cap} className="badge-soft badge-soft-primary me-1 mb-1">
                                                        {capabilityLabels[cap] ?? cap}
                                                    </span>
                                                ))}
                                            </td>
                                            <td>
                                                {model.is_default.map((cap) => (
                                                    <span key={cap} className="badge-soft badge-soft-success me-1 mb-1">
                                                        {cap}
                                                    </span>
                                                ))}
                                                {model.is_default.length === 0 && <span className="text-muted">—</span>}
                                            </td>
                                            <td dir="ltr" className="fs-12">
                                                {model.price_input != null || model.price_output != null ? (
                                                    <>
                                                        {model.price_input ?? '—'} / {model.price_output ?? '—'}
                                                    </>
                                                ) : (
                                                    <span className="text-muted">—</span>
                                                )}
                                            </td>
                                            <td>
                                                {model.is_active ? (
                                                    <span className="badge-soft badge-soft-success">نشط</span>
                                                ) : (
                                                    <span className="badge-soft badge-soft-secondary">معطّل</span>
                                                )}
                                            </td>
                                            <td>
                                                <div className="action-btn-group">
                                                    <button
                                                        type="button"
                                                        className="action-btn action-btn--view"
                                                        title="فحص الاتصال"
                                                        disabled={connection.testing === model.id}
                                                        onClick={() => connection.test({ provider: model.provider, modelKey: model.model_key, modelName: model.name }, model.id)}
                                                    >
                                                        <i className="ri-wifi-line" />
                                                    </button>
                                                    <AppLink to="admin.ai.models.edit" params={model.id} className="action-btn action-btn--edit" title="تعديل">
                                                        <i className="ri-edit-line" />
                                                    </AppLink>
                                                    <button type="button" className="action-btn action-btn--delete" title="حذف" onClick={() => remove.open(model)}>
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

            <TestConnectionModal show={connection.show} onHide={connection.hide} result={connection.result} />

            <DeleteModal
                show={!!remove.target}
                onHide={remove.close}
                onConfirm={() => remove.target && remove.run('delete', route('admin.ai.models.destroy', remove.target.id))}
                srTitle="حذف الموديل"
                title="تأكيد حذف الموديل"
                subject={remove.target?.name}
                processing={remove.processing}
            />
        </>
    );
}
