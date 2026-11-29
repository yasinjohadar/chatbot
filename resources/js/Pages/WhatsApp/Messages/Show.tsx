import { router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';
import Modal from 'react-bootstrap/Modal';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { DirectionBadge, MessageStatusBadge } from '@/Components/WhatsApp/EvoParts';

interface Props {
    message: {
        id: number;
        direction: string;
        wa_id: string | null;
        meta_message_id: string | null;
        type: string;
        status: string;
        body: string | null;
        created_at: string | null;
        error: string | null;
    };
}

function InfoBox({ label, children, col = 'col-md-6', full = false }: { label: string; children: ReactNode; col?: string; full?: boolean }) {
    return (
        <div className={col}>
            <div className={full ? 'p-3 rounded-3 bg-light' : 'p-3 rounded-3 bg-light h-100'}>
                <div className="text-muted fs-12 mb-1">{label}</div>
                {children}
            </div>
        </div>
    );
}

export default function Show({ message }: Props) {
    const [showRetry, setShowRetry] = useState(false);
    const [processing, setProcessing] = useState(false);
    const canRetry = ['queued', 'failed'].includes(message.status);

    const retry = () =>
        router.post(
            route('admin.whatsapp-messages.retry', message.id),
            {},
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => {
                    setProcessing(false);
                    setShowRetry(false);
                },
            },
        );

    return (
        <>
            <PageHeader
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'واتساب', to: 'admin.whatsapp-messages.index' }, { label: 'رسالة #' + message.id }]}
                title="تفاصيل الرسالة"
                subtitle={message.created_at ?? undefined}
                actions={
                    <AppLink to="admin.whatsapp-messages.index" className="btn btn-light border btn-wave">
                        <i className="ri-arrow-right-line me-1" /> رجوع
                    </AppLink>
                }
            />

            <div className="row g-4">
                <div className="col-lg-8">
                    <div className="card custom-card form-card mb-4">
                        <div className="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-message-2-line me-1 text-primary" /> معلومات الرسالة
                            </h6>
                            {canRetry && (
                                <button type="button" className="btn btn-sm btn-primary btn-wave" onClick={() => setShowRetry(true)}>
                                    <i className="ri-refresh-line me-1" /> إعادة المحاولة
                                </button>
                            )}
                        </div>
                        <div className="card-body">
                            <div className="row g-3">
                                <InfoBox label="المعرّف">
                                    <div className="fw-bold">#{message.id}</div>
                                </InfoBox>
                                <InfoBox label="الاتجاه">
                                    <div>
                                        <DirectionBadge direction={message.direction} />
                                    </div>
                                </InfoBox>
                                <InfoBox label="المستقبل">
                                    <div className="fw-bold" dir="ltr">
                                        {message.wa_id ?? '—'}
                                    </div>
                                </InfoBox>
                                <InfoBox label="Meta Message ID">
                                    <div className="fw-medium fs-13" dir="ltr">
                                        {message.meta_message_id ?? '—'}
                                    </div>
                                </InfoBox>
                                <InfoBox label="النوع">
                                    <div className="fw-bold">{message.type}</div>
                                </InfoBox>
                                <InfoBox label="الحالة">
                                    <div>
                                        <MessageStatusBadge status={message.status} />
                                    </div>
                                </InfoBox>
                                <InfoBox label="الرسالة" col="col-12" full>
                                    <div className="fw-medium">{message.body ?? '—'}</div>
                                </InfoBox>
                                <InfoBox label="تاريخ الإنشاء">
                                    <div className="fw-medium">{message.created_at}</div>
                                </InfoBox>
                            </div>

                            {message.error && (
                                <div className="alert alert-danger mt-4 mb-0">
                                    <strong>
                                        <i className="ri-error-warning-line me-1" /> خطأ:
                                    </strong>
                                    <pre className="mb-0 mt-2 fs-12">{message.error}</pre>
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </div>

            {canRetry && (
                <Modal show={showRetry} onHide={() => setShowRetry(false)} centered className="modal-user-action">
                    <Modal.Header closeButton closeLabel="إغلاق" className="border-0 pb-0">
                        <Modal.Title as="h5" className="fw-bold">
                            إعادة إرسال الرسالة
                        </Modal.Title>
                    </Modal.Header>
                    <Modal.Body>
                        <p className="text-muted mb-0">هل تريد إعادة إرسال هذه الرسالة؟</p>
                    </Modal.Body>
                    <Modal.Footer className="border-0 pt-0">
                        <button type="button" className="btn btn-light border" onClick={() => setShowRetry(false)}>
                            إلغاء
                        </button>
                        <button type="button" className="btn btn-primary" onClick={retry} disabled={processing}>
                            تأكيد
                        </button>
                    </Modal.Footer>
                </Modal>
            )}
        </>
    );
}
