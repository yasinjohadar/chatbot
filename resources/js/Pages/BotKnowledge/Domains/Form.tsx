import { useForm } from '@inertiajs/react';
import PageHeader from '@/Components/ui/PageHeader';
import { BackLink, InputField, SubmitRow, SwitchField, TextareaField } from '@/Components/BotKnowledge/Fields';

interface EditableDomain {
    id: number;
    name: string;
    description: string | null;
    sort_order: number;
    is_active: boolean;
}

/** Create and edit share this page; `domain` is present when editing. */
export default function Form({ domain }: { domain?: EditableDomain }) {
    const editing = !!domain;
    const form = useForm({
        name: domain?.name ?? '',
        description: domain?.description ?? '',
        sort_order: String(domain?.sort_order ?? 0),
        is_active: domain?.is_active ?? true,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.put(route('admin.bot-knowledge.domains.update', domain.id));
        } else {
            form.post(route('admin.bot-knowledge.domains.store'));
        }
    };

    return (
        <>
            <PageHeader
                title={editing ? `تعديل نطاق: ${domain.name}` : 'نطاق جديد'}
                pageTitle={editing ? 'تعديل نطاق' : 'نطاق جديد'}
                subtitle={editing ? undefined : 'حدّد نطاق معرفة جديد للمجيب الآلي'}
                breadcrumbs={[
                    { label: 'لوحة التحكم', to: 'admin.dashboard' },
                    { label: 'مجيب آلي', to: 'admin.bot-knowledge.domains.index' },
                    { label: editing ? 'تعديل نطاق' : 'نطاق جديد' },
                ]}
                actions={<BackLink to="admin.bot-knowledge.domains.index" />}
            />

            <div className="row g-4">
                <div className="col-lg-8">
                    <div className="card custom-card form-card">
                        <div className="card-body">
                            <form onSubmit={submit}>
                                <InputField form={form} name="name" label="اسم النطاق" required placeholder="مثال: القبول والتسجيل" />
                                <TextareaField form={form} name="description" label="الوصف" rows={3} />
                                <InputField form={form} name="sort_order" label="ترتيب العرض" type="number" min={0} />
                                <SwitchField form={form} name="is_active" label="نشط" />
                                <SubmitRow cancelTo="admin.bot-knowledge.domains.index" processing={form.processing} />
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}
