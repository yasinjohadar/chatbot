import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import EvoLayout from '@/Components/WhatsApp/EvoLayout';
import { FieldError, SendNav } from '@/Components/WhatsApp/EvoParts';

interface Props {
    type: string;
    instanceName: string;
    rotationActive: boolean;
    rotationPoolCount: number;
}

export default function Advanced({ type, instanceName }: Props) {
    const form = useForm({ to: '', payload: '{}' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('admin.evolution-api.send.advanced.store', type), { preserveScroll: true });
    };

    return (
        <EvoLayout pageTitle={'إرسال ' + type} title={'إرسال ' + type} subtitle="Payload JSON حسب Evolution API" breadcrumb="إرسال">
            <SendNav current={type} instanceName={instanceName} />

            <div className="row justify-content-center">
                <div className="col-lg-8">
                    <div className="card custom-card border-0 shadow-sm">
                        <div className="card-header bg-transparent">
                            <div className="card-title mb-0">
                                <i className="ri-code-box-line me-2" />
                                {type}
                            </div>
                        </div>
                        <div className="card-body p-4">
                            <p className="text-muted small">
                                حقل <code>number</code> يُضاف تلقائياً. راجع{' '}
                                <a href="https://doc.evolution-api.com/" target="_blank" rel="noopener">
                                    التوثيق
                                </a>
                                .
                            </p>
                            <form onSubmit={submit}>
                                <div className="mb-3">
                                    <label className="form-label fw-semibold">المستلم</label>
                                    <input type="text" name="to" className="form-control" required value={form.data.to} onChange={(e) => form.setData('to', e.target.value)} />
                                    <FieldError message={form.errors.to} />
                                </div>
                                <div className="mb-3">
                                    <label className="form-label fw-semibold">Payload JSON</label>
                                    <textarea
                                        name="payload"
                                        className="form-control font-monospace"
                                        rows={12}
                                        required
                                        value={form.data.payload}
                                        onChange={(e) => form.setData('payload', e.target.value)}
                                    />
                                    <FieldError message={form.errors.payload} />
                                </div>
                                <button className="btn btn-success" disabled={form.processing}>
                                    <i className="ri-send-plane-line me-1" /> إرسال
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </EvoLayout>
    );
}
