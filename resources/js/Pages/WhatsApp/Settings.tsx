import { useForm } from '@inertiajs/react';
import { useState, type FormEvent, type ReactNode } from 'react';
import Modal from 'react-bootstrap/Modal';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { HttpError, http } from '@/lib/http';

interface WhatsAppSettings {
    whatsapp_enabled: boolean;
    timeout: number;
    delay_between_messages: number;
    delay_between_broadcasts: number;
    max_messages_per_minute: number;
    random_delay_enabled: boolean;
    min_delay: number;
    max_delay: number;
    auto_reply: boolean;
    auto_reply_use_ai: boolean;
    auto_reply_ai_model_id: string;
    auto_reply_message: string;
    auto_reply_ai_system_prompt: string;
    auto_reply_evolution_instance: string;
    auto_reply_initial_delay_min: number;
    auto_reply_initial_delay_max: number;
    auto_reply_typing_duration: number;
    auto_reply_debounce_seconds: number;
    auto_reply_max_chunks: number;
    auto_reply_chunk_max_chars: number;
    auto_reply_contact_cooldown: number;
    auto_reply_test_phone: string;
    auto_reply_private_enabled: boolean;
    auto_reply_groups_enabled: boolean;
    auto_reply_allowed_groups: string;
    auto_reply_web_search_enabled: boolean;
    auto_reply_customer_web_domains: string;
    auto_reply_tech_web_domains: string;
    auto_reply_tech_system_prompt: string;
    auto_reply_search_provider: 'none' | 'tavily' | 'brave';
    auto_reply_search_api_key: string;
    auto_reply_handoff_message: string;
    auto_reply_staff_pause_minutes: number;
    auto_reply_handoff_max_hours: number;
    auto_reply_history_messages: number;
    auto_reply_voice_enabled: boolean;
    auto_reply_images_enabled: boolean;
    auto_reply_general_knowledge_enabled: boolean;
    auto_reply_files_enabled: boolean;
    auto_reply_code_file_min_lines: number;
    auto_reply_tech_effort: 'default' | 'low' | 'medium' | 'high';
    auto_reply_welcome_enabled: boolean;
    auto_reply_welcome_message: string;
    auto_reply_welcome_after_days: number;
    auto_reply_menu_enabled: boolean;
    auto_reply_menu_items: string;
    auto_reply_hours_enabled: boolean;
    auto_reply_hours: { open: boolean; from: string; to: string }[];
    auto_reply_hours_timezone: string;
    auto_reply_hours_mode: 'always' | 'outside_only';
    auto_reply_offhours_message: string;
    auto_reply_followup_enabled: boolean;
    auto_reply_followup_days: number;
    auto_reply_followup_message: string;
}

const DAY_NAMES = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];

const TIMEZONES = ['Asia/Damascus', 'Asia/Riyadh', 'Asia/Dubai', 'Asia/Baghdad', 'Asia/Amman', 'Asia/Beirut', 'Africa/Cairo', 'Europe/Istanbul', 'Africa/Casablanca', 'UTC'];

type TextKey = { [K in keyof WhatsAppSettings]: WhatsAppSettings[K] extends string ? K : never }[keyof WhatsAppSettings];

interface TestReply {
    text: string | null;
    tools: { tool: string; input: string; sources: string[] }[];
    sources: string[];
    handoff: boolean;
    web_mode: string;
    error: string | null;
    provider?: string | null;
    model?: string | null;
    parts?: { type: 'text' | 'document'; text: string; file_name?: string }[];
}

interface ReplyModel {
    id: string;
    name: string;
    provider: string;
    provider_label: string;
    model_key: string;
    has_key: boolean;
}

interface Props {
    settings: WhatsAppSettings;
    hasSearchKey: boolean;
    replyModels: ReplyModel[];
    defaultReplyModel: { provider_label: string; model_key: string };
    selectedReplyModelMissing: boolean;
}

interface GroupOption {
    jid: string;
    name: string;
    size: number;
}

const TOOL_LABELS: Record<string, string> = {
    search_knowledge_base: 'بحث في المعرفة الداخلية',
    get_marketing_facts: 'الحقائق التسويقية',
    request_human_handoff: 'تحويل لموظف',
    search_web: 'بحث في الويب',
    fetch_page: 'قراءة صفحة',
};

type NumberKey = { [K in keyof WhatsAppSettings]: WhatsAppSettings[K] extends number ? K : never }[keyof WhatsAppSettings];
type BoolKey = { [K in keyof WhatsAppSettings]: WhatsAppSettings[K] extends boolean ? K : never }[keyof WhatsAppSettings];

type TestState = { status: 'loading' } | { status: 'done'; success: boolean; message: string } | null;

function SectionCard({ icon, title, children }: { icon: string; title: string; children: ReactNode }) {
    return (
        <div className="card custom-card form-card border mb-4">
            <div className="card-header">
                <h6 className="mb-0 fw-semibold fs-15">
                    <i className={`${icon} me-1 text-primary`} /> {title}
                </h6>
            </div>
            <div className="card-body">
                <div className="row">{children}</div>
            </div>
        </div>
    );
}

export default function Settings({ settings, hasSearchKey, replyModels, defaultReplyModel, selectedReplyModelMissing }: Props) {
    // A deleted/disabled saved model is dropped so saving falls back to the default instead of failing validation.
    const form = useForm<WhatsAppSettings>({ ...settings, auto_reply_ai_model_id: selectedReplyModelMissing ? '' : settings.auto_reply_ai_model_id });
    const { data, setData, errors } = form;
    const [test, setTest] = useState<TestState>(null);
    const [showTest, setShowTest] = useState(false);
    const [question, setQuestion] = useState('');
    const [mode, setMode] = useState<'customer' | 'technical'>('customer');
    const [reply, setReply] = useState<TestReply | null>(null);
    const [replyLoading, setReplyLoading] = useState(false);
    const [groups, setGroups] = useState<GroupOption[] | null>(null);
    const [groupsError, setGroupsError] = useState<string | null>(null);

    const textarea = (name: TextKey, label: ReactNode, rows: number, hint?: ReactNode, placeholder?: string, dir?: 'ltr') => (
        <div className="col-md-12 mb-3">
            <label className="form-label">{label}</label>
            <textarea className="form-control" name={name} id={name} rows={rows} dir={dir} placeholder={placeholder} value={(data[name] as string) ?? ''} onChange={(e) => setData(name, e.target.value)} />
            {hint && <small className="text-muted">{hint}</small>}
            {errors[name] && <div className="text-danger small mt-1">{errors[name]}</div>}
        </div>
    );

    const selectedModel = replyModels.find((m) => m.id === data.auto_reply_ai_model_id) ?? null;
    const modelsByProvider = replyModels.reduce<Record<string, ReplyModel[]>>((groups, m) => {
        (groups[m.provider_label] ??= []).push(m);
        return groups;
    }, {});

    const allowedGroups = data.auto_reply_allowed_groups.split(/\r?\n/).map((s) => s.trim()).filter(Boolean);
    const toggleGroup = (jid: string) =>
        setData('auto_reply_allowed_groups', (allowedGroups.includes(jid) ? allowedGroups.filter((g) => g !== jid) : [...allowedGroups, jid]).join('\n'));

    const loadGroups = async () => {
        setGroupsError(null);
        try {
            setGroups(await http.get<GroupOption[]>(route('admin.whatsapp-settings.groups')));
        } catch (e) {
            setGroupsError(e instanceof Error ? e.message : String(e));
        }
    };

    const runTestReply = async () => {
        if (!question.trim() || replyLoading) return;
        setReplyLoading(true);
        setReply(null);
        try {
            setReply(await http.post<TestReply>(route('admin.whatsapp-settings.test-reply'), { question, mode }));
        } catch (e) {
            setReply({ text: null, tools: [], sources: [], handoff: false, web_mode: 'none', error: e instanceof Error ? e.message : String(e) });
        } finally {
            setReplyLoading(false);
        }
    };

    const num = (name: NumberKey, label: string, min: number, max: number, col = 'col-md-4') => (
        <div className={`${col} mb-3`}>
            <label className="form-label">{label}</label>
            <input
                type="number"
                className="form-control"
                name={name}
                id={name}
                value={data[name] ?? ''}
                min={min}
                max={max}
                onChange={(e) => setData(name, e.target.value === '' ? ('' as unknown as number) : Number(e.target.value))}
            />
            {errors[name] && <div className="text-danger small mt-1">{errors[name]}</div>}
        </div>
    );

    const toggle = (name: BoolKey, label: ReactNode) => (
        <div className="form-check form-switch">
            <input className="form-check-input" type="checkbox" name={name} id={name} value="1" checked={!!data[name]} onChange={(e) => setData(name, e.target.checked)} />
            <label className="form-check-label" htmlFor={name}>
                {label}
            </label>
        </div>
    );

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('admin.whatsapp-settings.update'), { preserveScroll: true });
    };

    const testConnection = async () => {
        if (test?.status === 'loading') return;
        setTest({ status: 'loading' });
        setShowTest(true);
        try {
            const res = await http.post<{ success?: boolean; message?: string }>(route('admin.whatsapp-settings.test-connection'));
            setTest({ status: 'done', success: !!res.success, message: res.message || (res.success ? 'تم الاتصال بنجاح!' : 'فشل الاتصال') });
        } catch (e) {
            // The endpoint answers 500 with {success:false, message} when the connection fails.
            const body = e instanceof HttpError && e.data && typeof e.data === 'object' ? (e.data as { message?: string }) : null;
            setTest(
                body?.message
                    ? { status: 'done', success: false, message: body.message }
                    : { status: 'done', success: false, message: 'حدث خطأ أثناء الاختبار: ' + (e instanceof Error ? e.message : String(e)) },
            );
        }
    };

    return (
        <>
            <PageHeader
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'الإعدادات' }, { label: 'واتساب' }]}
                title="إعدادات WhatsApp"
                subtitle="الإعدادات العامة والرد التلقائي (المزود: Evolution API فقط)"
                actions={
                    <AppLink to="admin.evolution-api.settings.index" className="btn btn-outline-success">
                        <i className="ri-settings-3-line me-1" /> إعدادات اتصال Evolution API
                    </AppLink>
                }
            />

            <div className="row">
                <div className="col-xl-12">
                    <div className="card custom-card form-card">
                        <div className="card-header">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-whatsapp-line me-1 text-primary" /> إعدادات WhatsApp
                            </h6>
                        </div>
                        <div className="card-body">
                            <div className="alert alert-info d-flex align-items-center gap-2 mb-4">
                                <i className="ri-information-line fs-18" />
                                <div>
                                    المزود الوحيد المدعوم هو <strong>Evolution API</strong>. لإدارة رابط السيرفر، مفتاح API، و Instance الافتراضي، انتقل إلى{' '}
                                    <AppLink to="admin.evolution-api.settings.index">إعدادات Evolution API</AppLink> أو{' '}
                                    <AppLink to="admin.evolution-api.instances.index">قائمة Instances</AppLink>.
                                </div>
                            </div>

                            <form onSubmit={submit} id="whatsapp-settings-form">
                                {/* General Settings */}
                                <SectionCard icon="ri-settings-3-line" title="الإعدادات العامة">
                                    <div className="col-md-6 mb-3">
                                        <label className="form-label">تفعيل WhatsApp</label>
                                        {toggle('whatsapp_enabled', 'تفعيل خدمة WhatsApp')}
                                    </div>
                                    {num('timeout', 'Timeout (بالثواني)', 1, 300, 'col-md-6')}
                                </SectionCard>

                                {/* Delay / Rate-limit Settings */}
                                <SectionCard icon="ri-timer-line" title="إعدادات التأخير والحدود">
                                    {num('delay_between_messages', 'تأخير بين الرسائل (ثانية)', 1, 60)}
                                    {num('delay_between_broadcasts', 'تأخير بين الرسائل الجماعية (ثانية)', 1, 60)}
                                    {num('max_messages_per_minute', 'أقصى عدد رسائل بالدقيقة', 1, 100)}
                                    <div className="col-md-4 mb-3">{toggle('random_delay_enabled', 'تفعيل تأخير عشوائي')}</div>
                                    {num('min_delay', 'أقل تأخير عشوائي (ثانية)', 0, 30)}
                                    {num('max_delay', 'أقصى تأخير عشوائي (ثانية)', 0, 30)}
                                </SectionCard>

                                {/* Auto Reply Settings */}
                                <SectionCard icon="ri-reply-line" title="إعدادات الرد التلقائي">
                                    <div className="col-md-6 mb-3">{toggle('auto_reply', <strong>تفعيل الرد التلقائي</strong>)}</div>

                                    <div className="col-md-6 mb-3">
                                        {toggle('auto_reply_use_ai', <strong>استخدام الذكاء الاصطناعي للرد</strong>)}
                                        <small className="text-muted">
                                            يعتمد على نموذج الردود المختار أدناه وقاعدة المعرفة في <AppLink to="admin.bot-knowledge.domains.index">مجيب آلي</AppLink>.
                                        </small>
                                    </div>

                                    {data.auto_reply_use_ai && (
                                        <div className="col-md-12 mb-3">
                                            <label className="form-label" htmlFor="auto_reply_ai_model_id">
                                                نموذج الردود
                                            </label>
                                            <select
                                                className="form-select"
                                                id="auto_reply_ai_model_id"
                                                name="auto_reply_ai_model_id"
                                                value={selectedModel ? data.auto_reply_ai_model_id : ''}
                                                onChange={(e) => setData('auto_reply_ai_model_id', e.target.value)}
                                            >
                                                <option value="">
                                                    الافتراضي العام ({defaultReplyModel.provider_label} — {defaultReplyModel.model_key})
                                                </option>
                                                {Object.entries(modelsByProvider).map(([label, models]) => (
                                                    <optgroup key={label} label={label}>
                                                        {models.map((m) => (
                                                            <option key={m.id} value={m.id}>
                                                                {m.name} ({m.model_key}){m.has_key ? '' : ' — بدون مفتاح API'}
                                                            </option>
                                                        ))}
                                                    </optgroup>
                                                ))}
                                            </select>
                                            <small className="text-muted">
                                                يرد هذا النموذج على المحادثات الخاصة والمجموعات معاً. لإضافة نموذج (مثل Claude) أو تفعيله:{' '}
                                                <AppLink to="admin.ai.models.index">إدارة النماذج</AppLink>، ولمفاتيح المزودين:{' '}
                                                <AppLink to="admin.ai.settings.index">إعدادات الذكاء الاصطناعي</AppLink>.
                                            </small>
                                            {selectedReplyModelMissing && !selectedModel && (
                                                <div className="alert alert-warning py-2 small mt-2 mb-0">
                                                    <i className="ri-error-warning-line me-1" /> النموذج المحفوظ سابقاً حُذف أو عُطّل، فالمجيب يستخدم الآن النموذج الافتراضي العام.
                                                </div>
                                            )}
                                            {selectedModel && !selectedModel.has_key && (
                                                <div className="alert alert-warning py-2 small mt-2 mb-0">
                                                    <i className="ri-key-2-line me-1" /> لا يوجد مفتاح API لمزود {selectedModel.provider_label}، فستفشل الردود. أضف المفتاح في{' '}
                                                    <AppLink to="admin.ai.settings.index">إعدادات الذكاء الاصطناعي</AppLink>.
                                                </div>
                                            )}
                                            {errors.auto_reply_ai_model_id && <div className="text-danger small mt-1">{errors.auto_reply_ai_model_id}</div>}
                                        </div>
                                    )}

                                    <div className="col-md-12 mb-3">
                                        <label className="form-label">رسالة الرد التلقائي (عند تعطيل الذكاء الاصطناعي)</label>
                                        <textarea
                                            className="form-control"
                                            name="auto_reply_message"
                                            id="auto_reply_message"
                                            rows={3}
                                            value={data.auto_reply_message ?? ''}
                                            onChange={(e) => setData('auto_reply_message', e.target.value)}
                                        />
                                        {errors.auto_reply_message && <div className="text-danger small mt-1">{errors.auto_reply_message}</div>}
                                    </div>

                                    <div className="col-md-12 mb-3">
                                        <label className="form-label">تعليمات إضافية للذكاء الاصطناعي (اختياري)</label>
                                        <textarea
                                            className="form-control"
                                            name="auto_reply_ai_system_prompt"
                                            id="auto_reply_ai_system_prompt"
                                            rows={3}
                                            placeholder="اتركه فارغاً لاستخدام التعليمات الافتراضية"
                                            value={data.auto_reply_ai_system_prompt ?? ''}
                                            onChange={(e) => setData('auto_reply_ai_system_prompt', e.target.value)}
                                        />
                                        <small className="text-muted">يُضاف فوق النطاقات والمواضيع المعرَّفة في «مجيب آلي».</small>
                                        {errors.auto_reply_ai_system_prompt && <div className="text-danger small mt-1">{errors.auto_reply_ai_system_prompt}</div>}
                                    </div>

                                    <div className="col-md-6 mb-3">
                                        <label className="form-label">Instance المخصص للرد التلقائي (اختياري)</label>
                                        <input
                                            type="text"
                                            className="form-control"
                                            name="auto_reply_evolution_instance"
                                            value={data.auto_reply_evolution_instance ?? ''}
                                            onChange={(e) => setData('auto_reply_evolution_instance', e.target.value)}
                                            placeholder="اتركه فارغاً لاستخدام Instance الافتراضي"
                                        />
                                        {errors.auto_reply_evolution_instance && <div className="text-danger small mt-1">{errors.auto_reply_evolution_instance}</div>}
                                    </div>

                                    {num('auto_reply_initial_delay_min', 'تأخير أولي أدنى (ثانية)', 0, 60, 'col-md-3')}
                                    {num('auto_reply_initial_delay_max', 'تأخير أولي أقصى (ثانية)', 0, 60, 'col-md-3')}
                                    {num('auto_reply_typing_duration', 'مدة الكتابة (typing)', 0, 30, 'col-md-3')}
                                    {num('auto_reply_debounce_seconds', 'مهلة تجميع الرسائل (debounce)', 1, 120, 'col-md-3')}

                                    {num('auto_reply_max_chunks', 'أقصى عدد رسائل للرد', 1, 10, 'col-md-3')}
                                    {num('auto_reply_chunk_max_chars', 'أقصى طول لكل رسالة (حرف)', 50, 2000, 'col-md-3')}
                                    {num('auto_reply_code_file_min_lines', 'إرسال الكود كملف ابتداءً من (سطر)', 5, 200, 'col-md-3')}
                                    {num('auto_reply_contact_cooldown', 'فترة تهدئة لكل جهة اتصال (ثانية)', 0, 600, 'col-md-3')}
                                    <div className="col-md-12 mb-3">
                                        <small className="text-muted">
                                            لا يُحذف شيء من الرد: الكود الطويل يُرسل ملفاً (مثل solution.php)، وما يزيد عن عدد الرسائل يُرسل في ملف answer.md.
                                        </small>
                                    </div>

                                    <div className="col-md-6 mb-3">
                                        <label className="form-label">رقم اختبار الرد التلقائي (اختياري)</label>
                                        <input
                                            type="text"
                                            className="form-control"
                                            name="auto_reply_test_phone"
                                            value={data.auto_reply_test_phone ?? ''}
                                            onChange={(e) => setData('auto_reply_test_phone', e.target.value)}
                                            placeholder="+9665xxxxxxxx"
                                        />
                                        <small className="text-muted">
                                            للتجربة: ما دام هذا الحقل معبّأً يردّ البوت على هذا الرقم فقط (برمز الدولة، ويمكن فصل أكثر من رقم بفاصلة). اتركه فارغاً للرد على الجميع.
                                        </small>
                                        {errors.auto_reply_test_phone && <div className="text-danger small mt-1">{errors.auto_reply_test_phone}</div>}
                                    </div>
                                </SectionCard>

                                {/* Welcome, menu & working hours (private chats) */}
                                <SectionCard icon="ri-hand-heart-line" title="الترحيب والقائمة وساعات العمل (المحادثات الخاصة)">
                                    <div className="col-md-6 mb-3">
                                        {toggle('auto_reply_welcome_enabled', <strong>رسالة ترحيب</strong>)}
                                        <small className="text-muted">تُرسل في أول محادثة، أو عند العودة بعد انقطاع. إذا كانت رسالة العميل تحية فقط يكتفي البوت بالترحيب.</small>
                                    </div>
                                    {data.auto_reply_welcome_enabled && num('auto_reply_welcome_after_days', 'إعادة الترحيب بعد انقطاع (يوم)', 1, 365, 'col-md-6')}
                                    {data.auto_reply_welcome_enabled && textarea('auto_reply_welcome_message', 'نص الترحيب', 3)}

                                    <div className="col-md-12 mb-3">
                                        {toggle('auto_reply_menu_enabled', <strong>قائمة مواضيع مرقّمة</strong>)}
                                        <small className="text-muted">
                                            تُعرض مع الترحيب، ويرد العميل برقم فيُعامل كأنه سأل عن الموضوع، أو يرسل «0» أو «القائمة» لعرضها مجدداً. قائمة نصية لأن أزرار واتساب التفاعلية لا تعمل بشكل موثوق عبر Evolution.
                                        </small>
                                    </div>
                                    {data.auto_reply_menu_enabled &&
                                        textarea(
                                            'auto_reply_menu_items',
                                            'المواضيع (موضوع في كل سطر، حتى 9)',
                                            5,
                                            'مثال: التسجيل والقبول / الرسوم والأقساط / الدعم التقني / التحدث مع موظف',
                                            'التسجيل والقبول\nالرسوم والأقساط\nالدعم التقني\nالتحدث مع موظف',
                                        )}

                                    <div className="col-md-12 mb-3">
                                        {toggle('auto_reply_hours_enabled', <strong>ساعات عمل الفريق</strong>)}
                                        <small className="text-muted">خارج الدوام لا يَعِد البوت برد سريع، ويخبر العميل متى يعود الفريق عند التحويل لموظف.</small>
                                    </div>
                                    {data.auto_reply_hours_enabled && (
                                        <>
                                            <div className="col-md-6 mb-3">
                                                <label className="form-label" htmlFor="auto_reply_hours_mode">
                                                    دور البوت
                                                </label>
                                                <select
                                                    id="auto_reply_hours_mode"
                                                    className="form-select"
                                                    value={data.auto_reply_hours_mode}
                                                    onChange={(e) => setData('auto_reply_hours_mode', e.target.value as WhatsAppSettings['auto_reply_hours_mode'])}
                                                >
                                                    <option value="always">يرد طوال الوقت (ساعات العمل تؤثر على التحويل فقط)</option>
                                                    <option value="outside_only">يرد خارج الدوام فقط (الفريق يرد أثناء الدوام)</option>
                                                </select>
                                            </div>
                                            <div className="col-md-6 mb-3">
                                                <label className="form-label" htmlFor="auto_reply_hours_timezone">
                                                    المنطقة الزمنية
                                                </label>
                                                <select id="auto_reply_hours_timezone" className="form-select" dir="ltr" value={data.auto_reply_hours_timezone} onChange={(e) => setData('auto_reply_hours_timezone', e.target.value)}>
                                                    {[...new Set([data.auto_reply_hours_timezone, ...TIMEZONES])].map((tz) => (
                                                        <option key={tz} value={tz}>
                                                            {tz}
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>
                                            <div className="col-md-12 mb-3">
                                                <div className="table-responsive">
                                                    <table className="table table-sm align-middle mb-0">
                                                        <thead>
                                                            <tr>
                                                                <th>اليوم</th>
                                                                <th>دوام</th>
                                                                <th>من</th>
                                                                <th>إلى</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            {data.auto_reply_hours.map((day, i) => {
                                                                const setDay = (patch: Partial<typeof day>) =>
                                                                    setData(
                                                                        'auto_reply_hours',
                                                                        data.auto_reply_hours.map((d, j) => (j === i ? { ...d, ...patch } : d)),
                                                                    );
                                                                const error = (errors as Record<string, string>)[`auto_reply_hours.${i}.to`];
                                                                return (
                                                                    <tr key={i}>
                                                                        <td className="fw-medium">{DAY_NAMES[i]}</td>
                                                                        <td>
                                                                            <div className="form-check form-switch mb-0">
                                                                                <input className="form-check-input" type="checkbox" aria-label={`دوام ${DAY_NAMES[i]}`} checked={day.open} onChange={(e) => setDay({ open: e.target.checked })} />
                                                                            </div>
                                                                        </td>
                                                                        <td>
                                                                            <input type="time" className="form-control form-control-sm" aria-label={`من ${DAY_NAMES[i]}`} disabled={!day.open} value={day.from} onChange={(e) => setDay({ from: e.target.value })} />
                                                                        </td>
                                                                        <td>
                                                                            <input type="time" className={`form-control form-control-sm${error ? ' is-invalid' : ''}`} aria-label={`إلى ${DAY_NAMES[i]}`} disabled={!day.open} value={day.to} onChange={(e) => setDay({ to: e.target.value })} />
                                                                            {error && <div className="invalid-feedback">{error}</div>}
                                                                        </td>
                                                                    </tr>
                                                                );
                                                            })}
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                            {textarea(
                                                'auto_reply_offhours_message',
                                                'رسالة التحويل خارج الدوام',
                                                2,
                                                <>
                                                    تُرسل بدل «رسالة التحويل للموظف» خارج الدوام. <code>{'{next_opening}'}</code> يُستبدل بموعد عودة الفريق (مثل «غداً الساعة 09:00»).
                                                </>,
                                            )}
                                        </>
                                    )}
                                </SectionCard>

                                {/* Lead follow-up */}
                                <SectionCard icon="ri-user-follow-line" title="متابعة العملاء المحتملين">
                                    <div className="col-md-12 mb-3">
                                        {toggle('auto_reply_followup_enabled', <strong>رسالة متابعة واحدة لمن صمت بعد اهتمامه</strong>)}
                                        <small className="text-muted">
                                            تُرسل مرة واحدة فقط لعميل حالته «جديد» في <AppLink to="admin.whatsapp-leads.index">العملاء المحتملون</AppLink>، بين 10:00 و20:00، ولا تُرسل إن ردّ عليه موظف أو كانت المحادثة موقوفة. رسالة واحدة عمداً حتى لا يُعدّ الرقم مزعجاً.
                                        </small>
                                    </div>
                                    {data.auto_reply_followup_enabled && (
                                        <>
                                            {num('auto_reply_followup_days', 'بعد كم يوم من آخر رسالة', 1, 30, 'col-md-4')}
                                            {textarea(
                                                'auto_reply_followup_message',
                                                'نص المتابعة',
                                                2,
                                                <>
                                                    <code>{'{name}'}</code> اسم العميل، <code>{'{interest}'}</code> ما يهتم به.
                                                </>,
                                            )}
                                        </>
                                    )}
                                </SectionCard>

                                {/* Private chats & groups */}
                                <SectionCard icon="ri-chat-smile-2-line" title="المحادثات الخاصة والمجموعات">
                                    <div className="col-md-6 mb-3">
                                        {toggle('auto_reply_private_enabled', <strong>الرد في المحادثات الخاصة (خدمة العملاء)</strong>)}
                                        <small className="text-muted">يجيب من النطاقات والمواضيع والحقائق التسويقية ومصادر المعرفة.</small>
                                    </div>
                                    <div className="col-md-6 mb-3">
                                        {toggle('auto_reply_groups_enabled', <strong>الرد في المجموعات (مساعد تقني)</strong>)}
                                        <small className="text-muted">يرد فقط عند الإشارة إلى الرقم (@) أو الرد على رسالة منه، ولا يذكر الأسعار أبداً.</small>
                                    </div>
                                    {data.auto_reply_groups_enabled && (
                                        <div className="col-md-12 mb-3">
                                            <div className="d-flex align-items-center justify-content-between mb-2">
                                                <label className="form-label mb-0">المجموعات المسموحة</label>
                                                <button type="button" className="btn btn-sm btn-outline-primary" onClick={loadGroups}>
                                                    <i className="ri-refresh-line me-1" /> جلب مجموعات الرقم
                                                </button>
                                            </div>
                                            {groupsError && <div className="alert alert-danger py-2 small">{groupsError}</div>}
                                            {groups && (
                                                <div className="role-check-grid mb-2">
                                                    {groups.map((g) => (
                                                        <label key={g.jid} className="role-check-chip">
                                                            <input type="checkbox" checked={allowedGroups.includes(g.jid)} onChange={() => toggleGroup(g.jid)} />
                                                            <span>
                                                                <i className="ri-group-line" /> {g.name} <small className="text-muted">({g.size})</small>
                                                            </span>
                                                        </label>
                                                    ))}
                                                    {groups.length === 0 && <span className="text-muted small">الرقم ليس عضواً في أي مجموعة.</span>}
                                                </div>
                                            )}
                                            <textarea
                                                className="form-control"
                                                rows={3}
                                                dir="ltr"
                                                placeholder="120363000000000000@g.us"
                                                value={data.auto_reply_allowed_groups}
                                                onChange={(e) => setData('auto_reply_allowed_groups', e.target.value)}
                                            />
                                            <small className="text-muted">معرّف مجموعة في كل سطر. اتركه فارغاً للسماح بكل المجموعات التي يُشار فيها إلى الرقم.</small>
                                        </div>
                                    )}
                                    {data.auto_reply_groups_enabled && selectedModel?.provider === 'anthropic' && (
                                        <div className="col-md-6 mb-3">
                                            <label className="form-label" htmlFor="auto_reply_tech_effort">
                                                عمق التفكير للمساعد التقني (Claude)
                                            </label>
                                            <select
                                                className="form-select"
                                                id="auto_reply_tech_effort"
                                                value={data.auto_reply_tech_effort}
                                                onChange={(e) => setData('auto_reply_tech_effort', e.target.value as WhatsAppSettings['auto_reply_tech_effort'])}
                                            >
                                                <option value="high">عالٍ — أدق للأخطاء البرمجية (أبطأ وأعلى تكلفة)</option>
                                                <option value="medium">متوسط</option>
                                                <option value="low">منخفض — أسرع وأرخص</option>
                                                <option value="default">افتراضي النموذج</option>
                                            </select>
                                            <small className="text-muted">يُطبَّق على أسئلة المجموعات فقط، ومع نماذج Claude الحديثة فقط.</small>
                                            {errors.auto_reply_tech_effort && <div className="text-danger small mt-1">{errors.auto_reply_tech_effort}</div>}
                                        </div>
                                    )}
                                    {data.auto_reply_groups_enabled &&
                                        textarea('auto_reply_tech_system_prompt', 'تعليمات المساعد التقني (اختياري)', 3, 'اتركه فارغاً لاستخدام التعليمات الافتراضية للمساعد التقني.', 'أنت مساعد تقني لمجتمع ...')}
                                </SectionCard>

                                {/* Voice notes & images */}
                                <SectionCard icon="ri-mic-line" title="الرسائل الصوتية والصور والملفات">
                                    <div className="col-md-6 mb-3">
                                        {toggle('auto_reply_voice_enabled', <strong>فهم الرسائل الصوتية</strong>)}
                                        <small className="text-muted">تُفرَّغ الرسالة الصوتية إلى نص (تفريغ الصوت لدى OpenAI) ثم يُجاب عليها كأنها مكتوبة.</small>
                                    </div>
                                    <div className="col-md-6 mb-3">
                                        {toggle('auto_reply_images_enabled', <strong>فهم الصور</strong>)}
                                        <small className="text-muted">تُرسَل الصورة مع تعليقها للنموذج (مثل لقطة شاشة لخطأ). يحتاج نموذجاً يدعم الصور.</small>
                                    </div>
                                    <div className="col-md-6 mb-3">
                                        {toggle('auto_reply_files_enabled', <strong>فهم الملفات</strong>)}
                                        <small className="text-muted">
                                            ملفات الكود والنصوص والسجلات (.php .py .js .log .txt …) تُقرأ كنص، وPDF يُرسل للنموذج كمستند. Word والملفات المضغوطة غير مدعومة.
                                        </small>
                                    </div>
                                    <div className="col-md-12">
                                        <small className="text-muted">الملفات الأكبر من 10 ميجابايت تُتجاهل، ويُطلب من المرسل كتابة سؤاله.</small>
                                    </div>
                                </SectionCard>

                                {/* Web search */}
                                <SectionCard icon="ri-global-line" title="البحث في الويب والمراجع">
                                    <div className="col-md-12 mb-3">
                                        {toggle('auto_reply_general_knowledge_enabled', <strong>الإجابة من معرفة الذكاء الاصطناعي عند عدم وجود جواب في معلوماتنا</strong>)}
                                        <small className="text-muted">
                                            في المحادثات الخاصة: يجيب عن الأسئلة العامة بنفسه بدل الاعتذار. لا يخترع أسعاركم أو خدماتكم، بل يعرض التحويل لموظف. أوقفه ليجيب من معلوماتكم فقط.
                                        </small>
                                    </div>
                                    <div className="col-md-12 mb-3">
                                        {toggle('auto_reply_web_search_enabled', <strong>السماح بالبحث في الويب عند عدم كفاية المعرفة الداخلية</strong>)}
                                        <small className="text-muted">يُذكر رابط المصدر في آخر الرد. مع OpenAI / Anthropic / Gemini يُستخدم البحث المدمج لدى المزود.</small>
                                    </div>
                                    {data.auto_reply_web_search_enabled && (
                                        <>
                                            {textarea(
                                                'auto_reply_customer_web_domains',
                                                'مواقع البحث للمحادثات الخاصة (مواقعكم ومواقع التوثيق)',
                                                3,
                                                'نطاق في كل سطر، مثل موقعكم أو laravel.com و php.net. يبحث المجيب في هذه المواقع فقط؛ إن تُركت فارغة يبحث في الويب كله (أو لا يبحث إذا أوقفت الإجابة من معرفة الذكاء الاصطناعي).',
                                                'example.com',
                                                'ltr',
                                            )}
                                            {textarea(
                                                'auto_reply_tech_web_domains',
                                                'مواقع التوثيق التقنية (للمجموعات)',
                                                3,
                                                'نطاق في كل سطر مثل laravel.com و php.net. اتركه فارغاً للبحث في الويب كله.',
                                                'laravel.com',
                                                'ltr',
                                            )}
                                            <div className="col-md-6 mb-3">
                                                <label className="form-label">خدمة البحث البديلة (للمزودين بدون بحث مدمج مثل Groq)</label>
                                                <select className="form-select" value={data.auto_reply_search_provider} onChange={(e) => setData('auto_reply_search_provider', e.target.value as WhatsAppSettings['auto_reply_search_provider'])}>
                                                    <option value="none">بدون</option>
                                                    <option value="tavily">Tavily</option>
                                                    <option value="brave">Brave Search</option>
                                                </select>
                                            </div>
                                            {data.auto_reply_search_provider !== 'none' && (
                                                <div className="col-md-6 mb-3">
                                                    <label className="form-label">مفتاح خدمة البحث</label>
                                                    <input
                                                        type="password"
                                                        className="form-control"
                                                        dir="ltr"
                                                        autoComplete="off"
                                                        placeholder={hasSearchKey ? '•••••••• (محفوظ — اتركه فارغاً للإبقاء عليه)' : 'tvly-...'}
                                                        value={data.auto_reply_search_api_key}
                                                        onChange={(e) => setData('auto_reply_search_api_key', e.target.value)}
                                                    />
                                                    {errors.auto_reply_search_api_key && <div className="text-danger small mt-1">{errors.auto_reply_search_api_key}</div>}
                                                </div>
                                            )}
                                        </>
                                    )}
                                </SectionCard>

                                {/* Handoff & memory */}
                                <SectionCard icon="ri-customer-service-2-line" title="التحويل للموظف والذاكرة">
                                    {textarea('auto_reply_handoff_message', 'رسالة التحويل للموظف', 2, 'تُرسل إذا تعذّر توليد الرد بعد طلب التحويل.')}
                                    {num('auto_reply_staff_pause_minutes', 'إيقاف المجيب بعد رد الموظف من الهاتف (دقيقة)', 1, 10080)}
                                    {num('auto_reply_handoff_max_hours', 'مدة بقاء المحادثة في قائمة انتظار الموظف (ساعة)', 1, 720)}
                                    {num('auto_reply_history_messages', 'عدد الرسائل السابقة التي يتذكرها المجيب', 0, 40)}
                                    <div className="col-md-12">
                                        <small className="text-muted">
                                            المحادثات التي تنتظر موظفاً تظهر في <AppLink to="admin.whatsapp-chats.index">المحادثات المحوّلة</AppLink> وفي جرس الإشعارات.
                                        </small>
                                    </div>
                                </SectionCard>

                                {/* Action Buttons */}
                                <div className="d-flex justify-content-between flex-wrap gap-2 pt-2">
                                    <button type="button" className="btn btn-light border" id="test-connection-btn" onClick={testConnection} disabled={test?.status === 'loading'}>
                                        <i className="ri-plug-line me-1" /> اختبار اتصال Evolution
                                    </button>
                                    <button type="submit" className="btn btn-primary btn-wave" disabled={form.processing}>
                                        <i className="ri-save-line me-1" /> حفظ الإعدادات
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    {/* Test reply (nothing is sent to WhatsApp) */}
                    <div className="card custom-card form-card mt-4">
                        <div className="card-header">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-flask-line me-1 text-primary" /> اختبار الرد
                            </h6>
                        </div>
                        <div className="card-body">
                            <p className="text-muted fs-13">جرّب سؤالاً لترى رد المجيب والأدوات والمصادر التي استخدمها، دون إرسال أي رسالة. يستخدم الإعدادات المحفوظة.</p>
                            <div className="row g-2 align-items-end">
                                <div className="col-md-3">
                                    <label className="form-label">نوع المحادثة</label>
                                    <select className="form-select" value={mode} onChange={(e) => setMode(e.target.value as 'customer' | 'technical')}>
                                        <option value="customer">محادثة خاصة (خدمة عملاء)</option>
                                        <option value="technical">مجموعة (مساعد تقني)</option>
                                    </select>
                                </div>
                                <div className="col-md-7">
                                    <label className="form-label">السؤال</label>
                                    <input className="form-control" value={question} onChange={(e) => setQuestion(e.target.value)} onKeyDown={(e) => e.key === 'Enter' && (e.preventDefault(), runTestReply())} placeholder="مثال: ما هي رسوم التسجيل؟" />
                                </div>
                                <div className="col-md-2 d-grid">
                                    <button type="button" className="btn btn-primary" onClick={runTestReply} disabled={replyLoading || !question.trim()}>
                                        {replyLoading ? <span className="spinner-border spinner-border-sm me-1" /> : <i className="ri-send-plane-line me-1" />} اختبار
                                    </button>
                                </div>
                            </div>

                            {reply && (
                                <div className="mt-4">
                                    {reply.error && <div className="alert alert-danger">{reply.error}</div>}
                                    {reply.parts && reply.parts.length > 0
                                        ? reply.parts.map((part, i) =>
                                              part.type === 'document' ? (
                                                  <details key={i} className="alert alert-light border">
                                                      <summary>
                                                          <i className="ri-file-code-line text-primary me-1" /> ملف: <strong dir="ltr">{part.file_name}</strong>
                                                      </summary>
                                                      <pre className="mb-0 mt-2 small" dir="ltr" style={{ whiteSpace: 'pre-wrap' }}>
                                                          {part.text}
                                                      </pre>
                                                  </details>
                                              ) : (
                                                  <div key={i} className="alert alert-light border" style={{ whiteSpace: 'pre-wrap' }}>
                                                      <i className="ri-robot-2-line text-primary me-1" />
                                                      <small className="text-muted me-1">رسالة {i + 1}</small>
                                                      <br />
                                                      {part.text}
                                                  </div>
                                              ),
                                          )
                                        : reply.text && (
                                              <div className="alert alert-light border" style={{ whiteSpace: 'pre-wrap' }}>
                                                  <i className="ri-robot-2-line text-primary me-1" />
                                                  {reply.text}
                                              </div>
                                          )}
                                    <div className="d-flex flex-wrap gap-2 align-items-center">
                                        {reply.model && (
                                            <span className="badge-soft badge-soft-info" dir="ltr">
                                                <i className="ri-cpu-line me-1" /> {reply.provider} / {reply.model}
                                            </span>
                                        )}
                                        {reply.handoff && (
                                            <span className="badge-soft badge-soft-warning">
                                                <i className="ri-customer-service-2-line me-1" /> سيُحوَّل لموظف
                                            </span>
                                        )}
                                        <span className="badge-soft badge-soft-secondary">
                                            <i className="ri-global-line me-1" /> بحث الويب: {reply.web_mode === 'none' ? 'غير متاح' : reply.web_mode === 'native' ? 'مدمج لدى المزود' : reply.web_mode}
                                        </span>
                                        {reply.tools.map((t, i) => (
                                            <span key={i} className="badge-soft badge-soft-primary">
                                                <i className="ri-tools-line me-1" />
                                                {TOOL_LABELS[t.tool] ?? t.tool}
                                                {t.input && <>: {t.input}</>}
                                            </span>
                                        ))}
                                    </div>
                                    {reply.sources.length > 0 && (
                                        <ul className="mt-3 mb-0 small" dir="ltr">
                                            {reply.sources.map((s) => (
                                                <li key={s}>
                                                    <a href={s} target="_blank" rel="noopener">
                                                        {s}
                                                    </a>
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </div>

            {/* Test Connection Modal */}
            <Modal show={showTest} onHide={() => setShowTest(false)} className="modal-user-action" aria-labelledby="testConnectionModalLabel">
                <Modal.Header closeButton closeLabel="إغلاق">
                    <Modal.Title as="h5" id="testConnectionModalLabel">
                        اختبار الاتصال
                    </Modal.Title>
                </Modal.Header>
                <Modal.Body>
                    <div id="test-connection-result">
                        {test?.status === 'loading' && (
                            <div className="text-center">
                                <div className="spinner-border text-primary" role="status">
                                    <span className="visually-hidden">جاري الاختبار...</span>
                                </div>
                                <p className="mt-2">جاري اختبار الاتصال...</p>
                            </div>
                        )}
                        {test?.status === 'done' && (
                            <div className={`alert alert-${test.success ? 'success' : 'danger'}`}>
                                <i className={`${test.success ? 'ri-check-line' : 'ri-error-warning-line'} me-2`} />
                                {test.message}
                            </div>
                        )}
                    </div>
                </Modal.Body>
                <Modal.Footer>
                    <button type="button" className="btn btn-secondary" id="close-test-modal-btn" onClick={() => setShowTest(false)}>
                        إغلاق
                    </button>
                </Modal.Footer>
            </Modal>
        </>
    );
}
