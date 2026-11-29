import { useForm } from '@inertiajs/react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { cx } from '@/lib/format';
import AudienceSelect, { type Audience } from '@/Components/BotKnowledge/AudienceSelect';

interface EditableSource {
    id: number;
    name: string;
    type: string;
    type_label: string;
    source_uri: string | null;
    bot_domain_id: number | null;
    audience: Audience;
    max_pages: number;
    refresh_hours: number;
    is_active: boolean;
}

interface Props {
    domains: { id: number; name: string }[];
    source: EditableSource;
}

export default function Edit({ domains, source }: Props) {
    const form = useForm({
        name: source.name,
        source_uri: source.source_uri ?? '',
        bot_domain_id: source.bot_domain_id ? String(source.bot_domain_id) : '',
        audience: source.audience ?? 'both',
        max_pages: String(source.max_pages ?? ''),
        refresh_hours: String(source.refresh_hours ?? ''),
        is_active: source.is_active,
    });
    const { data, setData, errors } = form;
    const hasUri = source.type === 'url' || source.type === 'site';

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.put(route('admin.bot-knowledge.sources.update', source.id));
    };

    const err = (name: keyof typeof errors) => errors[name] && <div className="invalid-feedback">{errors[name]}</div>;

    return (
        <>
            <PageHeader
                title={`تعديل: ${source.name}`}
                pageTitle="تعديل مصدر معرفة"
                breadcrumbs={[{ label: 'مصادر المعرفة', to: 'admin.bot-knowledge.sources.index' }, { label: 'تعديل' }]}
            />

            <div className="card custom-card">
                <div className="card-body">
                    <form onSubmit={submit}>
                        <div className="row g-3">
                            <div className="col-md-6">
                                <label className="form-label">الاسم</label>
                                <input type="text" name="name" className={cx('form-control', errors.name && 'is-invalid')} value={data.name} onChange={(e) => setData('name', e.target.value)} required />
                                {err('name')}
                            </div>
                            <div className="col-md-6">
                                <label className="form-label">النوع</label>
                                <input type="text" className="form-control" value={source.type_label} disabled />
                            </div>
                            {hasUri && (
                                <div className="col-md-12">
                                    <label className="form-label">الرابط</label>
                                    <input
                                        type="url"
                                        name="source_uri"
                                        className={cx('form-control', errors.source_uri && 'is-invalid')}
                                        value={data.source_uri}
                                        onChange={(e) => setData('source_uri', e.target.value)}
                                        required
                                    />
                                    {err('source_uri')}
                                </div>
                            )}
                            <div className="col-md-4">
                                <label className="form-label">ربط بنطاق</label>
                                <select name="bot_domain_id" className={cx('form-select', errors.bot_domain_id && 'is-invalid')} value={data.bot_domain_id} onChange={(e) => setData('bot_domain_id', e.target.value)}>
                                    <option value="">— بدون —</option>
                                    {domains.map((domain) => (
                                        <option key={domain.id} value={domain.id}>
                                            {domain.name}
                                        </option>
                                    ))}
                                </select>
                                {err('bot_domain_id')}
                            </div>
                            <AudienceSelect value={data.audience} onChange={(v) => setData('audience', v)} error={errors.audience} />
                            <div className="col-md-4">
                                <label className="form-label">أقصى صفحات</label>
                                <input
                                    type="number"
                                    name="max_pages"
                                    className={cx('form-control', errors.max_pages && 'is-invalid')}
                                    value={data.max_pages}
                                    onChange={(e) => setData('max_pages', e.target.value)}
                                    min={1}
                                    max={200}
                                />
                                {err('max_pages')}
                            </div>
                            <div className="col-md-4">
                                <label className="form-label">تحديث كل (ساعات)</label>
                                <input
                                    type="number"
                                    name="refresh_hours"
                                    className={cx('form-control', errors.refresh_hours && 'is-invalid')}
                                    value={data.refresh_hours}
                                    onChange={(e) => setData('refresh_hours', e.target.value)}
                                    min={1}
                                />
                                {err('refresh_hours')}
                            </div>
                            <div className="col-12">
                                <div className="form-check form-switch">
                                    <input className="form-check-input" type="checkbox" name="is_active" id="is_active" checked={data.is_active} onChange={(e) => setData('is_active', e.target.checked)} />
                                    <label className="form-check-label" htmlFor="is_active">
                                        مفعّل
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div className="mt-4 d-flex gap-2">
                            <button type="submit" className="btn btn-primary" disabled={form.processing}>
                                حفظ
                            </button>
                            <AppLink to="admin.bot-knowledge.sources.index" className="btn btn-light">
                                رجوع
                            </AppLink>
                        </div>
                    </form>
                </div>
            </div>
        </>
    );
}
