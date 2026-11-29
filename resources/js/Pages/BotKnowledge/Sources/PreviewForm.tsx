import { useForm } from '@inertiajs/react';
import PageHeader from '@/Components/ui/PageHeader';
import { cx } from '@/lib/format';

export default function PreviewForm() {
    const form = useForm({ question: '' });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(route('admin.bot-knowledge.sources.preview'));
    };

    return (
        <>
            <PageHeader
                title="معاينة الاسترجاع (RAG)"
                pageTitle="معاينة استرجاع المعرفة"
                subtitle="جرّب سؤالاً لترى المقاطع التي سيحقنها المجيب الآلي"
                breadcrumbs={[{ label: 'مصادر المعرفة', to: 'admin.bot-knowledge.sources.index' }, { label: 'معاينة' }]}
            />

            <div className="card custom-card">
                <div className="card-body">
                    <form onSubmit={submit}>
                        <label className="form-label">السؤال</label>
                        <textarea
                            name="question"
                            className={cx('form-control', form.errors.question && 'is-invalid')}
                            rows={3}
                            required
                            placeholder="مثال: كيف أعرف قائمة في بايثون؟"
                            value={form.data.question}
                            onChange={(e) => form.setData('question', e.target.value)}
                        />
                        {form.errors.question && <div className="invalid-feedback">{form.errors.question}</div>}
                        <button type="submit" className="btn btn-primary mt-3" disabled={form.processing}>
                            استرجاع
                        </button>
                    </form>
                </div>
            </div>
        </>
    );
}
