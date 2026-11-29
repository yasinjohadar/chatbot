import { router } from '@inertiajs/react';
import Modal from 'react-bootstrap/Modal';
import { useState } from 'react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { StatGrid } from '@/Components/ui/Cards';
import DeleteModal from '@/Components/ui/DeleteModal';
import { useToasts } from '@/Components/ui/Toasts';
import { useConfirmAction } from '@/hooks/useConfirmAction';
import { http, HttpError } from '@/lib/http';
import { formatNumber } from '@/lib/format';

export interface EmailSettingRow {
    id: number;
    provider: string;
    provider_name: string;
    mail_host: string;
    mail_port: number;
    mail_from_address: string;
    mail_encryption: string;
    is_active: boolean;
    test_status: string | null;
    last_tested_at: string | null;
}

interface Props {
    settings: EmailSettingRow[];
    activeSettings: { provider_name: string; mail_from_address: string; mail_encryption: string; last_tested_at: string | null } | null;
    stats: { total: number; active: number; inactive: number; tested: number };
}

function ProviderIcon({ provider }: { provider: string }) {
    if (provider === 'gmail') return <i className="ri-google-fill text-danger fs-18" />;
    if (provider === 'outlook') return <i className="ri-microsoft-fill text-info fs-18" />;
    return <i className="ri-mail-settings-line text-primary fs-18" />;
}

export default function Index({ settings, activeSettings, stats }: Props) {
    const remove = useConfirmAction<EmailSettingRow>();
    const toasts = useToasts();
    const [testFor, setTestFor] = useState<EmailSettingRow | null>(null);
    const [testEmail, setTestEmail] = useState('');
    const [sending, setSending] = useState(false);

    const openTest = (setting: EmailSettingRow) => {
        setTestEmail(setting.mail_from_address);
        setTestFor(setting);
    };

    const sendTestEmail = async () => {
        if (!testFor) return;
        if (!testEmail) {
            alert('الرجاء إدخال بريد إلكتروني صحيح');
            return;
        }

        setSending(true);
        try {
            const result = await http.post<{ success: boolean; message: string }>(route('admin.settings.email.test', testFor.id), { test_email: testEmail });
            if (result.success) {
                toasts.push('success', result.message);
                setTestFor(null);
                router.reload();
            } else {
                alert('❌ ' + result.message);
            }
        } catch (error) {
            if (error instanceof HttpError && error.data && typeof error.data === 'object' && 'message' in error.data) {
                alert('❌ ' + String((error.data as { message: unknown }).message));
                // A failed SMTP test is recorded server-side: refresh the "last test" column.
                router.reload();
            } else {
                alert('❌ حدث خطأ أثناء إرسال البريد الاختباري');
            }
        } finally {
            setSending(false);
        }
    };

    return (
        <>
            {toasts.container}

            <PageHeader
                title="إعدادات البريد الإلكتروني (SMTP)"
                pageTitle="إعدادات البريد"
                subtitle="إدارة إعدادات إرسال البريد الإلكتروني"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'الإعدادات' }, { label: 'البريد الإلكتروني' }]}
                actions={
                    <AppLink to="admin.settings.email.create" className="btn btn-link text-primary fw-bold text-decoration-none p-0">
                        <i className="ri-add-circle-line me-1 fs-18" /> إضافة إعدادات
                    </AppLink>
                }
            />

            {!activeSettings && (
                <div className="alert alert-warning border-0 shadow-sm mb-4 rounded-3" role="alert">
                    <i className="ri-error-warning-line me-1" />
                    <strong>تنبيه:</strong> لا توجد إعدادات بريد نشطة. أضف وفعّل إعدادات SMTP لإرسال البريد.
                </div>
            )}

            <StatGrid
                items={[
                    { variant: 'purple', icon: 'ri-mail-settings-line', label: 'إجمالي الإعدادات', value: stats.total, hint: 'محفوظة' },
                    { variant: 'green', icon: 'ri-checkbox-circle-line', label: 'نشطة', value: stats.active, hint: activeSettings ? 'جاهزة للإرسال' : 'لا يوجد' },
                    { variant: 'orange', icon: 'ri-pause-circle-line', label: 'غير نشطة', value: stats.inactive, hint: 'احتياطية' },
                    { variant: 'cyan', icon: 'ri-test-tube-line', label: 'تم اختبارها', value: stats.tested, hint: 'اختبار SMTP' },
                ]}
            />

            {activeSettings && (
                <div className="card custom-card form-card border-success mb-4">
                    <div className="card-header bg-success bg-opacity-10">
                        <h6 className="mb-0 fw-semibold fs-15 text-success">
                            <i className="ri-mail-check-line me-1" /> الإعدادات النشطة حالياً
                        </h6>
                    </div>
                    <div className="card-body">
                        <div className="row g-3">
                            <div className="col-md-3">
                                <div className="p-3 rounded-3 bg-light h-100">
                                    <div className="text-muted fs-12 mb-1">المزود</div>
                                    <div className="fw-bold">{activeSettings.provider_name}</div>
                                </div>
                            </div>
                            <div className="col-md-3">
                                <div className="p-3 rounded-3 bg-light h-100">
                                    <div className="text-muted fs-12 mb-1">البريد المرسل</div>
                                    <div className="fw-bold" dir="ltr">
                                        {activeSettings.mail_from_address}
                                    </div>
                                </div>
                            </div>
                            <div className="col-md-3">
                                <div className="p-3 rounded-3 bg-light h-100">
                                    <div className="text-muted fs-12 mb-1">التشفير</div>
                                    <div className="fw-bold">{activeSettings.mail_encryption}</div>
                                </div>
                            </div>
                            <div className="col-md-3">
                                <div className="p-3 rounded-3 bg-light h-100">
                                    <div className="text-muted fs-12 mb-1">آخر اختبار</div>
                                    <div className="fw-bold">{activeSettings.last_tested_at ?? 'لم يُختبر'}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            )}

            <div className="card custom-card data-table-card">
                <div className="card-header d-flex align-items-center gap-2">
                    <span className="fw-bold fs-16">جميع الإعدادات المحفوظة</span>
                    <span className="table-count-badge">{formatNumber(stats.total)}</span>
                </div>
                <div className="card-body p-0">
                    {settings.length > 0 ? (
                        <div className="table-responsive">
                            <table className="table data-table mb-0">
                                <thead>
                                    <tr>
                                        <th style={{ minWidth: 130 }}>المزود</th>
                                        <th style={{ minWidth: 140 }}>SMTP Host</th>
                                        <th style={{ minWidth: 70 }}>Port</th>
                                        <th style={{ minWidth: 160 }}>البريد</th>
                                        <th style={{ minWidth: 90 }}>التشفير</th>
                                        <th style={{ minWidth: 90 }}>الحالة</th>
                                        <th style={{ minWidth: 120 }}>آخر اختبار</th>
                                        <th style={{ minWidth: 150 }}>إجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {settings.map((setting) => (
                                        <tr key={setting.id}>
                                            <td>
                                                <div className="d-flex align-items-center gap-2">
                                                    <ProviderIcon provider={setting.provider} />
                                                    <span className="fw-medium">{setting.provider_name}</span>
                                                </div>
                                            </td>
                                            <td>
                                                <code className="fs-12">{setting.mail_host}</code>
                                            </td>
                                            <td>
                                                <span className="badge-soft badge-soft-secondary">{setting.mail_port}</span>
                                            </td>
                                            <td>
                                                <span dir="ltr" className="text-primary">
                                                    {setting.mail_from_address}
                                                </span>
                                            </td>
                                            <td>
                                                <span className="badge-soft badge-soft-info">{setting.mail_encryption}</span>
                                            </td>
                                            <td>
                                                {setting.is_active ? (
                                                    <span className="badge-soft badge-soft-success">نشط</span>
                                                ) : (
                                                    <span className="badge-soft badge-soft-secondary">غير نشط</span>
                                                )}
                                            </td>
                                            <td>
                                                {setting.test_status ? (
                                                    <>
                                                        {setting.test_status === 'success' ? (
                                                            <span className="badge-soft badge-soft-success">
                                                                <i className="ri-check-line" /> نجح
                                                            </span>
                                                        ) : (
                                                            <span className="badge-soft badge-soft-danger">
                                                                <i className="ri-close-line" /> فشل
                                                            </span>
                                                        )}
                                                        {setting.last_tested_at && <small className="d-block text-muted mt-1">{setting.last_tested_at}</small>}
                                                    </>
                                                ) : (
                                                    <span className="text-muted fs-12">لم يُختبر</span>
                                                )}
                                            </td>
                                            <td>
                                                <div className="action-btn-group">
                                                    <button type="button" className="action-btn action-btn--view" title="اختبار" onClick={() => openTest(setting)}>
                                                        <i className="ri-send-plane-line" />
                                                    </button>
                                                    {!setting.is_active && (
                                                        <form
                                                            className="d-inline"
                                                            onSubmit={(e) => {
                                                                e.preventDefault();
                                                                router.post(route('admin.settings.email.activate', setting.id), {}, { preserveScroll: true });
                                                            }}
                                                        >
                                                            <button type="submit" className="action-btn action-btn--edit" title="تفعيل">
                                                                <i className="ri-check-double-line" />
                                                            </button>
                                                        </form>
                                                    )}
                                                    <AppLink to="admin.settings.email.edit" params={setting.id} className="action-btn action-btn--edit" title="تعديل">
                                                        <i className="ri-edit-line" />
                                                    </AppLink>
                                                    {!setting.is_active && (
                                                        <button type="button" className="action-btn action-btn--delete" title="حذف" onClick={() => remove.open(setting)}>
                                                            <i className="ri-delete-bin-line" />
                                                        </button>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <div className="empty-state py-5">
                            <div className="empty-state-icon">
                                <i className="ri-mail-settings-line" />
                            </div>
                            <h5 className="fw-bold mb-2">لا توجد إعدادات بريد</h5>
                            <p className="text-muted mb-3">أضف إعدادات SMTP جديدة للبدء.</p>
                            <AppLink to="admin.settings.email.create" className="btn btn-primary btn-sm">
                                <i className="ri-add-line me-1" /> إضافة إعدادات
                            </AppLink>
                        </div>
                    )}
                </div>
            </div>

            <DeleteModal
                show={!!remove.target}
                onHide={remove.close}
                onConfirm={() => remove.target && remove.run('delete', route('admin.settings.email.destroy', remove.target.id))}
                srTitle="حذف الإعدادات"
                title="تأكيد حذف الإعدادات"
                subject={remove.target && `${remove.target.provider_name} — ${remove.target.mail_from_address}`}
                processing={remove.processing}
            />

            <Modal show={!!testFor} onHide={() => setTestFor(null)} centered id="testEmailModal">
                <div className="modal-header border-0 pb-0">
                    <h5 className="modal-title fw-bold">اختبار إعدادات البريد</h5>
                    <button type="button" className="btn-close ms-auto" onClick={() => setTestFor(null)} />
                </div>
                <div className="modal-body">
                    <div className="alert alert-info border-0 mb-3">
                        <i className="ri-information-line me-1" />
                        سيتم إرسال بريد اختباري للتأكد من صحة الإعدادات.
                    </div>
                    <label className="form-label fw-semibold">البريد للاختبار</label>
                    <input
                        type="email"
                        className="form-control form-input-enhanced"
                        id="testEmailInput"
                        placeholder="test@example.com"
                        dir="ltr"
                        required
                        value={testEmail}
                        onChange={(e) => setTestEmail(e.target.value)}
                    />
                </div>
                <div className="modal-footer border-0 pt-0">
                    <button type="button" className="btn btn-light border" onClick={() => setTestFor(null)}>
                        إلغاء
                    </button>
                    <button type="button" className="btn btn-primary" id="sendTestEmailBtn" disabled={sending} onClick={sendTestEmail}>
                        {sending ? (
                            <>
                                <span className="spinner-border spinner-border-sm me-1" /> جاري الإرسال...
                            </>
                        ) : (
                            <>
                                <i className="ri-send-plane-line me-1" /> إرسال اختبار
                            </>
                        )}
                    </button>
                </div>
            </Modal>
        </>
    );
}
