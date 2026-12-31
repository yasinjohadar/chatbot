import { useForm } from '@inertiajs/react';
import PageHeader from '@/Components/ui/PageHeader';
import { BackLink, SelectField, SubmitRow, SwitchField, TextareaField } from '@/Components/BotKnowledge/Fields';

interface EditableAnswer {
    id: number;
    question: string;
    answer: string;
    audience: 'customer' | 'technical' | 'both';
    is_active: boolean;
    indexed: boolean;
}

export const AUDIENCE_OPTIONS = [
    { id: 'technical', name: 'المساعد التقني (المجموعات)' },
    { id: 'customer', name: 'خدمة العملاء (الخاص)' },
    { id: 'both', name: 'كلاهما' },
];

/** Create and edit share this page; `answer` is present when editing. */
export default function Form({ answer }: { answer?: EditableAnswer }) {
    const editing = !!answer;
    const form = useForm({
        question: answer?.question ?? '',
        answer: answer?.answer ?? '',
        audience: answer?.audience ?? 'technical',
        is_active: answer?.is_active ?? true,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.put(route('admin.bot-knowledge.approved-answers.update', answer.id));
        } else {
            form.post(route('admin.bot-knowledge.approved-answers.store'));
        }
    };

    return (
        <>
            <PageHeader
                title={editing ? 'تعديل جواب معتمد' : 'جواب معتمد جديد'}
                breadcrumbs={[
                    { label: 'لوحة التحكم', to: 'admin.dashboard' },
                    { label: 'أجوبة معتمدة', to: 'admin.bot-knowledge.approved-answers.index' },
                    { label: editing ? 'تعديل' : 'جديد' },
                ]}
                actions={<BackLink to="admin.bot-knowledge.approved-answers.index" />}
            />

            <div className="row g-4">
                <div className="col-lg-9">
                    <div className="card custom-card form-card">
                        <div className="card-body">
                            {editing && !answer.indexed && <div className="alert alert-warning py-2 small">هذا الجواب غير مفهرس بعد، فلا يستخدمه البوت. الحفظ يعيد محاولة الفهرسة.</div>}
                            <form onSubmit={submit}>
                                <TextareaField
                                    form={form}
                                    name="question"
                                    label="السؤال"
                                    required
                                    rows={2}
                                    help="اكتبه بصيغة عامة كما قد يسأله الطلاب؛ البوت يطابق الأسئلة بالمعنى لا بالحرف."
                                />
                                <TextareaField
                                    form={form}
                                    name="answer"
                                    label="الجواب الصحيح"
                                    required
                                    rows={10}
                                    dir="auto"
                                    help="يلتزم البوت بمضمونه (الحقائق والأرقام والكود) ويمكنه إعادة صياغته. ضع الكود بين ```."
                                />
                                <SelectField form={form} name="audience" label="يُستخدم في" options={AUDIENCE_OPTIONS} wrapper="col-md-6 mb-3" />
                                <SwitchField form={form} name="is_active" label="مفعّل" />
                                <SubmitRow cancelTo="admin.bot-knowledge.approved-answers.index" processing={form.processing} />
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}
