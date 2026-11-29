import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import EvoLayout from '@/Components/WhatsApp/EvoLayout';
import { FieldError, SendNav } from '@/Components/WhatsApp/EvoParts';

interface Props {
    instanceName: string;
    rotationActive: boolean;
    rotationPoolCount: number;
}

const MEDIA_TYPES: [string, string][] = [
    ['image', 'صورة'],
    ['video', 'فيديو'],
    ['audio', 'صوت'],
    ['document', 'مستند'],
];

export default function Media({ instanceName }: Props) {
    const form = useForm({ to: '', mediatype: 'image', fileName: '', media: '', caption: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('admin.evolution-api.send.media.store'), { preserveScroll: true });
    };

    return (
        <EvoLayout pageTitle="إرسال وسائط" title="إرسال وسائط" subtitle="صورة، فيديو، صوت، أو مستند" breadcrumb="إرسال">
            <SendNav current="media" instanceName={instanceName} />

            <div className="row justify-content-center">
                <div className="col-lg-8">
                    <div className="card custom-card border-0 shadow-sm">
                        <div className="card-header bg-transparent">
                            <div className="card-title mb-0">
                                <i className="ri-image-line me-2 text-success" />
                                وسائط
                            </div>
                        </div>
                        <div className="card-body p-4">
                            <form onSubmit={submit}>
                                <div className="row g-3">
                                    <div className="col-12">
                                        <label className="form-label fw-semibold">المستلم</label>
                                        <input type="text" name="to" className="form-control" required value={form.data.to} onChange={(e) => form.setData('to', e.target.value)} />
                                        <FieldError message={form.errors.to} />
                                    </div>
                                    <div className="col-md-6">
                                        <label className="form-label fw-semibold">النوع</label>
                                        <select name="mediatype" className="form-select" value={form.data.mediatype} onChange={(e) => form.setData('mediatype', e.target.value)}>
                                            {MEDIA_TYPES.map(([v, l]) => (
                                                <option key={v} value={v}>
                                                    {l}
                                                </option>
                                            ))}
                                        </select>
                                        <FieldError message={form.errors.mediatype} />
                                    </div>
                                    <div className="col-md-6">
                                        <label className="form-label fw-semibold">اسم الملف</label>
                                        <input type="text" name="fileName" className="form-control" value={form.data.fileName} onChange={(e) => form.setData('fileName', e.target.value)} />
                                        <FieldError message={form.errors.fileName} />
                                    </div>
                                    <div className="col-12">
                                        <label className="form-label fw-semibold">رابط أو Base64</label>
                                        <input type="text" name="media" className="form-control" required value={form.data.media} onChange={(e) => form.setData('media', e.target.value)} />
                                        <FieldError message={form.errors.media} />
                                    </div>
                                    <div className="col-12">
                                        <label className="form-label fw-semibold">تعليق</label>
                                        <textarea name="caption" className="form-control" rows={2} value={form.data.caption} onChange={(e) => form.setData('caption', e.target.value)} />
                                        <FieldError message={form.errors.caption} />
                                    </div>
                                </div>
                                <button className="btn btn-success mt-3" disabled={form.processing}>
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
