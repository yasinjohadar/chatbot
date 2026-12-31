import { useForm } from '@inertiajs/react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { cx } from '@/lib/format';
import AudienceSelect, { type Audience } from '@/Components/BotKnowledge/AudienceSelect';

interface Props {
    domains: { id: number; name: string }[];
}

export default function Create({ domains }: Props) {
    const form = useForm({
        name: '',
        type: 'site',
        source_uri: '',
        file: null as File | null,
        bot_domain_id: '',
        audience: 'both' as Audience,
        max_pages: '50',
        refresh_hours: '168',
        is_active: true,
        sync_now: true,
    });
    const { data, setData, errors } = form;
    const isUpload = data.type === 'upload';

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(route('admin.bot-knowledge.sources.store'), { forceFormData: true });
    };

    const err = (name: keyof typeof errors) => errors[name] && <div className="invalid-feedback">{errors[name]}</div>;

    return (
        <>
            <PageHeader
                title="إضافة مصدر معرفة"
                pageTitle="مصدر معرفة جديد"
                breadcrumbs={[
                    { label: 'لوحة التحكم', to: 'admin.dashboard' },
                    { label: 'مصادر المعرفة', to: 'admin.bot-knowledge.sources.index' },
                    { label: 'جديد' },
                ]}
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
                                <select name="type" id="source_type" className={cx('form-select', errors.type && 'is-invalid')} value={data.type} onChange={(e) => setData('type', e.target.value)} required>
                                    <option value="url">رابط صفحة واحدة</option>
                                    <option value="site">موقع توثيق (زحف)</option>
                                    <option value="upload">رفع ملف</option>
                                </select>
                                {err('type')}
                            </div>
                            <div className={cx('col-md-12', isUpload && 'd-none')} id="uri_field">
                                <label className="form-label">الرابط</label>
                                <input
                                    type="url"
                                    name="source_uri"
                                    className={cx('form-control', errors.source_uri && 'is-invalid')}
                                    value={data.source_uri}
                                    onChange={(e) => setData('source_uri', e.target.value)}
                                    placeholder="https://docs.example.com/"
                                />
                                {err('source_uri')}
                                <div className="form-text">لموقع توثيق: ضع رابط الجذر. لصفحة واحدة: ضع رابط الصفحة مباشرة.</div>
                            </div>
                            <div className={cx('col-md-12', !isUpload && 'd-none')} id="file_field">
                                <label className="form-label">الملف (docx / txt / md / pdf)</label>
                                <input
                                    type="file"
                                    name="file"
                                    className={cx('form-control', errors.file && 'is-invalid')}
                                    accept=".txt,.md,.pdf,.docx"
                                    onChange={(e) => setData('file', e.target.files?.[0] ?? null)}
                                />
                                {err('file')}
                            </div>
                            <div className="col-md-4">
                                <label className="form-label">ربط بنطاق (اختياري)</label>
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
                                <label className="form-label">أقصى صفحات (للزحف)</label>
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
                                    max={8760}
                                />
                                {err('refresh_hours')}
                            </div>
                            <div className="col-md-6">
                                <div className="form-check form-switch">
                                    <input className="form-check-input" type="checkbox" name="is_active" id="is_active" checked={data.is_active} onChange={(e) => setData('is_active', e.target.checked)} />
                                    <label className="form-check-label" htmlFor="is_active">
                                        مفعّل
                                    </label>
                                </div>
                            </div>
                            <div className="col-md-6">
                                <div className="form-check form-switch">
                                    <input className="form-check-input" type="checkbox" name="sync_now" id="sync_now" checked={data.sync_now} onChange={(e) => setData('sync_now', e.target.checked)} />
                                    <label className="form-check-label" htmlFor="sync_now">
                                        مزامنة فورية في الطابور
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div className="mt-4 d-flex gap-2">
                            <button type="submit" className="btn btn-primary" disabled={form.processing}>
                                حفظ
                            </button>
                            <AppLink to="admin.bot-knowledge.sources.index" className="btn btn-light">
                                إلغاء
                            </AppLink>
                        </div>
                    </form>
                </div>
            </div>
        </>
    );
}
