import { useForm } from '@inertiajs/react';
import PageHeader from '@/Components/ui/PageHeader';
import { BackLink, InputField, SubmitRow } from '@/Components/BotKnowledge/Fields';
import { cx } from '@/lib/format';

export default function Create() {
    const form = useForm({
        title: '',
        file: null as File | null,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(route('admin.bot-knowledge.documents.store'), { forceFormData: true });
    };

    return (
        <>
            <PageHeader
                title="رفع مستند معرفة"
                pageTitle="رفع مستند"
                breadcrumbs={[
                    { label: 'لوحة التحكم', to: 'admin.dashboard' },
                    { label: 'مجيب آلي', to: 'admin.bot-knowledge.documents.index' },
                    { label: 'رفع مستند' },
                ]}
                actions={<BackLink to="admin.bot-knowledge.documents.index" />}
            />

            <div className="row g-4">
                <div className="col-lg-8">
                    <div className="card custom-card form-card">
                        <div className="card-body">
                            <div className="alert alert-info">
                                الصيغ المدعومة: <strong>.docx</strong> و <strong>.txt</strong> و <strong>.md</strong> (أفضل نتيجة)، و <strong>.pdf</strong> النصي (ملفات الصور الممسوحة ضوئياً لا تُقرأ).
                                الحد الأقصى لحجم الملف 10 ميجابايت.
                            </div>
                            <form onSubmit={submit}>
                                <InputField form={form} name="title" label="عنوان المستند" required placeholder="مثال: دليل الأسعار 2026" />

                                <div className="mb-3">
                                    <label htmlFor="file" className="form-label">
                                        الملف <span className="text-danger">*</span>
                                    </label>
                                    <input
                                        type="file"
                                        className={cx('form-control', form.errors.file && 'is-invalid')}
                                        id="file"
                                        name="file"
                                        accept=".txt,.md,.pdf,.docx"
                                        required
                                        onChange={(e) => form.setData('file', e.target.files?.[0] ?? null)}
                                    />
                                    {form.errors.file && <div className="invalid-feedback">{form.errors.file}</div>}
                                </div>

                                <SubmitRow cancelTo="admin.bot-knowledge.documents.index" processing={form.processing} icon="ri-upload-line" label="رفع ومعالجة" />
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}
