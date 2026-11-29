import { useEffect, useRef, useState } from 'react';
import AppLink from '@/Components/ui/AppLink';
import EvoLayout from '@/Components/WhatsApp/EvoLayout';
import { InlineAlert, type InlineAlertState } from '@/Components/WhatsApp/EvoParts';
import { HttpError, http } from '@/lib/http';

interface Props {
    instance: { instance_name: string; connection_status: string | null; connected: boolean; qr_src: string | null };
}

interface QrResponse {
    success?: boolean;
    qr?: string | null;
    message?: string | null;
}

interface StatusResponse {
    success?: boolean;
    state?: string | null;
    message?: string;
}

/** JSON body of a failed request (the endpoints answer 422 with {success:false, message}). */
const errorBody = <T,>(e: unknown): T | null => (e instanceof HttpError && e.data && typeof e.data === 'object' ? (e.data as T) : null);

export default function Connect({ instance }: Props) {
    const [qrSrc, setQrSrc] = useState(instance.qr_src);
    const [state, setState] = useState(instance.connection_status);
    const [msg, setMsg] = useState<InlineAlertState | null>(null);
    const autoFetched = useRef(false);
    const params = { instanceName: instance.instance_name };
    const open = state === 'open';

    const fetchQr = async () => {
        setMsg({ message: 'جاري جلب QR...', type: 'info' });
        let data: QrResponse | null;
        try {
            data = await http.get<QrResponse>(route('admin.evolution-api.instances.qr', params));
        } catch (e) {
            data = errorBody<QrResponse>(e);
            if (!data) {
                setMsg({ message: 'خطأ: ' + (e instanceof Error ? e.message : String(e)), type: 'danger' });
                return;
            }
        }
        if (data.qr) {
            setQrSrc(data.qr.startsWith('data:') ? data.qr : 'data:image/png;base64,' + data.qr);
            setMsg({ message: 'تم جلب QR — امسحه من واتساب', type: 'success' });
        } else {
            setMsg({ message: data.message || 'لم يُرجَع QR', type: 'danger' });
        }
    };

    const checkStatus = async () => {
        let data: StatusResponse | null;
        try {
            data = await http.get<StatusResponse>(route('admin.evolution-api.instances.status', params));
        } catch (e) {
            data = errorBody<StatusResponse>(e);
            if (!data) {
                setMsg({ message: 'خطأ: ' + (e instanceof Error ? e.message : String(e)), type: 'danger' });
                return;
            }
        }
        if (!data.success) {
            setMsg({ message: data.message || 'فشل التحقق', type: 'danger' });
            return;
        }
        const isOpen = data.state === 'open';
        setState(data.state || 'unknown');
        setMsg({ message: isOpen ? 'متصل بنجاح!' : 'الحالة: ' + (data.state || 'غير متصل'), type: isOpen ? 'success' : 'warning' });
    };

    // Auto-fetch QR on page load when not connected
    useEffect(() => {
        if (!instance.connected && !autoFetched.current) {
            autoFetched.current = true;
            void fetchQr();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    return (
        <EvoLayout pageTitle="ربط Instance" title={'ربط QR — ' + instance.instance_name} subtitle="امسح الرمز من تطبيق واتساب على الهاتف" breadcrumb="QR">
            <div className="row justify-content-center">
                <div className="col-lg-6">
                    <div className="card custom-card border-0 shadow-sm text-center">
                        <div className="card-header bg-transparent">
                            <div className="card-title mb-0">
                                <i className="ri-qr-code-line me-2" />
                                {instance.instance_name}
                            </div>
                        </div>
                        <div className="card-body p-4">
                            <p className="mb-3">
                                الحالة:{' '}
                                <span id="conn-state" className={`badge bg-${open ? 'success' : 'secondary'}-transparent text-${open ? 'success' : 'secondary'} fs-13`}>
                                    {state}
                                </span>
                            </p>

                            <div id="qr-wrap" className="mb-4 p-3 bg-light rounded d-inline-block">
                                {qrSrc ? (
                                    <img src={qrSrc} alt="QR" className="rounded" style={{ maxWidth: 260 }} />
                                ) : (
                                    <div className="text-muted py-5 px-4">
                                        <i className="ri-qr-code-line fs-48 d-block mb-2 opacity-50" />
                                        اضغط «جلب QR»
                                    </div>
                                )}
                            </div>

                            <InlineAlert alert={msg} className="mb-3" />

                            <div className="d-flex flex-wrap justify-content-center gap-2">
                                <button type="button" id="fetch-qr" className="btn btn-success" onClick={fetchQr}>
                                    <i className="ri-refresh-line me-1" /> جلب QR
                                </button>
                                <button type="button" id="check-status" className="btn btn-outline-success" onClick={checkStatus}>
                                    <i className="ri-link me-1" /> تحقق من الاتصال
                                </button>
                                <AppLink to="admin.evolution-api.instances.index" className="btn btn-light border">
                                    رجوع
                                </AppLink>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </EvoLayout>
    );
}
