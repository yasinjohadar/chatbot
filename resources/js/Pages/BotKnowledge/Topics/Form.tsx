import { useForm } from '@inertiajs/react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { BackLink, InputField, SelectField, SubmitRow, SwitchField, TextareaField } from '@/Components/BotKnowledge/Fields';

interface EditableTopic {
    id: number;
    bot_domain_id: number;
    name: string;
    keywords: string;
    reply_guidelines: string | null;
    sort_order: number;
    is_active: boolean;
}

interface Props {
    domains: { id: number; name: string }[];
    topic?: EditableTopic;
}

/** Create and edit share this page; `topic` is present when editing. */
export default function Form({ domains, topic }: Props) {
    const editing = !!topic;
    const form = useForm({
        bot_domain_id: topic ? String(topic.bot_domain_id) : '',
        name: topic?.name ?? '',
        keywords: topic?.keywords ?? '',
        reply_guidelines: topic?.reply_guidelines ?? '',
        sort_order: String(topic?.sort_order ?? 0),
        is_active: topic?.is_active ?? true,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.put(route('admin.bot-knowledge.topics.update', topic.id));
        } else {
            form.post(route('admin.bot-knowledge.topics.store'));
        }
    };

    return (
        <>
            <PageHeader
                title={editing ? `تعديل موضوع: ${topic.name}` : 'موضوع جديد'}
                pageTitle={editing ? 'تعديل موضوع' : 'موضوع جديد'}
                breadcrumbs={[
                    { label: 'لوحة التحكم', to: 'admin.dashboard' },
                    { label: 'مجيب آلي', to: 'admin.bot-knowledge.topics.index' },
                    { label: editing ? 'تعديل موضوع' : 'موضوع جديد' },
                ]}
                actions={<BackLink to="admin.bot-knowledge.topics.index" />}
            />

            {!editing && domains.length === 0 && (
                <div className="alert alert-warning">
                    يجب إضافة <AppLink to="admin.bot-knowledge.domains.create">نطاق</AppLink> واحد على الأقل قبل إضافة مواضيع.
                </div>
            )}

            <div className="row g-4">
                <div className="col-lg-8">
                    <div className="card custom-card form-card">
                        <div className="card-body">
                            <form onSubmit={submit}>
                                <SelectField form={form} name="bot_domain_id" label="النطاق" required placeholder="اختر نطاقاً" options={domains} />
                                <InputField form={form} name="name" label="اسم الموضوع" required placeholder="مثال: رسوم التسجيل" />
                                <TextareaField
                                    form={form}
                                    name="keywords"
                                    label="كلمات مفتاحية"
                                    rows={2}
                                    placeholder="افصل بينها بفاصلة أو سطر جديد"
                                    help="تساعد المجيب الآلي على ربط سؤال المستخدم بهذا الموضوع."
                                />
                                <TextareaField form={form} name="reply_guidelines" label="إرشادات الرد" rows={4} placeholder="كيف يجب أن يجيب المجيب الآلي على أسئلة هذا الموضوع؟" />
                                <InputField form={form} name="sort_order" label="ترتيب العرض" type="number" min={0} />
                                <SwitchField form={form} name="is_active" label="نشط" />
                                <SubmitRow cancelTo="admin.bot-knowledge.topics.index" processing={form.processing} />
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}
