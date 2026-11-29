import { useForm } from '@inertiajs/react';
import PageHeader from '@/Components/ui/PageHeader';
import { BackLink, InputField, SubmitRow, SwitchField, TextareaField } from '@/Components/BotKnowledge/Fields';

interface EditableFact {
    id: number;
    title: string;
    exact_text: string;
    priority: number;
    starts_at: string | null;
    ends_at: string | null;
    is_active: boolean;
}

/** Create and edit share this page; `fact` is present when editing. */
export default function Form({ fact }: { fact?: EditableFact }) {
    const editing = !!fact;
    const form = useForm({
        title: fact?.title ?? '',
        exact_text: fact?.exact_text ?? '',
        priority: String(fact?.priority ?? 0),
        starts_at: fact?.starts_at ?? '',
        ends_at: fact?.ends_at ?? '',
        is_active: fact?.is_active ?? true,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.put(route('admin.bot-knowledge.marketing-facts.update', fact.id));
        } else {
            form.post(route('admin.bot-knowledge.marketing-facts.store'));
        }
    };

    return (
        <>
            <PageHeader
                title={editing ? `تعديل: ${fact.title}` : 'حقيقة تسويقية جديدة'}
                pageTitle={editing ? 'تعديل حقيقة تسويقية' : 'حقيقة تسويقية جديدة'}
                breadcrumbs={[
                    { label: 'لوحة التحكم', to: 'admin.dashboard' },
                    { label: 'مجيب آلي', to: 'admin.bot-knowledge.marketing-facts.index' },
                    { label: editing ? 'تعديل' : 'حقيقة جديدة' },
                ]}
                actions={<BackLink to="admin.bot-knowledge.marketing-facts.index" />}
            />

            <div className="row g-4">
                <div className="col-lg-8">
                    <div className="card custom-card form-card">
                        <div className="card-body">
                            <form onSubmit={submit}>
                                <InputField form={form} name="title" label="العنوان" required placeholder="مثال: عرض التسجيل المبكر" />
                                <TextareaField
                                    form={form}
                                    name="exact_text"
                                    label="النص الدقيق"
                                    required
                                    rows={3}
                                    placeholder="النص الحرفي الذي يجب استخدامه دون تغيير أو تقدير"
                                    help="يجب على المجيب الآلي نقل هذا النص كما هو دون اختلاق أرقام أو تفاصيل إضافية."
                                />

                                <div className="row">
                                    <InputField
                                        form={form}
                                        name="priority"
                                        label="الأولوية"
                                        wrapper="col-md-4 mb-3"
                                        type="number"
                                        min={0}
                                        max={1000}
                                        help="الأعلى يظهر أولاً في التعليمات."
                                    />
                                    <InputField form={form} name="starts_at" label="تاريخ البدء (اختياري)" wrapper="col-md-4 mb-3" type="date" />
                                    <InputField form={form} name="ends_at" label="تاريخ الانتهاء (اختياري)" wrapper="col-md-4 mb-3" type="date" />
                                </div>

                                <SwitchField form={form} name="is_active" label="نشط" />
                                <SubmitRow cancelTo="admin.bot-knowledge.marketing-facts.index" processing={form.processing} />
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}
