import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import EvoLayout from '@/Components/WhatsApp/EvoLayout';
import { FieldError, SendNav } from '@/Components/WhatsApp/EvoParts';

interface Props {
    to: string;
    instanceName: string;
    rotationActive: boolean;
    rotationPoolCount: number;
}

export default function Text({ to, instanceName }: Props) {
    const form = useForm({ to: to ?? '', text: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('admin.evolution-api.send.text.store'), { preserveScroll: true, onSuccess: () => form.reset('text') });
    };

    return (
        <EvoLayout pageTitle="إرسال نص" title="إرسال رسالة" subtitle="إرسال رسالة نصية عبر Evolution API" breadcrumb="إرسال">
            <SendNav current="text" instanceName={instanceName} />

            <div className="row justify-content-center">
                <div className="col-lg-8">
                    <div className="card custom-card border-0 shadow-sm">
                        <div className="card-header bg-transparent">
                            <div className="card-title mb-0">
                                <i className="ri-chat-1-line me-2 text-success" />
                                رسالة نصية
                            </div>
                        </div>
                        <div className="card-body p-4">
                            <form onSubmit={submit}>
                                <div className="mb-3">
                                    <label className="form-label fw-semibold">المستلم</label>
                                    <input
                                        type="text"
                                        name="to"
                                        className="form-control"
                                        required
                                        placeholder="905050580036 أو xxx@g.us"
                                        value={form.data.to}
                                        onChange={(e) => form.setData('to', e.target.value)}
                                    />
                                    <div className="form-text">رقم دولي أو JID مجموعة</div>
                                    <FieldError message={form.errors.to} />
                                </div>
                                <div className="mb-4">
                                    <label className="form-label fw-semibold">النص</label>
                                    <textarea
                                        name="text"
                                        className="form-control"
                                        rows={5}
                                        required
                                        placeholder="اكتب رسالتك..."
                                        value={form.data.text}
                                        onChange={(e) => form.setData('text', e.target.value)}
                                    />
                                    <FieldError message={form.errors.text} />
                                </div>
                                <button className="btn btn-success" disabled={form.processing}>
                                    <i className="ri-send-plane-line me-1" /> إرسال الآن
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </EvoLayout>
    );
}
