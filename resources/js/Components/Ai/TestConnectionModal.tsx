import Modal from 'react-bootstrap/Modal';
import { useState } from 'react';
import { http, HttpError } from '@/lib/http';

interface TestOptions {
    provider?: string;
    modelKey?: string;
    modelName?: string;
    providerKey?: string | null;
}

type Result =
    | { state: 'loading'; name: string }
    | { state: 'success'; message: string; reply?: string | null }
    | { state: 'error'; message: string };

interface TestResponse {
    success: boolean;
    message?: string;
    reply?: string | null;
}

/**
 * Port of admin/ai/models/_test-connection.blade.php (window.testAiModelConnection):
 * POSTs to admin.ai.models.test-connection and shows the result in #aiTestConnectionModal.
 */
export function useAiConnectionTest() {
    const [show, setShow] = useState(false);
    const [result, setResult] = useState<Result>({ state: 'loading', name: '' });
    const [testing, setTesting] = useState<string | null>(null);

    const test = async ({ provider, modelKey, modelName, providerKey }: TestOptions, triggerId = 'form') => {
        if (!provider || !modelKey) {
            alert('اختر المزود وأدخل معرّف الموديل أولاً.');
            return;
        }

        setResult({ state: 'loading', name: modelName || modelKey });
        setShow(true);
        setTesting(triggerId);

        try {
            const body: Record<string, string> = { provider, model_key: modelKey };
            if (providerKey) body.provider_key = providerKey;

            let data: TestResponse;
            try {
                data = await http.post<TestResponse>(route('admin.ai.models.test-connection'), body);
            } catch (err) {
                // 422 still carries { success: false, message } (or a validation message).
                if (err instanceof HttpError && err.data && typeof err.data === 'object') {
                    data = err.data as TestResponse;
                } else {
                    throw err;
                }
            }

            setResult(data.success ? { state: 'success', message: data.message ?? '', reply: data.reply } : { state: 'error', message: data.message || 'فشل الاتصال' });
        } catch (err) {
            setResult({ state: 'error', message: 'تعذّر إتمام الطلب: ' + (err instanceof Error ? err.message : String(err)) });
        } finally {
            setTesting(null);
        }
    };

    return { show, hide: () => setShow(false), result, test, testing };
}

export default function TestConnectionModal({ show, onHide, result }: { show: boolean; onHide: () => void; result: Result }) {
    return (
        <Modal show={show} onHide={onHide} centered id="aiTestConnectionModal" aria-labelledby="aiTestConnectionModalLabel">
            <div className="modal-header">
                <h5 className="modal-title" id="aiTestConnectionModalLabel">
                    فحص اتصال الموديل
                </h5>
                <button type="button" className="btn-close" aria-label="إغلاق" onClick={onHide} />
            </div>
            <div className="modal-body">
                <div id="ai-test-connection-result">
                    {result.state === 'loading' && (
                        <div className="text-center text-muted py-3">
                            <div className="spinner-border spinner-border-sm me-2" role="status" />
                            {result.name ? (
                                <>
                                    جاري فحص: <strong>{result.name}</strong>…
                                </>
                            ) : (
                                'جاري فحص الاتصال…'
                            )}
                        </div>
                    )}
                    {result.state === 'success' && (
                        <div className="alert alert-success mb-0">
                            <i className="ri-checkbox-circle-line me-1" />
                            {result.message}
                            {result.reply && (
                                <>
                                    <hr className="my-2" />
                                    <small className="text-muted">رد الموديل: {result.reply}</small>
                                </>
                            )}
                        </div>
                    )}
                    {result.state === 'error' && (
                        <div className="alert alert-danger mb-0">
                            <i className="ri-error-warning-line me-1" />
                            {result.message}
                        </div>
                    )}
                </div>
            </div>
            <div className="modal-footer">
                <button type="button" className="btn btn-light" onClick={onHide}>
                    إغلاق
                </button>
            </div>
        </Modal>
    );
}
